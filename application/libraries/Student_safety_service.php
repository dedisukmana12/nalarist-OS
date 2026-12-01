<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Portal_exception.php';

class Student_safety_service
{
    protected $ci;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ensureTables();
    }

    public function ensureTables(): void
    {
        $db =& $this->ci->db;
        $db->query("CREATE TABLE IF NOT EXISTS safety_truancy_alerts (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            id_siswa INT NOT NULL, id_kelas INT NOT NULL, id_mapel INT NULL, id_guru INT NULL,
            jam_ke TINYINT UNSIGNED NULL, tanggal DATE NOT NULL, detected_at DATETIME NOT NULL,
            status_kbm VARCHAR(30) NOT NULL, handling_status ENUM('open','investigating','resolved') NOT NULL DEFAULT 'open',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id), KEY idx_siswa_tanggal (id_siswa,tanggal), KEY idx_handling (handling_status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->query("CREATE TABLE IF NOT EXISTS missing_home_reports (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, id_siswa INT NOT NULL,
            reported_by_user_id INT UNSIGNED NOT NULL, last_contact_at DATETIME NULL,
            note TEXT NULL, status ENUM('active','home','resolved') NOT NULL DEFAULT 'active',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, resolved_at DATETIME NULL,
            PRIMARY KEY (id), KEY idx_siswa_status (id_siswa,status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->query("CREATE TABLE IF NOT EXISTS safety_sos_events (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, id_siswa INT NULL, reported_by_user_id INT UNSIGNED NOT NULL,
            source ENUM('student','staff') NOT NULL, latitude DECIMAL(10,7) NULL, longitude DECIMAL(10,7) NULL,
            accuracy DECIMAL(10,2) NULL, maps_url VARCHAR(255) NULL, note VARCHAR(255) NULL,
            status ENUM('active','resolved','cancelled') NOT NULL DEFAULT 'active',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, resolved_at DATETIME NULL,
            PRIMARY KEY (id), KEY idx_status_source (status,source)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->query("CREATE TABLE IF NOT EXISTS safety_location_events (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, id_siswa INT NOT NULL,
            event_type ENUM('gate_in','gate_out','sos','ping_request','ping_response') NOT NULL,
            latitude DECIMAL(10,7) NULL, longitude DECIMAL(10,7) NULL, accuracy DECIMAL(10,2) NULL,
            maps_url VARCHAR(255) NULL, source_ref_id BIGINT UNSIGNED NULL,
            created_by_user_id INT UNSIGNED NULL, responded_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id), KEY idx_siswa_event (id_siswa,event_type,created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        if (!$db->field_exists('responded_at', 'safety_location_events')) {
            $db->query('ALTER TABLE safety_location_events ADD COLUMN responded_at DATETIME NULL AFTER created_by_user_id');
        }
        $db->query("CREATE TABLE IF NOT EXISTS safety_support_tickets (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, id_siswa INT NOT NULL,
            ticket_type VARCHAR(40) NOT NULL, source_ref_id BIGINT UNSIGNED NULL,
            assigned_to_user_id INT UNSIGNED NULL, status ENUM('open','pending','resolved') NOT NULL DEFAULT 'open',
            note TEXT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, resolved_at DATETIME NULL,
            PRIMARY KEY (id), KEY idx_siswa_status (id_siswa,status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->query("CREATE TABLE IF NOT EXISTS safety_tppk_reports (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, id_tp INT NULL,
            reporter_user_id INT UNSIGNED NULL, reporter_student_id INT NULL,
            category VARCHAR(30) NOT NULL, summary TEXT NOT NULL, is_anonymous TINYINT(1) NOT NULL DEFAULT 0,
            evidence_path VARCHAR(255) NULL, evidence_name VARCHAR(255) NULL,
            status ENUM('investigasi','pendampingan','selesai') NOT NULL DEFAULT 'investigasi',
            assigned_to_user_id INT UNSIGNED NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id), KEY idx_status_created (status,created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function studentForUser($user): ?object
    {
        return $this->ci->db->select('id_siswa, nisn, nis, nama, username')->where('username', $user->username)->get('master_siswa')->row();
    }

    public function childLinked($user, int $studentId): bool
    {
        return $this->ci->db->get_where('parent_siswa', ['user_id' => (int)$user->id, 'id_siswa' => $studentId])->num_rows() > 0;
    }

    public function locationAuthorized($user, int $studentId): bool
    {
        $ctx = $this->ci->api_policy->forUser($user);
        if (!empty($ctx['is_admin']) || in_array('bk', $ctx['groups'], true) || in_array('kesiswaan', $ctx['groups'], true)) return true;
        if (in_array('kepsek', $ctx['groups'], true) || in_array('waka', $ctx['groups'], true)) return true;
        if ($ctx['role'] === 'orangtua') return $this->childLinked($user, $studentId);
        $student = $this->studentForUser($user);
        return $student && (int)$student->id_siswa === $studentId;
    }

    public function activeMissingReport(int $studentId): ?object
    {
        return $this->ci->db->where(['id_siswa' => $studentId, 'status' => 'active'])->order_by('id', 'DESC')->limit(1)->get('missing_home_reports')->row();
    }

    public function reportMissing(array $ctx, array $input): array
    {
        $student = $ctx['child'];
        $last = trim((string)($input['last_contact_at'] ?? ''));
        $lastContact = $last !== '' ? date('Y-m-d H:i:s', strtotime($last)) : null;
        $note = mb_substr(trim(strip_tags((string)($input['note'] ?? ''))), 0, 2000);
        $this->ci->db->insert('missing_home_reports', [
            'id_siswa' => (int)$student->id_siswa, 'reported_by_user_id' => (int)$ctx['user']->id,
            'last_contact_at' => $lastContact, 'note' => $note, 'status' => 'active',
        ]);
        return ['id' => (int)$this->ci->db->insert_id(), 'status' => 'active'];
    }

    public function markMissingHome(array $ctx): array
    {
        $studentId = (int)$ctx['child']->id_siswa;
        $this->ci->db->where(['id_siswa' => $studentId, 'status' => 'active'])->update('missing_home_reports', [
            'status' => 'home', 'resolved_at' => date('Y-m-d H:i:s'),
        ]);
        return ['status' => 'home'];
    }

    public function gateHold(int $studentId): ?array
    {
        $report = $this->activeMissingReport($studentId);
        if (!$report) return null;
        $this->ci->db->insert('safety_support_tickets', [
            'id_siswa' => $studentId, 'ticket_type' => 'missing_home_hold',
            'source_ref_id' => (int)$report->id, 'status' => 'open',
            'note' => 'Siswa tiba di gerbang saat laporan belum pulang aktif.',
        ]);
        return [
            'security_hold_alert' => true,
            'message' => 'PERHATIAN KHUSUS: SISWA DILAPORKAN BELUM PULANG KE RUMAH — TAHAN DI POS PIKET & HUBUNGI GURU BK',
            'report_id' => (int)$report->id,
        ];
    }

    public function recordLocation(int $studentId, string $eventType, array $input, int $userId, $refId = null): array
    {
        $lat = isset($input['latitude']) && is_numeric($input['latitude']) ? (float)$input['latitude'] : null;
        $lng = isset($input['longitude']) && is_numeric($input['longitude']) ? (float)$input['longitude'] : null;
        $accuracy = isset($input['accuracy']) && is_numeric($input['accuracy']) ? (float)$input['accuracy'] : null;
        $maps = $lat !== null && $lng !== null ? 'https://maps.google.com/?q=' . $lat . ',' . $lng : null;
        $this->ci->db->insert('safety_location_events', [
            'id_siswa' => $studentId, 'event_type' => $eventType, 'latitude' => $lat, 'longitude' => $lng,
            'accuracy' => $accuracy, 'maps_url' => $maps, 'source_ref_id' => $refId ? (int)$refId : null,
            'created_by_user_id' => $userId,
        ]);
        return ['id' => (int)$this->ci->db->insert_id(), 'maps_url' => $maps];
    }

    public function locationHistory(int $studentId, int $limit = 100): array
    {
        return $this->ci->db->where('id_siswa', $studentId)->order_by('id', 'DESC')->limit($limit)->get('safety_location_events')->result();
    }

    public function pendingPing(int $studentId): ?object
    {
        return $this->ci->db->query(
            "SELECT id, created_at FROM safety_location_events
             WHERE id_siswa = ? AND event_type = 'ping_request'
               AND responded_at IS NULL AND created_at >= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
             ORDER BY id DESC LIMIT 1",
            [$studentId]
        )->row();
    }

    public function respondToPing(int $studentId, int $pingId, array $input, int $userId): array
    {
        if ($pingId <= 0) throw new Portal_exception('ID permintaan lokasi tidak valid.');
        $db =& $this->ci->db;
        if (!$db->trans_begin()) throw new Portal_exception('Transaksi respons lokasi gagal dimulai.', 500, 'PING_FAILED');
        try {
            $request = $db->query(
                "SELECT id FROM safety_location_events
                 WHERE id = ? AND id_siswa = ? AND event_type = 'ping_request'
                   AND responded_at IS NULL AND created_at >= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
                 LIMIT 1 FOR UPDATE",
                [$pingId, $studentId]
            )->row();
            if (!$request) throw new Portal_exception('Permintaan lokasi tidak ditemukan, kedaluwarsa, atau sudah dijawab.', 409, 'PING_NOT_PENDING');
            $location = $this->recordLocation($studentId, 'ping_response', $input, $userId, $pingId);
            $db->where('id', $pingId)->update('safety_location_events', ['responded_at' => date('Y-m-d H:i:s')]);
            if (!$db->trans_status() || !$db->trans_commit()) throw new Portal_exception('Respons lokasi gagal disimpan.', 500, 'PING_FAILED');
            return ['ping_id' => $pingId, 'status' => 'responded', 'maps_url' => $location['maps_url']];
        } catch (Throwable $e) {
            $db->trans_rollback();
            throw $e;
        }
    }

    public function enqueueWa(string $phone, string $name, string $message, string $kind, int $studentId, $refId = null): void
    {
        if ($phone === '') return;
        $this->ci->db->insert('wa_outbox', [
            'tujuan' => $phone, 'nama_penerima' => $name ?: null, 'pesan' => $message,
            'jenis' => $kind, 'id_siswa' => $studentId, 'ref_id' => $refId ? (int)$refId : null,
            'status' => 'antri', 'jadwal_kirim' => date('Y-m-d H:i:s'),
        ]);
    }

    public function sosStudent($user, array $input): array
    {
        $student = $this->studentForUser($user);
        if (!$student) throw new Portal_exception('Akun belum terhubung ke data siswa.', 403, 'STUDENT_NOT_LINKED');
        $lat = (float)($input['latitude'] ?? 0); $lng = (float)($input['longitude'] ?? 0);
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) throw new Portal_exception('Koordinat GPS tidak valid.');
        $note = mb_substr(trim(strip_tags((string)($input['note'] ?? 'Darurat'))), 0, 255);
        $maps = 'https://maps.google.com/?q=' . $lat . ',' . $lng;
        $this->ci->db->insert('safety_sos_events', [
            'id_siswa' => (int)$student->id_siswa, 'reported_by_user_id' => (int)$user->id,
            'source' => 'student', 'latitude' => $lat, 'longitude' => $lng,
            'accuracy' => is_numeric($input['accuracy'] ?? null) ? (float)$input['accuracy'] : null,
            'maps_url' => $maps, 'note' => $note,
        ]);
        $id = (int)$this->ci->db->insert_id();
        $this->recordLocation((int)$student->id_siswa, 'sos', $input, (int)$user->id, $id);
        $message = "DARURAT SOS #1 - {$student->nama}. Lokasi: {$maps}. Catatan: {$note}";
        $parents = $this->ci->db->select('u.phone,u.first_name,u.last_name')->from('parent_siswa ps')->join('users u','u.id=ps.user_id','inner')->where('ps.id_siswa',(int)$student->id_siswa)->get()->result();
        foreach ($parents as $p) $this->enqueueWa((string)$p->phone, trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? '')), $message, 'sos_prioritas_1', (int)$student->id_siswa, $id);
        $this->enqueueSafetyPicket($message, (int)$student->id_siswa, $id);
        return ['id' => $id, 'status' => 'active', 'maps_url' => $maps];
    }

    protected function enqueueSafetyPicket(string $message, int $studentId, int $refId): void
    {
        $users = $this->ci->db->select('u.id,u.phone,u.first_name,u.last_name')->from('users u')->join('users_groups ug','ug.user_id=u.id','inner')->join('groups g','g.id=ug.group_id','inner')->where_in('g.name',['admin','kesiswaan','bk'])->where('u.active',1)->get()->result();
        foreach ($users as $u) $this->enqueueWa((string)$u->phone, trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? '')), $message, 'sos_prioritas_1', $studentId, $refId);
    }

    public function sosStaff($user, array $input): array
    {
        $lat = (float)($input['latitude'] ?? 0); $lng = (float)($input['longitude'] ?? 0);
        $note = mb_substr(trim(strip_tags((string)($input['note'] ?? 'Darurat lapangan'))), 0, 255);
        $maps = $lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180 ? 'https://maps.google.com/?q=' . $lat . ',' . $lng : null;
        $this->ci->db->insert('safety_sos_events', [
            'reported_by_user_id' => (int)$user->id, 'source' => 'staff',
            'latitude' => $lat ?: null, 'longitude' => $lng ?: null,
            'accuracy' => is_numeric($input['accuracy'] ?? null) ? (float)$input['accuracy'] : null,
            'maps_url' => $maps, 'note' => $note,
        ]);
        $id = (int)$this->ci->db->insert_id();
        $message = "DARURAT LAPANGAN #1 - {$user->first_name}. " . ($maps ? "Lokasi: {$maps}. " : '') . "Catatan: {$note}";
        $users = $this->ci->db->select('u.id,u.phone,u.first_name,u.last_name')->from('users u')->join('users_groups ug','ug.user_id=u.id','inner')->join('groups g','g.id=ug.group_id','inner')->where_in('g.name',['admin','kepsek','waka','kesiswaan'])->where('u.active',1)->get()->result();
        foreach ($users as $u) $this->enqueueWa((string)$u->phone, trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? '')), $message, 'staff_sos_prioritas_1', 0, $id);
        return ['id' => $id, 'status' => 'active', 'maps_url' => $maps];
    }

    public function activeSos(): array
    {
        return $this->ci->db->where('status','active')->order_by('id','DESC')->limit(100)->get('safety_sos_events')->result();
    }
}
