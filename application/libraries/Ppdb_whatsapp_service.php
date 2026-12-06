<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Ppdb_whatsapp_schema.php';

/**
 * PPDB WhatsApp Automation & Autoblast Service.
 *
 * Reuses existing `WhatsappGateway` + `wa_config` (provider adapter supporting Meta Cloud API,
 * Fonnte, Wablas, WooWA, Custom HTTP, Self-Hosted Bridge, and Sandbox).
 * Enforces parent/guardian targeting, consent & opt-out, PII redaction, idempotency,
 * rate limiting, exponential backoff, dead-letter handling, and webhook status tracking.
 */
class Ppdb_whatsapp_service
{
    public const TEMPLATE_VARIABLES = [
        'nama_siswa',
        'nama_orang_tua',
        'nomor_pendaftaran',
        'nama_sekolah',
        'status_pendaftaran',
        'gelombang',
        'jadwal_seleksi',
        'batas_daftar_ulang',
        'link_informasi',
    ];

    public const STATUS_RANK = [
        'queued' => 1,
        'processing' => 2,
        'sent' => 3,
        'delivered' => 4,
        'read' => 5,
        'failed' => 2,
        'dead_letter' => 2,
    ];

    protected $ci;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->library('WhatsappGateway', null, 'wa_gateway');
        $this->ci->load->library('Audit_logger', null, 'audit_logger');
    }

    public function schemaReady(): bool
    {
        foreach (Ppdb_whatsapp_schema::tables() as $t) {
            if (!$this->ci->db->table_exists($t)) return false;
        }
        return true;
    }

    /* ------------------------------------------------------------------ *
     * Phone Normalization, Parent Resolution & PII Protection
     * ------------------------------------------------------------------ */

    public function normalizePhone(?string $raw): string
    {
        $digits = preg_replace('/\D/', '', (string)$raw) ?? '';
        if ($digits === '' || strlen($digits) < 9) return '';
        if (strpos($digits, '0') === 0) $digits = '62' . substr($digits, 1);
        elseif (strpos($digits, '8') === 0) $digits = '62' . $digits;
        return $digits;
    }

    /**
     * Resolve parent/guardian phone number & display name for an applicant.
     * Priority: Ayah -> Ibu -> Wali -> Pendaftar fallback.
     */
    public function resolveRecipient($peserta): array
    {
        $candidates = [
            ['role' => 'ayah', 'phone' => $peserta->nohp_ayah ?? '', 'name' => !empty($peserta->nama_ayah) ? ('Bapak ' . $peserta->nama_ayah) : ''],
            ['role' => 'ibu', 'phone' => $peserta->nohp_ibu ?? '', 'name' => !empty($peserta->nama_ibu) ? ('Ibu ' . $peserta->nama_ibu) : ''],
            ['role' => 'wali', 'phone' => $peserta->nohp_wali ?? '', 'name' => !empty($peserta->nama_wali) ? ('Bapak/Ibu ' . $peserta->nama_wali) : ''],
            ['role' => 'orang_tua', 'phone' => $peserta->no_hp ?? '', 'name' => 'Bapak/Ibu Orang Tua/Wali ' . ($peserta->nama_lengkap ?? '')],
        ];
        foreach ($candidates as $c) {
            $phone = $this->normalizePhone($c['phone']);
            if ($phone !== '') {
                $name = trim($c['name']) !== '' ? trim($c['name']) : ('Bapak/Ibu Orang Tua/Wali ' . ($peserta->nama_lengkap ?? ''));
                return ['phone' => $phone, 'name' => $name, 'role' => $c['role']];
            }
        }
        return ['phone' => '', 'name' => 'Bapak/Ibu Orang Tua/Wali', 'role' => 'orang_tua'];
    }

    /**
     * Ensure templates & rendered messages never leak NIK, No. KK, or sensitive document IDs.
     */
    public function validateNoSensitiveTemplateVars(string $body): ?string
    {
        if (preg_match('/\{\{\s*(nik|no_kk|kk|akta|ktp|password|pin|auth_pin)\s*\}\}/i', $body)) {
            return 'Template dilarang menyertakan data sensitif (NIK, No. KK, PIN, atau dokumen kependudukan).';
        }
        return null;
    }

    public function sanitizeOutboundMessage(string $message): string
    {
        // Redact any accidental 16-digit NIK/KK sequences
        return preg_replace('/(?<!\d)\d{16}(?!\d)/', '[DATA-SENSITIF-DISENSOR]', $message) ?? $message;
    }

    /* ------------------------------------------------------------------ *
     * Template Rendering & Management
     * ------------------------------------------------------------------ */

    public function renderTemplate(string $body, $peserta, array $extra = []): string
    {
        $recipient = $this->resolveRecipient($peserta);
        $school = $this->schoolName();
        $link = $this->portalLink();

        $statusLabel = $extra['status_pendaftaran'] ?? $this->humanStatus($peserta);
        $jadwal = trim((string)($extra['jadwal_seleksi'] ?? ($peserta->jadwal_seleksi ?? '')));
        $batasDu = trim((string)($extra['batas_daftar_ulang'] ?? ($peserta->batas_daftar_ulang ?? '')));

        $vars = [
            'nama_siswa' => trim((string)($peserta->nama_lengkap ?? '')) ?: 'Calon Peserta Didik',
            'nama_orang_tua' => $recipient['name'] ?: 'Bapak/Ibu Orang Tua/Wali',
            'nomor_pendaftaran' => trim((string)($peserta->no_peserta ?? '')) ?: '-',
            'nama_sekolah' => $school ?: 'Sekolah',
            'status_pendaftaran' => $statusLabel ?: 'Dalam Proses',
            'gelombang' => trim((string)($peserta->nama_gelombang ?? '')) ?: 'Gelombang Aktif',
            'jadwal_seleksi' => $jadwal !== '' ? $jadwal : 'Akan diinformasikan panitia',
            'batas_daftar_ulang' => $batasDu !== '' ? $batasDu : 'Sesuai jadwal panitia',
            'link_informasi' => $link,
        ];

        $rendered = preg_replace_callback('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', static function ($m) use ($vars) {
            $k = strtolower($m[1]);
            return array_key_exists($k, $vars) ? $vars[$k] : '';
        }, $body) ?? $body;

        return $this->sanitizeOutboundMessage(trim($rendered));
    }

    protected function humanStatus($peserta): string
    {
        if (!empty($peserta->id_siswa_migrasi)) return 'Peserta Didik Resmi';
        $kel = (string)($peserta->status_kelulusan ?? 'proses');
        $du = (string)($peserta->status_daftar_ulang ?? 'belum');
        if ($kel === 'lulus' && $du === 'selesai') return 'Daftar Ulang Selesai (Siap Promosi)';
        if ($kel === 'lulus') return 'Diterima — Menunggu Daftar Ulang';
        if ($kel === 'cadangan') return 'Cadangan';
        if ($kel === 'tidak_lulus') return 'Belum Diterima';
        $berkas = (string)($peserta->status_berkas ?? 'belum_lengkap');
        if ($berkas === 'lengkap') return 'Berkas Lengkap';
        if ($berkas === 'perlu_revisi') return 'Berkas Perlu Diperbaiki';
        if ($berkas === 'menunggu_verifikasi') return 'Berkas Sedang Diverifikasi';
        return 'Terdaftar (Menunggu Kelengkapan Berkas)';
    }

    protected function schoolName(): string
    {
        $row = $this->ci->db->select('sekolah')->limit(1)->get('setting')->row();
        return $row && !empty($row->sekolah) ? trim((string)$row->sekolah) : 'Sekolah NOS';
    }

    protected function portalLink(): string
    {
        $host = $_SERVER['HTTP_HOST'] ?? (defined('NOS_TENANT_DOMAIN') ? NOS_TENANT_DOMAIN : '');
        if ($host !== '') {
            return 'https://' . $host . '/app/public/ppdb';
        }
        return rtrim((string)base_url('app/public/ppdb'), '/');
    }

    public function listTemplates(): array
    {
        if (!$this->schemaReady()) return [];
        return $this->ci->db->order_by('category', 'ASC')->order_by('id', 'ASC')->get('ppdb_wa_templates')->result_array();
    }

    public function saveTemplate(array $in, int $actorUserId): array
    {
        if (!$this->schemaReady()) {
            return ['ok' => false, 'http' => 409, 'code' => 'NOT_MIGRATED', 'message' => 'Tabel WhatsApp PPDB belum dimigrasikan.'];
        }
        $id = (int)($in['id'] ?? 0);
        $name = trim((string)($in['name'] ?? ''));
        $body = trim((string)($in['body'] ?? ''));
        $category = in_array($in['category'] ?? 'bulk_blast', ['auto_status', 'bulk_blast'], true) ? $in['category'] : 'bulk_blast';
        $eventKey = trim((string)($in['event_key'] ?? ''));
        $isActive = array_key_exists('is_active', $in) ? ((int)!empty($in['is_active'])) : 1;

        if ($name === '' || $body === '') {
            return ['ok' => false, 'http' => 422, 'code' => 'VALIDATION_ERROR', 'message' => 'Nama dan isi template wajib diisi.'];
        }
        $piiErr = $this->validateNoSensitiveTemplateVars($body);
        if ($piiErr !== null) {
            return ['ok' => false, 'http' => 422, 'code' => 'PII_BLOCKED', 'message' => $piiErr];
        }
        if ($category === 'auto_status' && $eventKey !== '' && !array_key_exists($eventKey, Ppdb_whatsapp_schema::EVENT_TEMPLATES)) {
            return ['ok' => false, 'http' => 422, 'code' => 'VALIDATION_ERROR', 'message' => 'Event status tidak dikenali.'];
        }

        $data = [
            'name' => mb_substr($name, 0, 120),
            'category' => $category,
            'event_key' => $eventKey !== '' ? $eventKey : null,
            'body' => $body,
            'is_active' => $isActive,
            'updated_by' => $actorUserId,
        ];

        if ($id > 0) {
            $existing = $this->ci->db->get_where('ppdb_wa_templates', ['id' => $id])->row();
            if (!$existing) return ['ok' => false, 'http' => 404, 'code' => 'NOT_FOUND', 'message' => 'Template tidak ditemukan.'];
            $this->ci->db->where('id', $id)->update('ppdb_wa_templates', $data);
        } else {
            $data['created_by'] = $actorUserId;
            $this->ci->db->insert('ppdb_wa_templates', $data);
            $id = (int)$this->ci->db->insert_id();
        }

        $this->ci->audit_logger->log('ppdb_wa_template_save', 'ppdb_wa_templates', $id, ['event_key' => $data['event_key'], 'is_active' => $isActive]);
        return ['ok' => true, 'http' => 200, 'id' => $id, 'message' => 'Template WhatsApp PPDB berhasil disimpan.'];
    }

    public function toggleTemplate(int $id, bool $active, int $actorUserId): array
    {
        if (!$this->schemaReady()) return ['ok' => false, 'http' => 409, 'code' => 'NOT_MIGRATED', 'message' => 'Schema belum siap.'];
        $row = $this->ci->db->get_where('ppdb_wa_templates', ['id' => $id])->row();
        if (!$row) return ['ok' => false, 'http' => 404, 'code' => 'NOT_FOUND', 'message' => 'Template tidak ditemukan.'];
        $this->ci->db->where('id', $id)->update('ppdb_wa_templates', ['is_active' => $active ? 1 : 0, 'updated_by' => $actorUserId]);
        $this->ci->audit_logger->log('ppdb_wa_template_toggle', 'ppdb_wa_templates', $id, ['event_key' => $row->event_key, 'is_active' => $active ? 1 : 0]);
        return ['ok' => true, 'http' => 200, 'is_active' => $active ? 1 : 0, 'message' => 'Status template diperbarui.'];
    }

    /* ------------------------------------------------------------------ *
     * Automatic Status Event Trigger (Idempotent & Consent-Aware)
     * ------------------------------------------------------------------ */

    /**
     * Queue an automatic WhatsApp notification for a real persisted PPDB status change.
     */
    public function triggerEvent(string $eventKey, int $pesertaId, int $actorUserId = 0, array $context = []): array
    {
        if (!$this->schemaReady() || $pesertaId <= 0) {
            return ['ok' => false, 'skipped' => true, 'reason' => 'not_ready'];
        }
        $tpl = $this->ci->db->get_where('ppdb_wa_templates', ['event_key' => $eventKey, 'is_active' => 1])->row();
        if (!$tpl) {
            return ['ok' => false, 'skipped' => true, 'reason' => 'template_inactive'];
        }

        $peserta = $this->loadApplicantWithWave($pesertaId);
        if (!$peserta) {
            return ['ok' => false, 'skipped' => true, 'reason' => 'applicant_not_found'];
        }

        $contextSig = !empty($context['dedupe_key']) ? (string)$context['dedupe_key'] : date('Y-m-d');
        $idemKey = substr("evt:{$eventKey}:p:{$pesertaId}:{$contextSig}", 0, 120);

        // Idempotency check
        $exists = $this->ci->db->get_where('ppdb_wa_messages', ['idempotency_key' => $idemKey])->row();
        if ($exists) {
            return ['ok' => true, 'deduplicated' => true, 'message_id' => (int)$exists->id];
        }

        $recipient = $this->resolveRecipient($peserta);
        $hasConsent = !isset($peserta->wa_consent) || (int)$peserta->wa_consent === 1;
        $optedOut = isset($peserta->wa_opt_out) && (int)$peserta->wa_opt_out === 1;
        $body = $this->renderTemplate((string)$tpl->body, $peserta, $context);
        $cfg = $this->ci->wa_gateway->getConfig();
        $maxAttempts = $cfg ? max(1, (int)$cfg->maks_percobaan) : 3;

        if ($optedOut || !$hasConsent) {
            $this->ci->db->insert('ppdb_wa_messages', [
                'idempotency_key' => $idemKey,
                'peserta_id' => $pesertaId,
                'template_id' => (int)$tpl->id,
                'event_key' => $eventKey,
                'recipient_name' => $recipient['name'],
                'recipient_role' => $recipient['role'],
                'phone' => $recipient['phone'] ?: '-',
                'message_body' => $body,
                'delivery_status' => 'skipped_opt_out',
                'max_attempts' => $maxAttempts,
                'failed_reason' => $optedOut ? 'Penerima melakukan opt-out WhatsApp.' : 'Belum ada persetujuan (consent) WhatsApp.',
                'created_by' => $actorUserId ?: null,
            ]);
            return ['ok' => true, 'skipped_opt_out' => true, 'message_id' => (int)$this->ci->db->insert_id()];
        }

        if ($recipient['phone'] === '') {
            return ['ok' => false, 'skipped' => true, 'reason' => 'no_valid_phone'];
        }

        $this->ci->db->insert('ppdb_wa_messages', [
            'idempotency_key' => $idemKey,
            'peserta_id' => $pesertaId,
            'template_id' => (int)$tpl->id,
            'event_key' => $eventKey,
            'recipient_name' => $recipient['name'],
            'recipient_role' => $recipient['role'],
            'phone' => $recipient['phone'],
            'message_body' => $body,
            'delivery_status' => 'queued',
            'max_attempts' => $maxAttempts,
            'next_retry_at' => date('Y-m-d H:i:s'),
            'created_by' => $actorUserId ?: null,
        ]);

        return ['ok' => true, 'queued' => true, 'message_id' => (int)$this->ci->db->insert_id()];
    }

    protected function loadApplicantWithWave(int $pesertaId)
    {
        $select = 'p.*, g.nama AS nama_gelombang, j.nama AS nama_jalur';
        if ($this->ci->db->field_exists('jadwal_seleksi', 'ppdb_gelombang')) {
            $select .= ', g.jadwal_seleksi, g.batas_daftar_ulang';
        }
        return $this->ci->db->select($select)
            ->from('ppdb_peserta p')
            ->join('ppdb_gelombang g', 'g.id = p.gelombang_id', 'left')
            ->join('ppdb_jalur j', 'j.id = p.jalur_id', 'left')
            ->where('p.id', $pesertaId)
            ->get()->row();
    }

    /* ------------------------------------------------------------------ *
     * Bulk WhatsApp Blast (Filter -> Preview -> Confirmed Queue)
     * ------------------------------------------------------------------ */

    public function filterRecipients(array $filters): array
    {
        $select = 'p.*, g.nama AS nama_gelombang, j.nama AS nama_jalur';
        if ($this->ci->db->field_exists('jadwal_seleksi', 'ppdb_gelombang')) {
            $select .= ', g.jadwal_seleksi, g.batas_daftar_ulang';
        }
        $this->ci->db->select($select)
            ->from('ppdb_peserta p')
            ->join('ppdb_gelombang g', 'g.id = p.gelombang_id', 'left')
            ->join('ppdb_jalur j', 'j.id = p.jalur_id', 'left');

        if (!empty($filters['gelombang_id'])) {
            $this->ci->db->where('p.gelombang_id', (int)$filters['gelombang_id']);
        }
        if (!empty($filters['jalur_id'])) {
            $this->ci->db->where('p.jalur_id', (int)$filters['jalur_id']);
        }
        if (!empty($filters['status_kelulusan'])) {
            $this->ci->db->where('p.status_kelulusan', trim((string)$filters['status_kelulusan']));
        }
        if (!empty($filters['doc_incomplete'])) {
            $this->ci->db->where_in('p.status_berkas', ['belum_lengkap', 'perlu_revisi']);
        }
        if (!empty($filters['not_reregistered'])) {
            $this->ci->db->where('p.status_kelulusan', 'lulus')
                ->where('p.status_daftar_ulang <>', 'selesai')
                ->where('p.id_siswa_migrasi IS NULL', null, false);
        }
        if (!empty($filters['manual_ids']) && is_array($filters['manual_ids'])) {
            $ids = array_values(array_unique(array_filter(array_map('intval', $filters['manual_ids']))));
            if ($ids) $this->ci->db->where_in('p.id', $ids);
        }

        return $this->ci->db->order_by('p.id', 'DESC')->limit(2000)->get()->result();
    }

    public function previewBlast(array $filters, string $messageBody, ?int $templateId = null): array
    {
        if (!$this->schemaReady()) {
            return ['ok' => false, 'http' => 409, 'code' => 'NOT_MIGRATED', 'message' => 'Tabel WhatsApp PPDB belum dimigrasikan.'];
        }
        if ($templateId && trim($messageBody) === '') {
            $tpl = $this->ci->db->get_where('ppdb_wa_templates', ['id' => $templateId])->row();
            if ($tpl) $messageBody = (string)$tpl->body;
        }
        if (trim($messageBody) === '') {
            return ['ok' => false, 'http' => 422, 'code' => 'VALIDATION_ERROR', 'message' => 'Isi pesan blast wajib diisi.'];
        }
        $piiErr = $this->validateNoSensitiveTemplateVars($messageBody);
        if ($piiErr !== null) {
            return ['ok' => false, 'http' => 422, 'code' => 'PII_BLOCKED', 'message' => $piiErr];
        }

        $rows = $this->filterRecipients($filters);
        $eligible = [];
        $skippedOptOut = 0;
        $skippedNoPhone = 0;

        foreach ($rows as $r) {
            $hasConsent = !isset($r->wa_consent) || (int)$r->wa_consent === 1;
            $optedOut = isset($r->wa_opt_out) && (int)$r->wa_opt_out === 1;
            if ($optedOut || !$hasConsent) {
                $skippedOptOut++;
                continue;
            }
            $rec = $this->resolveRecipient($r);
            if ($rec['phone'] === '') {
                $skippedNoPhone++;
                continue;
            }
            $eligible[] = ['peserta' => $r, 'recipient' => $rec];
        }

        $samples = [];
        foreach (array_slice($eligible, 0, 5) as $item) {
            $samples[] = [
                'peserta_id' => (int)$item['peserta']->id,
                'nama_siswa' => $item['peserta']->nama_lengkap,
                'nomor_pendaftaran' => $item['peserta']->no_peserta,
                'recipient_name' => $item['recipient']['name'],
                'recipient_role' => $item['recipient']['role'],
                'phone' => $item['recipient']['phone'],
                'rendered_message' => $this->renderTemplate($messageBody, $item['peserta']),
            ];
        }

        return [
            'ok' => true,
            'http' => 200,
            'total_matched' => count($rows),
            'eligible_count' => count($eligible),
            'skipped_opt_out' => $skippedOptOut,
            'skipped_no_phone' => $skippedNoPhone,
            'message_body' => $messageBody,
            'sample_previews' => $samples,
            'idempotency_key' => 'blast_' . date('YmdHis') . '_' . bin2hex(random_bytes(6)),
        ];
    }

    public function executeBlast(array $in, int $actorUserId): array
    {
        if (!$this->schemaReady()) {
            return ['ok' => false, 'http' => 409, 'code' => 'NOT_MIGRATED', 'message' => 'Tabel WhatsApp PPDB belum dimigrasikan.'];
        }
        if (empty($in['confirm_blast'])) {
            return ['ok' => false, 'http' => 422, 'code' => 'CONFIRMATION_REQUIRED', 'message' => 'Konfirmasi eksplisit operator diperlukan sebelum mengirim pesan massal.'];
        }

        $name = trim((string)($in['name'] ?? ('Blast PPDB ' . date('d/m/Y H:i'))));
        $filters = is_array($in['filters'] ?? null) ? $in['filters'] : [];
        $templateId = !empty($in['template_id']) ? (int)$in['template_id'] : null;
        $messageBody = trim((string)($in['message_body'] ?? ''));
        $idemKey = trim((string)($in['idempotency_key'] ?? ''));
        if ($idemKey === '') {
            return ['ok' => false, 'http' => 422, 'code' => 'IDEMPOTENCY_KEY_REQUIRED', 'message' => 'Kunci idempotensi wajib disertakan dari hasil preview untuk mencegah pengiriman ganda.'];
        }

        // Prevent duplicate blast campaign submission
        $existingCamp = $this->ci->db->get_where('ppdb_wa_campaigns', ['idempotency_key' => $idemKey])->row();
        if ($existingCamp) {
            return ['ok' => false, 'http' => 409, 'code' => 'DUPLICATE_BLAST', 'message' => 'Pengiriman blast ini sudah pernah dikonfirmasi dan dimasukkan ke antrean (Campaign #' . $existingCamp->id . ').'];
        }

        $preview = $this->previewBlast($filters, $messageBody, $templateId);
        if (!$preview['ok']) return $preview;
        if ($preview['eligible_count'] === 0) {
            return ['ok' => false, 'http' => 422, 'code' => 'NO_RECIPIENTS', 'message' => 'Tidak ada penerima yang memenuhi filter dan memiliki izin/nomor WhatsApp valid.'];
        }

        $rows = $this->filterRecipients($filters);
        $cfg = $this->ci->wa_gateway->getConfig();
        $maxAttempts = $cfg ? max(1, (int)$cfg->maks_percobaan) : 3;
        $now = date('Y-m-d H:i:s');

        $this->ci->db->trans_begin();
        try {
            $this->ci->db->insert('ppdb_wa_campaigns', [
                'name' => mb_substr($name, 0, 150),
                'template_id' => $templateId,
                'message_body' => $preview['message_body'],
                'filters_json' => json_encode($filters, JSON_UNESCAPED_UNICODE),
                'recipient_count' => $preview['total_matched'],
                'queued_count' => 0,
                'skipped_count' => $preview['skipped_opt_out'] + $preview['skipped_no_phone'],
                'status' => 'queued',
                'idempotency_key' => $idemKey,
                'created_by' => $actorUserId,
                'confirmed_at' => $now,
            ]);
            $campaignId = (int)$this->ci->db->insert_id();
            $queued = 0;
            $seenPhones = [];

            foreach ($rows as $r) {
                $hasConsent = !isset($r->wa_consent) || (int)$r->wa_consent === 1;
                $optedOut = isset($r->wa_opt_out) && (int)$r->wa_opt_out === 1;
                if ($optedOut || !$hasConsent) continue;
                $rec = $this->resolveRecipient($r);
                if ($rec['phone'] === '') continue;

                // Prevent duplicate message to same phone within the same campaign
                $msgIdem = substr("camp:{$campaignId}:p:{$r->id}", 0, 120);
                if (isset($seenPhones[$rec['phone']])) continue;
                $seenPhones[$rec['phone']] = true;

                $this->ci->db->insert('ppdb_wa_messages', [
                    'idempotency_key' => $msgIdem,
                    'peserta_id' => (int)$r->id,
                    'campaign_id' => $campaignId,
                    'template_id' => $templateId,
                    'event_key' => 'bulk_blast',
                    'recipient_name' => $rec['name'],
                    'recipient_role' => $rec['role'],
                    'phone' => $rec['phone'],
                    'message_body' => $this->renderTemplate($preview['message_body'], $r),
                    'delivery_status' => 'queued',
                    'max_attempts' => $maxAttempts,
                    'next_retry_at' => $now,
                    'created_by' => $actorUserId,
                ]);
                $queued++;
            }

            $this->ci->db->where('id', $campaignId)->update('ppdb_wa_campaigns', ['queued_count' => $queued]);
            if ($this->ci->db->trans_status() === false) {
                throw new RuntimeException('Transaksi blast gagal disimpan.');
            }
            $this->ci->db->trans_commit();
        } catch (\Throwable $e) {
            $this->ci->db->trans_rollback();
            log_message('error', 'Ppdb_whatsapp_service::executeBlast: ' . $e->getMessage());
            return ['ok' => false, 'http' => 500, 'code' => 'BLAST_FAILED', 'message' => 'Gagal menjadwalkan pesan massal.'];
        }

        $this->ci->audit_logger->log('ppdb_wa_blast_queued', 'ppdb_wa_campaigns', $campaignId, [
            'name' => $name, 'queued_count' => $queued, 'skipped_count' => $preview['skipped_opt_out'] + $preview['skipped_no_phone'], 'actor_user_id' => $actorUserId,
        ]);

        return [
            'ok' => true,
            'http' => 201,
            'campaign_id' => $campaignId,
            'queued_count' => $queued,
            'skipped_count' => $preview['skipped_opt_out'] + $preview['skipped_no_phone'],
            'message' => "{$queued} pesan WhatsApp berhasil dimasukkan ke antrean pengiriman.",
        ];
    }

    /* ------------------------------------------------------------------ *
     * Queue Processor (Rate-Limited, Exponential Backoff, Dead-Letter)
     * ------------------------------------------------------------------ */

    public function processQueue(int $limit = 15, bool $ignoreSchedule = false): array
    {
        if (!$this->schemaReady()) {
            return ['processed' => 0, 'sent' => 0, 'failed' => 0, 'dead_letter' => 0, 'rate_limited' => false];
        }

        $cfg = $this->ci->wa_gateway->getConfig();
        $rateLimit = ($cfg && isset($cfg->rate_limit_per_minute) && (int)$cfg->rate_limit_per_minute > 0)
            ? (int)$cfg->rate_limit_per_minute
            : 30;

        // Per-minute sliding rate limit check
        $sentLastMin = (int)$this->ci->db->where('sent_at >=', date('Y-m-d H:i:s', time() - 60))
            ->count_all_results('ppdb_wa_messages');
        $availableSlots = max(0, $rateLimit - $sentLastMin);
        if ($availableSlots === 0) {
            return ['processed' => 0, 'sent' => 0, 'failed' => 0, 'dead_letter' => 0, 'rate_limited' => true];
        }
        $batchSize = min(max(1, $limit), $availableSlots);

        // Claim due rows atomically using FOR UPDATE
        $claimed = [];
        $this->ci->db->trans_begin();
        try {
            $sql = "SELECT * FROM `ppdb_wa_messages` WHERE `delivery_status` IN ('queued', 'failed') AND `attempts` < `max_attempts`";
            $binds = [];
            if (!$ignoreSchedule) {
                $sql .= " AND `next_retry_at` <= ?";
                $binds[] = date('Y-m-d H:i:s');
            }
            $sql .= " ORDER BY `next_retry_at` ASC, `id` ASC LIMIT " . (int)$batchSize . " FOR UPDATE";
            $claimed = $this->ci->db->query($sql, $binds)->result();
            if ($claimed) {
                $ids = array_map(static function ($r) { return (int)$r->id; }, $claimed);
                $this->ci->db->where_in('id', $ids)->update('ppdb_wa_messages', ['delivery_status' => 'processing']);
            }
            $this->ci->db->trans_commit();
        } catch (\Throwable $e) {
            $this->ci->db->trans_rollback();
            return ['processed' => 0, 'sent' => 0, 'failed' => 0, 'dead_letter' => 0, 'rate_limited' => false, 'error' => $e->getMessage()];
        }

        $summary = ['processed' => 0, 'sent' => 0, 'failed' => 0, 'dead_letter' => 0, 'rate_limited' => false];
        foreach ($claimed as $row) {
            $summary['processed']++;
            $attempts = (int)$row->attempts + 1;
            $res = $this->ci->wa_gateway->sendDirect($row->phone, $row->message_body, $cfg);

            if (!empty($res['ok'])) {
                $summary['sent']++;
                $this->ci->db->where('id', (int)$row->id)->update('ppdb_wa_messages', [
                    'delivery_status' => 'sent',
                    'provider_mode' => $res['mode'] ?? ($cfg->mode ?? 'unknown'),
                    'provider_message_id' => $res['provider_message_id'] ?? null,
                    'attempts' => $attempts,
                    'sent_at' => date('Y-m-d H:i:s'),
                    'failed_reason' => null,
                ]);
            } else {
                $isDead = $attempts >= (int)$row->max_attempts;
                if ($isDead) $summary['dead_letter']++;
                else $summary['failed']++;

                // Exponential backoff: 60s, 120s, 240s, ...
                $backoffSeconds = (int)(60 * pow(2, max(0, $attempts - 1)));
                $this->ci->db->where('id', (int)$row->id)->update('ppdb_wa_messages', [
                    'delivery_status' => $isDead ? 'dead_letter' : 'failed',
                    'provider_mode' => $res['mode'] ?? ($cfg->mode ?? 'unknown'),
                    'attempts' => $attempts,
                    'next_retry_at' => date('Y-m-d H:i:s', time() + $backoffSeconds),
                    'failed_reason' => mb_substr((string)($res['error'] ?? 'Gagal mengirim pesan'), 0, 255),
                ]);
            }
        }

        return $summary;
    }

    public function retryMessage(int $messageId, int $actorUserId): array
    {
        if (!$this->schemaReady()) return ['ok' => false, 'http' => 409, 'code' => 'NOT_MIGRATED', 'message' => 'Schema belum siap.'];
        $row = $this->ci->db->get_where('ppdb_wa_messages', ['id' => $messageId])->row();
        if (!$row) return ['ok' => false, 'http' => 404, 'code' => 'NOT_FOUND', 'message' => 'Riwayat pesan tidak ditemukan.'];
        if (!in_array($row->delivery_status, ['failed', 'dead_letter'], true)) {
            return ['ok' => false, 'http' => 409, 'code' => 'NOT_RETRYABLE', 'message' => 'Hanya pesan berstatus failed atau dead_letter yang dapat dicoba ulang.'];
        }
        $this->ci->db->where('id', $messageId)->update('ppdb_wa_messages', [
            'delivery_status' => 'queued',
            'attempts' => 0,
            'next_retry_at' => date('Y-m-d H:i:s'),
            'failed_reason' => null,
        ]);
        $this->ci->audit_logger->log('ppdb_wa_message_retry', 'ppdb_wa_messages', $messageId, ['actor_user_id' => $actorUserId]);
        return ['ok' => true, 'http' => 200, 'message' => 'Pesan dijadwalkan ulang ke antrean.'];
    }

    /* ------------------------------------------------------------------ *
     * Webhook Verification & Delivery Status Tracking
     * ------------------------------------------------------------------ */

    public function verifyWebhookSignature(string $rawBody, ?string $hubSignature, ?string $headerSecret): bool
    {
        $cfg = $this->ci->wa_gateway->getConfig();
        $secret = trim((string)($cfg->webhook_secret ?? ''));
        if ($secret === '') return false; // fail closed if webhook secret is not configured

        if ($hubSignature && stripos($hubSignature, 'sha256=') === 0) {
            $expected = 'sha256=' . hash_hmac('sha256', $rawBody, $secret);
            return hash_equals($expected, $hubSignature);
        }
        if ($headerSecret !== null && $headerSecret !== '') {
            return hash_equals($secret, $headerSecret);
        }
        return false;
    }

    public function handleWebhookPayload(array $payload): array
    {
        if (!$this->schemaReady()) return ['updated' => 0];
        $events = [];

        // Meta WhatsApp Business Cloud API format
        if (!empty($payload['entry']) && is_array($payload['entry'])) {
            foreach ($payload['entry'] as $entry) {
                foreach (($entry['changes'] ?? []) as $chg) {
                    foreach (($chg['value']['statuses'] ?? []) as $st) {
                        $events[] = [
                            'provider_message_id' => (string)($st['id'] ?? ''),
                            'status' => strtolower((string)($st['status'] ?? '')),
                            'error' => !empty($st['errors'][0]['title']) ? (string)$st['errors'][0]['title'] : null,
                        ];
                    }
                }
            }
        } elseif (!empty($payload['provider_message_id']) && !empty($payload['status'])) {
            // Generic provider webhook format
            $events[] = [
                'provider_message_id' => (string)$payload['provider_message_id'],
                'status' => strtolower((string)$payload['status']),
                'error' => isset($payload['error']) ? (string)$payload['error'] : null,
            ];
        }

        $updated = 0;
        foreach ($events as $ev) {
            if ($ev['provider_message_id'] === '' || !in_array($ev['status'], ['sent', 'delivered', 'read', 'failed'], true)) continue;
            $row = $this->ci->db->get_where('ppdb_wa_messages', ['provider_message_id' => $ev['provider_message_id']])->row();
            if (!$row) continue;

            // Enforce monotonic progression for delivered/read
            $currRank = self::STATUS_RANK[$row->delivery_status] ?? 0;
            $nextRank = self::STATUS_RANK[$ev['status']] ?? 0;
            if ($ev['status'] !== 'failed' && $nextRank < $currRank) continue;

            $upd = ['delivery_status' => $ev['status']];
            $now = date('Y-m-d H:i:s');
            if ($ev['status'] === 'sent' && empty($row->sent_at)) $upd['sent_at'] = $now;
            if ($ev['status'] === 'delivered' && empty($row->delivered_at)) $upd['delivered_at'] = $now;
            if ($ev['status'] === 'read' && empty($row->read_at)) {
                if (empty($row->delivered_at)) $upd['delivered_at'] = $now;
                $upd['read_at'] = $now;
            }
            if ($ev['status'] === 'failed') {
                $upd['failed_reason'] = mb_substr((string)($ev['error'] ?: 'Delivery failed via webhook'), 0, 255);
            }
            $this->ci->db->where('id', (int)$row->id)->update('ppdb_wa_messages', $upd);
            $updated++;
        }

        return ['updated' => $updated];
    }

    /* ------------------------------------------------------------------ *
     * Consent / Opt-Out & Monitoring Stats
     * ------------------------------------------------------------------ */

    public function setOptOut(int $pesertaId, bool $optOut, string $reason = ''): array
    {
        if (!$this->ci->db->field_exists('wa_opt_out', 'ppdb_peserta')) {
            return ['ok' => false, 'http' => 409, 'code' => 'NOT_MIGRATED', 'message' => 'Kolom opt-out belum dimigrasikan.'];
        }
        $this->ci->db->where('id', $pesertaId)->update('ppdb_peserta', [
            'wa_opt_out' => $optOut ? 1 : 0,
            'wa_opt_out_at' => $optOut ? date('Y-m-d H:i:s') : null,
            'wa_opt_out_reason' => $optOut && $reason !== '' ? mb_substr($reason, 0, 190) : null,
        ]);
        return ['ok' => true, 'http' => 200, 'wa_opt_out' => $optOut ? 1 : 0, 'message' => $optOut ? 'Notifikasi WhatsApp dinonaktifkan (Opt-Out).' : 'Notifikasi WhatsApp diaktifkan kembali.'];
    }

    public function monitoringStats(): array
    {
        $stats = ['total' => 0, 'queued' => 0, 'processing' => 0, 'sent' => 0, 'delivered' => 0, 'read' => 0, 'failed' => 0, 'dead_letter' => 0, 'skipped_opt_out' => 0];
        if (!$this->schemaReady()) return $stats;
        $rows = $this->ci->db->select('delivery_status, COUNT(*) AS cnt')
            ->from('ppdb_wa_messages')
            ->group_by('delivery_status')
            ->get()->result();
        foreach ($rows as $r) {
            $k = (string)$r->delivery_status;
            $c = (int)$r->cnt;
            if (isset($stats[$k])) $stats[$k] = $c;
            $stats['total'] += $c;
        }
        return $stats;
    }

    public function sanitizedConfig(): array
    {
        $cfg = $this->ci->wa_gateway->getConfig();
        if (!$cfg) {
            return ['mode' => 'app_only', 'provider' => 'meta_cloud_api', 'api_url' => '', 'sender_number' => '', 'phone_number_id' => '', 'has_api_token' => false, 'has_webhook_secret' => false, 'maks_percobaan' => 3, 'rate_limit_per_minute' => 30];
        }
        return [
            'mode' => $cfg->mode ?? 'app_only',
            'provider' => $cfg->provider ?? 'fonnte',
            'api_url' => $cfg->api_url ?? '',
            'sender_number' => $cfg->sender_number ?? '',
            'phone_number_id' => $cfg->phone_number_id ?? '',
            'webhook_verify_token' => $cfg->webhook_verify_token ?? '',
            'has_api_token' => trim((string)($cfg->api_token ?? '')) !== '',
            'has_webhook_secret' => trim((string)($cfg->webhook_secret ?? '')) !== '',
            'maks_percobaan' => (int)($cfg->maks_percobaan ?? 3),
            'rate_limit_per_minute' => (int)($cfg->rate_limit_per_minute ?? 30),
        ];
    }

    public function saveConfig(array $in, int $actorUserId): array
    {
        $allowedModes = ['app_only', 'self_hosted_bridge', 'cloud_api', 'sandbox'];
        $allowedProviders = ['meta_cloud_api', 'fonnte', 'wablas', 'woowa', 'custom_http', 'sandbox'];
        $mode = in_array($in['mode'] ?? '', $allowedModes, true) ? $in['mode'] : 'app_only';
        $provider = in_array($in['provider'] ?? '', $allowedProviders, true) ? $in['provider'] : 'meta_cloud_api';

        $data = [
            'mode' => $mode,
            'provider' => $provider,
            'api_url' => trim((string)($in['api_url'] ?? '')),
            'sender_number' => trim((string)($in['sender_number'] ?? '')) ?: null,
            'maks_percobaan' => max(1, min(10, (int)($in['maks_percobaan'] ?? 3))),
        ];
        if ($this->ci->db->field_exists('phone_number_id', 'wa_config')) {
            $data['phone_number_id'] = trim((string)($in['phone_number_id'] ?? '')) ?: null;
            $data['webhook_verify_token'] = trim((string)($in['webhook_verify_token'] ?? '')) ?: null;
            $data['rate_limit_per_minute'] = max(1, min(300, (int)($in['rate_limit_per_minute'] ?? 30)));
        }
        // Only update secrets when non-empty (never wipe existing secrets on blank input)
        if (isset($in['api_token']) && trim((string)$in['api_token']) !== '') {
            $data['api_token'] = trim((string)$in['api_token']);
        }
        if ($this->ci->db->field_exists('webhook_secret', 'wa_config') && isset($in['webhook_secret']) && trim((string)$in['webhook_secret']) !== '') {
            $data['webhook_secret'] = trim((string)$in['webhook_secret']);
        }

        $exists = $this->ci->db->get_where('wa_config', ['id' => 1])->row();
        if ($exists) {
            $this->ci->db->where('id', 1)->update('wa_config', $data);
        } else {
            $data['id'] = 1;
            $data['bridge_secret'] = bin2hex(random_bytes(16));
            $this->ci->db->insert('wa_config', $data);
        }

        // Audit WITHOUT storing any secret value!
        $this->ci->audit_logger->log('ppdb_wa_config_save', 'wa_config', 1, [
            'mode' => $mode, 'provider' => $provider, 'rate_limit_per_minute' => $data['rate_limit_per_minute'] ?? 30, 'actor_user_id' => $actorUserId,
        ]);

        return ['ok' => true, 'http' => 200, 'config' => $this->sanitizedConfig(), 'message' => 'Konfigurasi WhatsApp berhasil disimpan.'];
    }
}
