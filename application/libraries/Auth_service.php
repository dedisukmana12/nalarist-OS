<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Auth_reset_schema.php';
require_once __DIR__ . '/WhatsappGateway.php';

/**
 * Auth_service — Modular authentication & password recovery service.
 *
 * Capabilities:
 * - Multi-identifier login (username, email, phone number, or student NIS) + password
 * - Password reset via WhatsApp OTP (WhatsappGateway) or Email OTP (SMTP)
 * - Hashed 6-digit OTPs, 5-minute TTL, 60s cooldown, hourly cap, max 5 attempts
 */
class Auth_service
{
    protected $ci;
    protected $envCache = null;

    const OTP_TTL_SECONDS = 300;
    const OTP_COOLDOWN_SECONDS = 60;
    const OTP_HOURLY_LIMIT = 5;
    const OTP_MAX_ATTEMPTS = 5;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->library('WhatsappGateway', null, 'wa_gateway');
    }

    /**
     * Emit auth.logout audit event for the given user ID.
     * Safe to call before session is destroyed (userId must be captured before logout).
     * NEVER logs passwords, tokens, or secrets.
     */
    public function logoutAudit(int $userId): void
    {
        $this->auditEvent('auth.logout', 'user', $userId);
    }

    /**
     * Emit an audit event via Audit_logger (if loaded/available).
     * Never throws — audit failure must not break auth flows.
     * NEVER logs passwords, tokens, or secrets.
     */
    protected function auditEvent(string $action, string $targetType, $targetId, array $meta = []): void
    {
        try {
            if (!isset($this->ci->audit_logger)) {
                $this->ci->load->library('Audit_logger', null, 'audit_logger');
            }
            $this->ci->audit_logger->log($action, $targetType, $targetId, $meta);
        } catch (\Throwable $e) {
            log_message('error', 'Auth_service::auditEvent failed: ' . $e->getMessage());
        }
    }

    protected function env(string $key, string $default = ''): string
    {
        $val = getenv($key);
        if ($val !== false && trim((string)$val) !== '') return trim((string)$val);
        if ($this->envCache === null) {
            $this->envCache = [];
            $path = FCPATH . '.env';
            if (is_file($path)) {
                foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                    $line = trim($line);
                    if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
                    [$k, $v] = explode('=', $line, 2);
                    $this->envCache[trim($k)] = trim($v, " \t\"'");
                }
            }
        }
        return isset($this->envCache[$key]) && $this->envCache[$key] !== '' ? $this->envCache[$key] : $default;
    }

    public function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/[^0-9]/', '', trim($raw));
        if ($digits === '') return '';
        if (strpos($digits, '62') === 0) return '0' . substr($digits, 2);
        if (strpos($digits, '8') === 0) return '0' . $digits;
        return $digits;
    }

    public function phoneVariants(string $raw): array
    {
        $norm = $this->normalizePhone($raw);
        if (strlen($norm) < 9) return [];
        $intl = strpos($norm, '0') === 0 ? '62' . substr($norm, 1) : $norm;
        return array_values(array_unique([$norm, $intl, '+' . $intl, trim($raw)]));
    }

    public function maskPhone(string $phone): string
    {
        $norm = $this->normalizePhone($phone);
        $len = strlen($norm);
        if ($len < 7) return '****';
        return substr($norm, 0, 4) . str_repeat('*', max(3, $len - 7)) . substr($norm, -3);
    }

    public function maskEmail(string $email): string
    {
        $parts = explode('@', strtolower(trim($email)), 2);
        if (count($parts) !== 2) return '***';
        [$local, $domain] = $parts;
        $vis = substr($local, 0, min(2, strlen($local)));
        return $vis . '***@' . $domain;
    }

    public function isRealEmail(?string $email): bool
    {
        $email = strtolower(trim((string)$email));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) return false;
        if (preg_match('/\.nos\.local$/i', $email) || preg_match('/@nos\.local$/i', $email)) return false;
        return true;
    }

    public function isSmtpConfigured(): bool
    {
        return $this->env('NOS_SMTP_HOST', $this->env('SMTP_HOST')) !== '';
    }

    public function isWhatsappConfigured(): bool
    {
        if (!$this->ci->db->table_exists('wa_config')) return false;
        $cfg = $this->ci->wa_gateway->getConfig();
        if (!$cfg) return false;
        return in_array((string)($cfg->mode ?? 'app_only'), ['self_hosted_bridge', 'cloud_api', 'sandbox'], true);
    }

    /**
     * Resolve candidate users rows by username, email, phone number, or student NIS.
     */
    public function resolveUsersByIdentifier(string $identifier): array
    {
        $id = trim($identifier);
        if ($id === '') return [];

        $select = 'id, username, email, phone, password, active, first_name, last_name';

        // 1. Exact username match
        $byUser = $this->ci->db->select($select)->where('username', $id)->get('users')->row();
        if ($byUser) return [$byUser];

        // 2. Email match
        if (strpos($id, '@') !== false && filter_var($id, FILTER_VALIDATE_EMAIL)) {
            $rows = $this->ci->db->select($select)->where('LOWER(email)', strtolower($id))->get('users')->result();
            if ($rows) return $rows;
        }

        // 3. Phone number match (users.phone or users.username)
        $digits = preg_replace('/[^0-9]/', '', $id);
        if (strlen($digits) >= 9 && preg_match('/^[0-9+\-\s()]+$/', $id)) {
            $variants = $this->phoneVariants($id);
            if ($variants) {
                $rows = $this->ci->db->select($select)
                    ->group_start()
                    ->where_in('phone', $variants)
                    ->or_where_in('username', $variants)
                    ->group_end()
                    ->get('users')->result();
                if ($rows) return $rows;
            }
        }

        // 4. Student NIS / NISN fallback (linked via id_user or username)
        if ($this->ci->db->table_exists('master_siswa')) {
            $hasIdUser = $this->ci->db->field_exists('id_user', 'master_siswa');
            $ms = $this->ci->db->select($hasIdUser ? 'id_user, username' : 'username')
                ->group_start()
                ->where('nis', $id)
                ->or_where('nisn', $id)
                ->group_end()
                ->limit(1)->get('master_siswa')->row();
            if ($ms) {
                if ($hasIdUser && !empty($ms->id_user)) {
                    $u = $this->ci->db->select($select)->get_where('users', ['id' => (int)$ms->id_user])->row();
                    if ($u) return [$u];
                }
                if (!empty($ms->username)) {
                    $u = $this->ci->db->select($select)->get_where('users', ['username' => $ms->username])->row();
                    if ($u) return [$u];
                }
            }
        }

        return [];
    }

    /**
     * Attempt multi-identifier login and return structured result compatible with /auth/cek_login.
     */
    public function attemptLogin(string $identifier, string $password, bool $remember = false): array
    {
        $candidates = $this->resolveUsersByIdentifier($identifier);
        $targetUsername = $identifier;

        if (count($candidates) === 1) {
            $targetUsername = (string)$candidates[0]->username;
        } elseif (count($candidates) > 1) {
            if ($this->ci->ion_auth->is_max_login_attempts_exceeded($identifier)) {
                return [
                    'status' => false,
                    'failed' => 'Terlalu banyak percobaan login gagal. Silakan tunggu beberapa menit atau reset kata sandi.',
                ];
            }
            $matched = [];
            foreach ($candidates as $cand) {
                if ((int)$cand->active === 1 && password_verify($password, (string)$cand->password)) {
                    $matched[] = $cand;
                }
            }
            if (count($matched) === 1) {
                $targetUsername = (string)$matched[0]->username;
            } else {
                $this->ci->ion_auth->increase_login_attempts($identifier);
                if ($this->ci->ion_auth->is_max_login_attempts_exceeded($identifier)) {
                    return [
                        'status' => false,
                        'failed' => 'Terlalu banyak percobaan login gagal. Silakan tunggu beberapa menit atau reset kata sandi.',
                    ];
                }
                return [
                    'status' => false,
                    'failed' => count($matched) > 1
                        ? 'Nomor HP terhubung ke lebih dari satu akun. Silakan masuk menggunakan Username atau Email.'
                        : 'Identitas atau kata sandi tidak valid.',
                ];
            }
        }

        if ($this->ci->ion_auth->login($targetUsername, $password, $remember)) {
            $user = $this->ci->ion_auth->user()->row();
            if ($identifier !== $targetUsername && method_exists($this->ci->ion_auth, 'clear_login_attempts')) {
                $this->ci->ion_auth->clear_login_attempts($identifier);
            }
            $resetSeq = $this->getCompletedResetCount((int)$user->id);
            if (isset($this->ci->session) && method_exists($this->ci->session, 'set_userdata')) {
                $this->ci->session->set_userdata([
                    'auth_password_ts' => time(),
                    'auth_reset_seq' => $resetSeq,
                ]);
            }
            $role = $this->primaryRole((int)$user->id);
            $url = $role === 'orangtua' ? 'orangtua' : 'dashboard';
            $this->auditEvent('auth.login', 'user', (int)$user->id, ['username' => (string)$user->username, 'role' => $role]);
            return [
                'status' => true,
                'url' => $url,
                'role' => $role,
                'user_id' => (int)$user->id,
                'username' => (string)$user->username,
            ];
        }

        $failed = trim(strip_tags((string)$this->ci->ion_auth->errors()));
        if ($this->ci->ion_auth->is_max_login_attempts_exceeded($targetUsername)) {
            $failed = 'Terlalu banyak percobaan login gagal. Silakan tunggu beberapa menit atau reset kata sandi.';
        } elseif ($failed === '') {
            $failed = 'Identitas atau kata sandi tidak valid.';
        }
        $this->auditEvent('auth.login_failed', 'user', $targetUsername, ['reason' => $failed]);
        return ['status' => false, 'failed' => $failed];
    }

    public function primaryRole(int $userId): string
    {
        $groups = $this->ci->ion_auth->get_users_groups($userId)->result();
        $names = array_map(static function ($g) { return (string)$g->name; }, $groups);
        foreach (['admin', 'guru', 'kesiswaan', 'bk', 'bendahara', 'siswa', 'orangtua'] as $priority) {
            if (in_array($priority, $names, true)) return $priority;
        }
        return $names[0] ?? 'user';
    }

    protected function ensureResetTable(): void
    {
        if (!$this->ci->db->table_exists('auth_password_resets')) {
            $this->ci->db->query(Auth_reset_schema::ddl());
        }
    }

    protected function getCompletedResetState(int $userId, $user = null): array
    {
        $latestResetTs = 0;
        $completedResetSeq = 0;

        if ($user && isset($user->password_reset_at) && is_numeric($user->password_reset_at)) {
            $latestResetTs = max($latestResetTs, (int)$user->password_reset_at);
        } elseif ($user && isset($user->password_reset_at) && is_string($user->password_reset_at) && $user->password_reset_at !== '') {
            $ts = strtotime($user->password_reset_at);
            if ($ts !== false) {
                $latestResetTs = max($latestResetTs, $ts);
            }
        }

        if (isset($this->ci->db) && method_exists($this->ci->db, 'table_exists') && $this->ci->db->table_exists('auth_password_resets')) {
            $row = $this->ci->db->select('MAX(used_at) AS latest_used_at, COUNT(*) AS reset_count', false)
                ->where('user_id', $userId)
                ->where('used_at IS NOT NULL', null, false)
                ->where('used_at >', '1970-01-03 00:00:00')
                ->get('auth_password_resets')
                ->row();
            if ($row) {
                if (!empty($row->latest_used_at)) {
                    $ts = strtotime((string)$row->latest_used_at);
                    if ($ts !== false) {
                        $latestResetTs = max($latestResetTs, $ts);
                    }
                }
                $completedResetSeq = (int)($row->reset_count ?? 0);
            }
        }

        return ['latest_reset_ts' => $latestResetTs, 'reset_seq' => $completedResetSeq];
    }

    public function getCompletedResetCount(int $userId): int
    {
        return $this->getCompletedResetState($userId)['reset_seq'];
    }

    public function revokeUserSessionsOnPasswordChange(int $userId, string $source = 'admin_reset'): int
    {
        if ($userId <= 0) {
            return 0;
        }
        $this->ensureResetTable();
        $nowTs = time();
        $nowStr = date('Y-m-d H:i:s', $nowTs);

        $userResetFields = [];
        if ($this->ci->db->field_exists('remember_code', 'users')) {
            $userResetFields['remember_code'] = null;
        }
        if ($this->ci->db->field_exists('remember_selector', 'users')) {
            $userResetFields['remember_selector'] = null;
        }
        if ($this->ci->db->field_exists('password_reset_at', 'users')) {
            $userResetFields['password_reset_at'] = $nowTs;
        }
        if ($userResetFields) {
            $this->ci->db->where('id', $userId)->update('users', $userResetFields);
        }

        $this->ci->db->where('user_id', $userId)
            ->where('used_at IS NULL', null, false)
            ->update('auth_password_resets', ['used_at' => '1970-01-02 00:00:00']);

        $this->ci->db->insert('auth_password_resets', [
            'user_id' => $userId,
            'channel' => 'email',
            'destination' => mb_substr($source !== '' ? $source : 'admin_reset', 0, 190),
            'code_hash' => '',
            'attempts' => 0,
            'max_attempts' => self::OTP_MAX_ATTEMPTS,
            'expires_at' => $nowStr,
            'used_at' => $nowStr,
            'request_ip' => isset($this->ci->input) && method_exists($this->ci->input, 'ip_address')
                ? mb_substr((string)$this->ci->input->ip_address(), 0, 45)
                : null,
            'created_at' => $nowStr,
        ]);

        return $nowTs;
    }

    public function isSessionFresh(int $userId, $user = null): bool
    {
        if ($userId <= 0 || !isset($this->ci->session) || !method_exists($this->ci->session, 'userdata')) {
            return true;
        }
        $state = $this->getCompletedResetState($userId, $user);
        $latestResetTs = $state['latest_reset_ts'];
        $completedResetSeq = $state['reset_seq'];
        $sessionTs = (int)$this->ci->session->userdata('auth_password_ts');
        if ($sessionTs === 0 && $latestResetTs > 0 && $user && !empty($user->remember_code) && (int)($user->last_login ?? 0) >= $latestResetTs) {
            if (method_exists($this->ci->session, 'set_userdata')) {
                $this->ci->session->set_userdata([
                    'auth_password_ts' => (int)$user->last_login,
                    'auth_reset_seq' => $completedResetSeq,
                ]);
            }
            return true;
        }
        if ($latestResetTs > 0 && $sessionTs < $latestResetTs) {
            return false;
        }
        $sessionSeq = $this->ci->session->userdata('auth_reset_seq');
        if ($sessionSeq !== null && $completedResetSeq > (int)$sessionSeq) {
            return false;
        }
        return true;
    }

    protected function checkLookupRateLimit(string $ip): bool
    {
        $rateIp = trim($ip);
        if ($rateIp === '' || !isset($this->ci->db) || !method_exists($this->ci->db, 'query') || !method_exists($this->ci->db, 'where')) {
            return true;
        }
        if (!class_exists('Public_security', false)) {
            $secPath = __DIR__ . '/Public_security.php';
            if (is_file($secPath)) {
                require_once $secPath;
            }
        }
        if (class_exists('Public_security', false)) {
            $sec = new Public_security();
            try {
                $sec->rateLimit($this->ci->db, 'public_rate_limit', 'auth_forgot_lookup', $rateIp, 10, 900);
                return true;
            } catch (Public_exception $e) {
                return false;
            }
        }
        return true;
    }

    /**
     * Look up available recovery channels (WhatsApp / Email) for an identifier.
     */
    public function lookupResetChannels(string $identifier, string $ip = ''): array
    {
        if (!$this->checkLookupRateLimit($ip)) {
            return [
                'ok' => false,
                'http' => 429,
                'code' => 'RATE_LIMITED',
                'message' => 'Terlalu banyak permintaan pemulihan kata sandi. Silakan coba beberapa saat lagi.',
            ];
        }

        $candidates = array_values(array_filter($this->resolveUsersByIdentifier($identifier), static function ($u) {
            return (int)$u->active === 1;
        }));

        if (count($candidates) === 0) {
            return [
                'ok' => false,
                'http' => 404,
                'code' => 'UNAVAILABLE',
                'message' => 'Jika akun aktif memiliki saluran pemulihan terdaftar, opsi pemulihan akan ditampilkan. Hubungi Administrator sekolah jika mengalami kendala.',
            ];
        }
        if (count($candidates) > 1) {
            return [
                'ok' => false,
                'http' => 404,
                'code' => 'UNAVAILABLE',
                'message' => 'Jika akun aktif memiliki saluran pemulihan terdaftar, opsi pemulihan akan ditampilkan. Hubungi Administrator sekolah jika mengalami kendala.',
            ];
        }

        $user = $candidates[0];
        $channels = [];
        $phone = $this->normalizePhone((string)($user->phone ?? ''));
        if (strlen($phone) >= 9 && $this->isWhatsappConfigured()) {
            $channels[] = [
                'channel' => 'whatsapp',
                'label' => 'OTP WhatsApp',
                'masked' => $this->maskPhone($phone),
            ];
        }
        if ($this->isRealEmail($user->email ?? '') && $this->isSmtpConfigured()) {
            $channels[] = [
                'channel' => 'email',
                'label' => 'Kode via Email',
                'masked' => $this->maskEmail((string)$user->email),
            ];
        }

        if (!$channels) {
            return [
                'ok' => false,
                'http' => 404,
                'code' => 'UNAVAILABLE',
                'message' => 'Jika akun aktif memiliki saluran pemulihan terdaftar, opsi pemulihan akan ditampilkan. Hubungi Administrator sekolah jika mengalami kendala.',
            ];
        }

        return [
            'ok' => true,
            'channels' => $channels,
        ];
    }

    /**
     * Generate and send a 6-digit password reset OTP via WhatsApp or Email.
     */
    public function requestPasswordReset(string $identifier, string $channel, string $ip = ''): array
    {
        if (!$this->checkLookupRateLimit($ip)) {
            return [
                'ok' => false,
                'http' => 429,
                'code' => 'RATE_LIMITED',
                'message' => 'Terlalu banyak permintaan pemulihan kata sandi. Silakan coba beberapa saat lagi.',
            ];
        }

        $this->ensureResetTable();
        $channel = strtolower(trim($channel));
        if (!in_array($channel, ['whatsapp', 'email'], true)) {
            return ['ok' => false, 'http' => 422, 'message' => 'Metode pemulihan harus WhatsApp atau Email.'];
        }
        if ($channel === 'whatsapp' && !$this->isWhatsappConfigured()) {
            return ['ok' => false, 'http' => 503, 'message' => 'Layanan WhatsApp Gateway sedang tidak aktif.'];
        }
        if ($channel === 'email' && !$this->isSmtpConfigured()) {
            return ['ok' => false, 'http' => 503, 'message' => 'Layanan pengiriman email (SMTP) belum dikonfigurasi.'];
        }

        $unavailableResponse = [
            'ok' => false,
            'http' => 422,
            'message' => 'Permintaan pemulihan kata sandi tidak dapat diproses untuk identitas dan metode yang dipilih.',
        ];

        $candidates = array_values(array_filter($this->resolveUsersByIdentifier($identifier), static function ($u) {
            return (int)$u->active === 1;
        }));
        if (count($candidates) !== 1) {
            return $unavailableResponse;
        }
        $user = $candidates[0];
        $userId = (int)$user->id;

        $destination = '';
        $masked = '';
        if ($channel === 'whatsapp') {
            $phone = $this->normalizePhone((string)($user->phone ?? ''));
            if (strlen($phone) < 9) {
                return $unavailableResponse;
            }
            $destination = $phone;
            $masked = $this->maskPhone($phone);
        } else {
            if (!$this->isRealEmail($user->email ?? '')) {
                return $unavailableResponse;
            }
            $destination = strtolower(trim((string)$user->email));
            $masked = $this->maskEmail($destination);
        }

        // Rate limit: 60s cooldown
        $latest = $this->ci->db->select('created_at')
            ->where('user_id', $userId)
            ->where('code_hash <>', '')
            ->order_by('id', 'DESC')->limit(1)
            ->get('auth_password_resets')->row();
        if ($latest) {
            $elapsed = time() - strtotime((string)$latest->created_at);
            if ($elapsed < self::OTP_COOLDOWN_SECONDS) {
                $wait = self::OTP_COOLDOWN_SECONDS - $elapsed;
                return ['ok' => false, 'http' => 429, 'message' => "Tunggu {$wait} detik sebelum meminta kode baru."];
            }
        }

        // Rate limit: hourly cap
        $hourAgo = date('Y-m-d H:i:s', time() - 3600);
        $hourlyCount = (int)$this->ci->db->where('user_id', $userId)
            ->where('code_hash <>', '')
            ->where('created_at >=', $hourAgo)
            ->count_all_results('auth_password_resets');
        if ($hourlyCount >= self::OTP_HOURLY_LIMIT) {
            return ['ok' => false, 'http' => 429, 'message' => 'Batas permintaan kode per jam tercapai. Coba lagi nanti.'];
        }

        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $now = date('Y-m-d H:i:s');
        $expiresAt = date('Y-m-d H:i:s', time() + self::OTP_TTL_SECONDS);

        // Invalidate previous unused codes for this user (sentinel timestamp so they do not look like completed resets)
        $this->ci->db->where(['user_id' => $userId, 'used_at' => null])->update('auth_password_resets', ['used_at' => '1970-01-02 00:00:00']);

        $this->ci->db->insert('auth_password_resets', [
            'user_id' => $userId,
            'channel' => $channel,
            'destination' => $destination,
            'code_hash' => password_hash($code, PASSWORD_DEFAULT),
            'attempts' => 0,
            'max_attempts' => self::OTP_MAX_ATTEMPTS,
            'expires_at' => $expiresAt,
            'request_ip' => mb_substr($ip, 0, 45),
            'created_at' => $now,
        ]);
        $resetId = (int)$this->ci->db->insert_id();

        $appName = 'NOS';
        if ($this->ci->db->table_exists('setting')) {
            $st = $this->ci->db->select('nama_aplikasi, sekolah')->get_where('setting', ['id_setting' => 1])->row();
            if ($st) $appName = trim((string)($st->sekolah ?: $st->nama_aplikasi ?: 'NOS'));
        }

        $sent = $channel === 'whatsapp'
            ? $this->sendWhatsappOtp($destination, $code, $appName)
            : $this->sendEmailOtp($destination, $code, $appName);

        if (empty($sent['ok'])) {
            $this->ci->db->where('id', $resetId)->update('auth_password_resets', ['used_at' => '1970-01-02 00:00:00']);
            return [
                'ok' => false,
                'http' => 502,
                'message' => $sent['error'] ?? 'Gagal mengirim kode verifikasi. Coba lagi nanti.',
            ];
        }

        return [
            'ok' => true,
            'channel' => $channel,
            'masked' => $masked,
            'expires_in' => self::OTP_TTL_SECONDS,
            'message' => $channel === 'whatsapp'
                ? "Kode OTP 6 digit telah dikirim ke WhatsApp {$masked}. Berlaku 5 menit."
                : "Kode verifikasi 6 digit telah dikirim ke email {$masked}. Berlaku 5 menit.",
        ];
    }

    protected function sendWhatsappOtp(string $phone, string $code, string $appName): array
    {
        $msg = "*{$appName} — Reset Kata Sandi*\n\n"
            . "Kode OTP Anda: *{$code}*\n"
            . "Berlaku selama 5 menit.\n\n"
            . "Jangan bagikan kode ini kepada siapa pun. Abaikan pesan ini jika Anda tidak meminta reset kata sandi.";
        return $this->ci->wa_gateway->sendDirect($phone, $msg);
    }

    protected function sendEmailOtp(string $to, string $code, string $appName): array
    {
        $host = $this->env('NOS_SMTP_HOST', $this->env('SMTP_HOST'));
        if ($host === '') return ['ok' => false, 'error' => 'SMTP belum dikonfigurasi.'];
        $port = (int)$this->env('NOS_SMTP_PORT', $this->env('SMTP_PORT', '587'));
        $user = $this->env('NOS_SMTP_USER', $this->env('SMTP_USER'));
        $pass = $this->env('NOS_SMTP_PASS', $this->env('SMTP_PASS'));
        $crypto = $this->env('NOS_SMTP_CRYPTO', $this->env('SMTP_CRYPTO', $port === 465 ? 'ssl' : 'tls'));
        $from = $this->env('NOS_SMTP_FROM', $user ?: 'noreply@nos.local');

        $this->ci->load->library('email');
        $this->ci->email->initialize([
            'protocol' => 'smtp',
            'smtp_host' => $host,
            'smtp_port' => $port,
            'smtp_user' => $user,
            'smtp_pass' => $pass,
            'smtp_crypto' => $crypto,
            'mailtype' => 'text',
            'charset' => 'utf-8',
            'newline' => "\r\n",
            'crlf' => "\r\n",
            'smtp_timeout' => 10,
        ]);
        $this->ci->email->clear(true);
        $this->ci->email->from($from, $appName);
        $this->ci->email->to($to);
        $this->ci->email->subject("[{$appName}] Kode Reset Kata Sandi: {$code}");
        $this->ci->email->message(
            "Halo,\n\nKode verifikasi reset kata sandi akun {$appName} Anda adalah: {$code}\n"
            . "Kode ini berlaku selama 5 menit dan hanya dapat digunakan satu kali.\n\n"
            . "Jika Anda tidak merasa meminta reset kata sandi, abaikan email ini."
        );
        if (!$this->ci->email->send(false)) {
            return ['ok' => false, 'error' => 'Pengiriman email gagal. Periksa konfigurasi SMTP server.'];
        }
        return ['ok' => true];
    }

    /**
     * Verify 6-digit OTP and set new password on Ion Auth users table.
     */
    public function verifyAndResetPassword(string $identifier, string $code, string $newPassword): array
    {
        $this->ensureResetTable();
        $code = preg_replace('/\D/', '', trim($code));
        if (strlen($code) !== 6) {
            return ['ok' => false, 'http' => 422, 'message' => 'Kode verifikasi harus 6 digit angka.'];
        }
        if (strlen($newPassword) < 6) {
            return ['ok' => false, 'http' => 422, 'message' => 'Kata sandi baru minimal 6 karakter.'];
        }

        $candidates = array_values(array_filter($this->resolveUsersByIdentifier($identifier), static function ($u) {
            return (int)$u->active === 1;
        }));
        if (count($candidates) !== 1) {
            return ['ok' => false, 'http' => 422, 'message' => 'Kode verifikasi tidak valid atau sudah kedaluwarsa.'];
        }
        $user = $candidates[0];
        $userId = (int)$user->id;

        $row = $this->ci->db->where(['user_id' => $userId, 'used_at' => null])
            ->order_by('id', 'DESC')->limit(1)
            ->get('auth_password_resets')->row();

        if (!$row || strtotime((string)$row->expires_at) < time()) {
            return ['ok' => false, 'http' => 422, 'message' => 'Kode verifikasi tidak valid atau sudah kedaluwarsa.'];
        }
        if ((int)$row->attempts >= (int)$row->max_attempts) {
            $this->ci->db->where('id', (int)$row->id)->update('auth_password_resets', ['used_at' => '1970-01-02 00:00:00']);
            return ['ok' => false, 'http' => 429, 'message' => 'Terlalu banyak percobaan salah. Silakan minta kode baru.'];
        }

        if (!password_verify($code, (string)$row->code_hash)) {
            $attempts = (int)$row->attempts + 1;
            $update = ['attempts' => $attempts];
            if ($attempts >= (int)$row->max_attempts) {
                $update['used_at'] = '1970-01-02 00:00:00';
            }
            $this->ci->db->where('id', (int)$row->id)->update('auth_password_resets', $update);
            $left = max(0, (int)$row->max_attempts - $attempts);
            return [
                'ok' => false,
                'http' => $left === 0 ? 429 : 422,
                'message' => $left === 0
                    ? 'Terlalu banyak percobaan salah. Kode dibatalkan, silakan minta kode baru.'
                    : "Kode verifikasi salah. Sisa percobaan: {$left}x.",
            ];
        }

        $nowTs = time();
        $nowStr = date('Y-m-d H:i:s', $nowTs);
        $this->ci->db->trans_begin();
        $updated = $this->ci->ion_auth->update($userId, ['password' => $newPassword]);
        $userResetFields = [];
        if ($this->ci->db->field_exists('remember_code', 'users')) {
            $userResetFields['remember_code'] = null;
        }
        if ($this->ci->db->field_exists('remember_selector', 'users')) {
            $userResetFields['remember_selector'] = null;
        }
        if ($this->ci->db->field_exists('password_reset_at', 'users')) {
            $userResetFields['password_reset_at'] = $nowTs;
        }
        if ($userResetFields) {
            $this->ci->db->where('id', $userId)->update('users', $userResetFields);
        }
        $this->ci->db->where('id', (int)$row->id)->update('auth_password_resets', ['used_at' => $nowStr]);
        $this->ci->db->where('user_id', $userId)
            ->where('used_at IS NULL', null, false)
            ->where('id !=', (int)$row->id)
            ->update('auth_password_resets', ['used_at' => '1970-01-02 00:00:00']);
        if ($this->ci->db->table_exists('login_attempts')) {
            $this->ci->db->where('login', (string)$user->username)->delete('login_attempts');
            if ($identifier !== '' && $identifier !== (string)$user->username) {
                $this->ci->db->where('login', $identifier)->delete('login_attempts');
            }
        }
        if (!$updated || $this->ci->db->trans_status() === false) {
            $this->ci->db->trans_rollback();
            return ['ok' => false, 'http' => 500, 'message' => 'Gagal memperbarui kata sandi.'];
        }
        $this->ci->db->trans_commit();
        $this->auditEvent('auth.password_reset', 'user', $userId, ['username' => (string)$user->username, 'channel' => (string)$row->channel]);

        return ['ok' => true, 'message' => 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru Anda.'];
    }
}
