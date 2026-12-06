<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Parent_notification_schema.php';

/**
 * Unified Multi-Channel Parent Notification & Admission Tracking Service.
 *
 * Single Source of Truth for PPDB status across:
 *   1. WhatsApp (via Ppdb_whatsapp_service)
 *   2. Android Parent App Push Notification (via Fcm_push_service)
 *   3. In-App & Parent Web Notification Center (via ppdb_parent_notifications)
 *
 * Guarantees:
 * - Fault isolation: failure in one channel NEVER blocks status persistence or other channels.
 * - Zero PII leakage in push payloads (no NIK, no KK, no sensitive document URLs).
 * - Deterministic idempotency per event to prevent duplicate notifications.
 */
class Parent_notification_service
{
    public const EVENT_META = [
        'registration_success' => ['Pendaftaran PPDB Berhasil', 'Pendaftaran calon peserta didik telah diterima. Pantau status & unggah berkas di portal.', 'berkas'],
        'doc_incomplete' => ['Berkas Pendaftaran Belum Lengkap', 'Mohon lengkapi berkas persyaratan pendaftaran melalui portal PPDB.', 'berkas'],
        'doc_verifying' => ['Berkas Sedang Diverifikasi', 'Berkas pendaftaran telah diterima dan sedang diperiksa panitia.', 'berkas'],
        'doc_revision_needed' => ['Berkas Perlu Diperbaiki', 'Ada catatan perbaikan berkas dari verifikator. Silakan periksa detail di portal.', 'berkas'],
        'doc_complete' => ['Berkas Dinyatakan Lengkap', 'Seluruh berkas persyaratan telah terverifikasi lengkap dan valid.', 'timeline'],
        'selection_schedule_available' => ['Jadwal Seleksi Tersedia', 'Jadwal seleksi PPDB telah diumumkan. Lihat detail jadwal pada halaman pendaftaran.', 'seleksi'],
        'selection_result_announced' => ['Hasil Seleksi Diumumkan', 'Hasil seleksi PPDB telah tersedia. Silakan buka detail pendaftaran untuk melihat status.', 'seleksi'],
        'accepted' => ['Selamat! Dinyatakan Diterima', 'Calon peserta didik dinyatakan DITERIMA. Silakan periksa instruksi daftar ulang.', 'daftar-ulang'],
        'rejected' => ['Pengumuman Hasil Seleksi', 'Hasil seleksi PPDB telah diumumkan. Terima kasih atas partisipasi Anda.', 'seleksi'],
        'awaiting_reregistration' => ['Menunggu Daftar Ulang', 'Silakan selesaikan proses daftar ulang sebelum batas akhir yang ditentukan.', 'daftar-ulang'],
        'reregistration_deadline_reminder' => ['Pengingat Batas Daftar Ulang', 'Batas akhir daftar ulang segera tiba. Mohon segera menyelesaikan daftar ulang.', 'daftar-ulang'],
        'reregistration_completed' => ['Daftar Ulang Selesai', 'Proses daftar ulang telah diverifikasi selesai oleh panitia sekolah.', 'timeline'],
    ];

    protected $ci;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->library('Ppdb_governance_service', null, 'ppdb_gov');
        $this->ci->load->library('Ppdb_whatsapp_service', null, 'ppdb_wa');
        $this->ci->load->library('Fcm_push_service', null, 'fcm_push');
        $this->ci->load->library('Audit_logger', null, 'audit_logger');
    }

    public function schemaReady(): bool
    {
        foreach (Parent_notification_schema::tables() as $t) {
            if (!$this->ci->db->table_exists($t)) return false;
        }
        return true;
    }

    /* ------------------------------------------------------------------ *
     * Multi-Channel Event Dispatch (Fault-Isolated & Idempotent)
     * ------------------------------------------------------------------ */

    public function dispatchAdmissionEvent(string $eventKey, int $pesertaId, int $actorUserId = 0, array $context = []): array
    {
        if ($pesertaId <= 0) {
            return ['ok' => false, 'skipped' => true];
        }

        $peserta = $this->loadApplicant($pesertaId);
        if (!$peserta) {
            return ['ok' => false, 'skipped' => true, 'reason' => 'not_found'];
        }

        $prefs = $this->getPreferences($pesertaId);
        $dedupeKey = !empty($context['dedupe_key']) ? (string)$context['dedupe_key'] : date('Y-m-d');
        $idemKey = substr("mch:{$eventKey}:p:{$pesertaId}:{$dedupeKey}", 0, 120);

        $meta = self::EVENT_META[$eventKey] ?? ['Pembaruan Status PPDB', 'Terdapat pembaruan pada status pendaftaran Anda. Silakan buka detail di portal.', 'timeline'];
        $title = $context['title'] ?? $meta[0];
        $conciseBody = $context['concise_body'] ?? ($meta[1] . ' (' . $peserta->no_peserta . ')');
        // Guarantee zero PII (no 16-digit NIK/KK)
        $conciseBody = preg_replace('/(?<!\d)\d{16}(?!\d)/', '[DISENSOR]', $conciseBody) ?? $conciseBody;
        $section = $meta[2];
        $deepLink = "nos://ppdb/admission/{$pesertaId}?event={$eventKey}&section={$section}";
        $webUrl = "/app/public/ppdb?section={$section}";

        $results = [
            'in_app' => ['status' => 'skipped'],
            'whatsapp' => ['status' => 'skipped'],
            'push' => ['status' => 'skipped'],
        ];
        $notifId = 0;

        // Channel 1: In-App & Parent Web Notification Center (idempotent)
        if ($this->schemaReady() && !empty($prefs['pref_in_app'])) {
            try {
                $existing = $this->ci->db->get_where('ppdb_parent_notifications', ['idempotency_key' => $idemKey])->row();
                if ($existing) {
                    return ['ok' => true, 'deduplicated' => true, 'notification_id' => (int)$existing->id];
                }
                $this->ci->db->insert('ppdb_parent_notifications', [
                    'idempotency_key' => $idemKey,
                    'peserta_id' => $pesertaId,
                    'parent_user_id' => !empty($peserta->parent_user_id) ? (int)$peserta->parent_user_id : null,
                    'event_key' => $eventKey,
                    'title' => mb_substr($title, 0, 150),
                    'body' => $conciseBody,
                    'deep_link' => $deepLink,
                    'web_url' => $webUrl,
                    'is_read' => 0,
                    'created_by' => $actorUserId ?: null,
                ]);
                $notifId = (int)$this->ci->db->insert_id();
                $results['in_app'] = ['status' => 'delivered', 'id' => $notifId];
            } catch (\Throwable $e) {
                log_message('error', 'Parent_notification_service in_app failed: ' . $e->getMessage());
                $results['in_app'] = ['status' => 'failed', 'error' => substr($e->getMessage(), 0, 120)];
            }
        }

        // Channel 2: WhatsApp Automation (reuses Ppdb_whatsapp_service; records skipped_opt_out when opted out; isolated try/catch)
        try {
            if (empty($prefs['pref_whatsapp']) && $this->ci->db->field_exists('wa_opt_out', 'ppdb_peserta')) {
                // Ensure triggerEvent records skipped_opt_out for auditability without queuing delivery
                $waRes = $this->ci->ppdb_wa->triggerEvent($eventKey, $pesertaId, $actorUserId, $context);
                $results['whatsapp'] = ['status' => !empty($waRes['skipped_opt_out']) ? 'skipped_opt_out' : 'disabled_by_preference', 'message_id' => $waRes['message_id'] ?? null];
            } else {
                $waRes = $this->ci->ppdb_wa->triggerEvent($eventKey, $pesertaId, $actorUserId, $context);
                $results['whatsapp'] = [
                    'status' => !empty($waRes['queued']) ? 'queued' : (!empty($waRes['deduplicated']) ? 'deduplicated' : (!empty($waRes['skipped_opt_out']) ? 'skipped_opt_out' : 'skipped')),
                    'message_id' => $waRes['message_id'] ?? null,
                ];
            }
        } catch (\Throwable $e) {
            log_message('error', 'Parent_notification_service whatsapp failed: ' . $e->getMessage());
            $results['whatsapp'] = ['status' => 'failed', 'error' => substr($e->getMessage(), 0, 120)];
        }

        // Channel 3: Android Push Notification via FCM (concise, non-PII payload + deep link; isolated try/catch)
        if (!empty($prefs['pref_push'])) {
            try {
                $tokens = $this->activeDeviceTokensForApplicant($peserta);
                if (empty($tokens)) {
                    $results['push'] = ['status' => 'no_device_registered'];
                } else {
                    $pushData = [
                        'type' => 'ppdb_admission',
                        'event_key' => $eventKey,
                        'peserta_id' => (string)$pesertaId,
                        'notification_id' => (string)$notifId,
                        'deep_link' => $deepLink,
                        'web_url' => $webUrl,
                    ];
                    $fcmRes = $this->ci->fcm_push->send($tokens, $title, $conciseBody, $pushData);
                    $results['push'] = [
                        'status' => count($fcmRes['sent']) > 0 ? 'sent' : 'failed',
                        'sent_count' => count($fcmRes['sent']),
                        'failed_count' => count($fcmRes['failed']),
                    ];
                }
            } catch (\Throwable $e) {
                log_message('error', 'Parent_notification_service push failed: ' . $e->getMessage());
                $results['push'] = ['status' => 'failed', 'error' => substr($e->getMessage(), 0, 120)];
            }
        } else {
            $results['push'] = ['status' => 'disabled_by_preference'];
        }

        // Persist per-channel delivery summary on the in-app notification row
        if ($notifId > 0) {
            $this->ci->db->where('id', $notifId)->update('ppdb_parent_notifications', [
                'channel_results_json' => json_encode($results, JSON_UNESCAPED_UNICODE),
            ]);
        }

        return ['ok' => true, 'notification_id' => $notifId, 'channels' => $results];
    }

    /**
     * Gather active, non-expired FCM tokens bound to the applicant or their linked parent user(s).
     */
    protected function activeDeviceTokensForApplicant($peserta): array
    {
        if (!$this->ci->db->table_exists('fcm_device_tokens')) return [];
        $hasActive = $this->ci->db->field_exists('is_active', 'fcm_device_tokens');
        $hasPeserta = $this->ci->db->field_exists('peserta_id', 'fcm_device_tokens');

        $parentUserIds = [];
        if (!empty($peserta->parent_user_id)) {
            $parentUserIds[] = (int)$peserta->parent_user_id;
        }
        if (!empty($peserta->id_siswa_migrasi) && $this->ci->db->table_exists('parent_siswa')) {
            $rows = $this->ci->db->select('user_id')->where('id_siswa', (int)$peserta->id_siswa_migrasi)->get('parent_siswa')->result();
            foreach ($rows as $r) $parentUserIds[] = (int)$r->user_id;
        }
        $parentUserIds = array_values(array_unique(array_filter($parentUserIds)));

        if (!$hasPeserta && empty($parentUserIds)) return [];

        $this->ci->db->select('device_token')->from('fcm_device_tokens');
        if ($hasActive) $this->ci->db->where('is_active', 1);
        $this->ci->db->group_start()
            ->where('expires_at IS NULL', null, false)
            ->or_where('expires_at >', date('Y-m-d H:i:s'))
            ->group_end();

        $this->ci->db->group_start();
        if ($hasPeserta) {
            $this->ci->db->where('peserta_id', (int)$peserta->id);
        }
        if (!empty($parentUserIds)) {
            if ($hasPeserta) $this->ci->db->or_where_in('user_id', $parentUserIds);
            else $this->ci->db->where_in('user_id', $parentUserIds);
        }
        $this->ci->db->group_end();

        $rows = $this->ci->db->get()->result();
        return array_values(array_unique(array_map(static function ($r) { return (string)$r->device_token; }, $rows)));
    }

    /* ------------------------------------------------------------------ *
     * Single Source of Truth Admission Tracking Payload
     * ------------------------------------------------------------------ */

    public function buildAdmissionTracking(int $pesertaId): ?array
    {
        $row = $this->loadApplicant($pesertaId);
        if (!$row) return null;

        $stage = $this->ci->ppdb_gov->computeStage($row);
        $stageLabel = $this->ci->ppdb_gov->stageLabel($stage);
        $berkas = $this->ci->db->select('id, jenis_berkas, nama_file, ukuran_kb, status_verifikasi, catatan, created_at')
            ->where('peserta_id', $pesertaId)->order_by('id', 'DESC')->get('ppdb_berkas')->result();

        $timeline = $this->buildTimeline($row, $berkas);
        $unread = $this->unreadCount($pesertaId);
        $prefs = $this->getPreferences($pesertaId);

        $reregInstructions = $row->status_kelulusan === 'lulus'
            ? ($row->status_daftar_ulang === 'selesai'
                ? 'Daftar ulang Anda telah terverifikasi selesai. Menunggu penempatan kelas resmi oleh sekolah.'
                : 'Silakan lengkapi daftar ulang dengan membawa dokumen asli ke panitia sekolah sebelum batas akhir daftar ulang.')
            : null;

        return [
            'peserta_id' => (int)$row->id,
            'no_peserta' => $row->no_peserta,
            'nama_lengkap' => $row->nama_lengkap,
            'jenis_kelamin' => $row->jenis_kelamin,
            'nisn_masked' => $this->maskId((string)$row->nisn),
            'nama_gelombang' => $row->nama_gelombang ?? '-',
            'nama_jalur' => $row->nama_jalur ?? '-',
            'stage' => $stage,
            'stage_label' => $stageLabel,
            'status_bayar' => $row->status_bayar,
            'status_berkas' => $row->status_berkas,
            'catatan_berkas' => $row->catatan_berkas,
            'status_kelulusan' => $row->status_kelulusan,
            'catatan_seleksi' => $row->catatan_seleksi,
            'jadwal_seleksi' => $row->jadwal_seleksi ?? null,
            'tgl_pengumuman' => $row->tgl_pengumuman ?? null,
            'status_daftar_ulang' => $row->status_daftar_ulang,
            'batas_daftar_ulang' => $row->batas_daftar_ulang ?? null,
            'daftar_ulang_note' => $row->daftar_ulang_note ?? null,
            'daftar_ulang_instructions' => $reregInstructions,
            'is_official_student' => !empty($row->id_siswa_migrasi),
            'kelas_diterima' => $row->kelas_diterima ?? null,
            'created_at' => $row->created_at,
            'berkas' => $berkas,
            'timeline' => $timeline,
            'unread_notifications' => $unread,
            'preferences' => $prefs,
            'deep_link' => "nos://ppdb/admission/{$pesertaId}",
        ];
    }

    protected function buildTimeline($row, array $berkas): array
    {
        $paid = in_array($row->status_bayar, ['lunas', 'gratis'], true);
        $docDone = $row->status_berkas === 'lengkap';
        $docRevision = $row->status_berkas === 'perlu_revisi';
        $selDecided = $row->status_kelulusan !== 'proses';
        $accepted = $row->status_kelulusan === 'lulus';
        $duDone = $row->status_daftar_ulang === 'selesai';
        $promoted = !empty($row->id_siswa_migrasi);

        return [
            ['key' => 'pendaftaran', 'label' => 'Pendaftaran Diterima', 'state' => 'done', 'timestamp' => $row->created_at, 'note' => 'No. Pendaftaran ' . $row->no_peserta],
            ['key' => 'pembayaran', 'label' => 'Verifikasi Pembayaran', 'state' => $paid ? 'done' : ($row->status_bayar === 'menunggu_verifikasi' ? 'current' : 'pending'), 'timestamp' => $row->tgl_bayar ?? null, 'note' => 'Status: ' . $row->status_bayar],
            ['key' => 'verifikasi_dokumen', 'label' => 'Verifikasi Dokumen', 'state' => $docDone ? 'done' : ($docRevision ? 'attention' : (count($berkas) > 0 ? 'current' : 'pending')), 'timestamp' => null, 'note' => $row->catatan_berkas ?: ('Status berkas: ' . $row->status_berkas)],
            ['key' => 'seleksi', 'label' => 'Seleksi & Pengumuman', 'state' => $selDecided ? ($accepted ? 'done' : 'attention') : ($docDone ? 'current' : 'pending'), 'timestamp' => $row->tgl_pengumuman ?? null, 'note' => $row->catatan_seleksi ?: ($row->jadwal_seleksi ? ('Jadwal: ' . $row->jadwal_seleksi) : ('Status: ' . $row->status_kelulusan))],
            ['key' => 'daftar_ulang', 'label' => 'Daftar Ulang', 'state' => $duDone ? 'done' : ($accepted ? 'current' : 'pending'), 'timestamp' => $row->daftar_ulang_verified_at ?? null, 'note' => $duDone ? 'Daftar ulang terverifikasi selesai' : ($row->batas_daftar_ulang ? ('Batas akhir: ' . $row->batas_daftar_ulang) : 'Menunggu daftar ulang')],
            ['key' => 'peserta_didik_resmi', 'label' => 'Peserta Didik Resmi', 'state' => $promoted ? 'done' : ($duDone ? 'current' : 'pending'), 'timestamp' => $row->migrated_at ?? null, 'note' => $promoted ? ('Ditempatkan di kelas ' . ($row->kelas_diterima ?? '-')) : 'Menunggu konfirmasi final sekolah'],
        ];
    }

    /* ------------------------------------------------------------------ *
     * Notification Center (History, Read State, Channel Preferences)
     * ------------------------------------------------------------------ */

    public function listNotifications(int $pesertaId, int $limit = 50): array
    {
        if (!$this->schemaReady()) return [];
        $rows = $this->ci->db->where('peserta_id', $pesertaId)
            ->order_by('id', 'DESC')
            ->limit(max(1, min(100, $limit)))
            ->get('ppdb_parent_notifications')->result_array();
        foreach ($rows as &$r) {
            $r['id'] = (int)$r['id'];
            $r['peserta_id'] = (int)$r['peserta_id'];
            $r['is_read'] = (int)$r['is_read'] === 1;
            $r['channels'] = !empty($r['channel_results_json']) ? json_decode($r['channel_results_json'], true) : null;
            unset($r['channel_results_json']);
        }
        unset($r);
        return $rows;
    }

    public function unreadCount(int $pesertaId): int
    {
        if (!$this->schemaReady()) return 0;
        return (int)$this->ci->db->where(['peserta_id' => $pesertaId, 'is_read' => 0])
            ->count_all_results('ppdb_parent_notifications');
    }

    public function markRead(int $pesertaId, int $notificationId = 0): array
    {
        if (!$this->schemaReady()) return ['updated' => 0, 'unread_count' => 0];
        $this->ci->db->where('peserta_id', $pesertaId)->where('is_read', 0);
        if ($notificationId > 0) {
            $this->ci->db->where('id', $notificationId);
        }
        $this->ci->db->update('ppdb_parent_notifications', ['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')]);
        return ['updated' => $this->ci->db->affected_rows(), 'unread_count' => $this->unreadCount($pesertaId)];
    }

    public function getPreferences(int $pesertaId): array
    {
        $defaults = ['pref_whatsapp' => true, 'pref_push' => true, 'pref_in_app' => true];
        if (!$this->schemaReady()) return $defaults;
        $row = $this->ci->db->get_where('ppdb_notification_preferences', ['peserta_id' => $pesertaId])->row();
        if (!$row) {
            // Respect ppdb_peserta.wa_opt_out if set
            $p = $this->ci->db->select('wa_opt_out')->get_where('ppdb_peserta', ['id' => $pesertaId])->row();
            if ($p && isset($p->wa_opt_out) && (int)$p->wa_opt_out === 1) {
                $defaults['pref_whatsapp'] = false;
            }
            return $defaults;
        }
        return [
            'pref_whatsapp' => (int)$row->pref_whatsapp === 1,
            'pref_push' => (int)$row->pref_push === 1,
            'pref_in_app' => (int)$row->pref_in_app === 1,
        ];
    }

    public function savePreferences(int $pesertaId, array $in, ?int $parentUserId = null): array
    {
        if (!$this->schemaReady()) return ['ok' => false, 'http' => 409, 'message' => 'Schema notifikasi belum dimigrasikan.'];
        $curr = $this->getPreferences($pesertaId);
        $wa = array_key_exists('pref_whatsapp', $in) ? (!empty($in['pref_whatsapp']) ? 1 : 0) : ($curr['pref_whatsapp'] ? 1 : 0);
        $push = array_key_exists('pref_push', $in) ? (!empty($in['pref_push']) ? 1 : 0) : ($curr['pref_push'] ? 1 : 0);
        $inApp = array_key_exists('pref_in_app', $in) ? (!empty($in['pref_in_app']) ? 1 : 0) : ($curr['pref_in_app'] ? 1 : 0);

        $existing = $this->ci->db->get_where('ppdb_notification_preferences', ['peserta_id' => $pesertaId])->row();
        $data = ['pref_whatsapp' => $wa, 'pref_push' => $push, 'pref_in_app' => $inApp];
        if ($parentUserId) $data['parent_user_id'] = $parentUserId;
        if ($existing) {
            $this->ci->db->where('peserta_id', $pesertaId)->update('ppdb_notification_preferences', $data);
        } else {
            $data['peserta_id'] = $pesertaId;
            $this->ci->db->insert('ppdb_notification_preferences', $data);
        }

        // Keep ppdb_peserta.wa_opt_out synchronized with pref_whatsapp
        if ($this->ci->db->field_exists('wa_opt_out', 'ppdb_peserta')) {
            $this->ci->ppdb_wa->setOptOut($pesertaId, $wa === 0, $wa === 0 ? 'Dinonaktifkan melalui preferensi kanal orang tua' : '');
        }

        return ['ok' => true, 'http' => 200, 'preferences' => $this->getPreferences($pesertaId), 'message' => 'Preferensi kanal notifikasi disimpan.'];
    }

    /* ------------------------------------------------------------------ *
     * Strict Parent Ownership Scoping (Zero Cross-Applicant Leakage)
     * ------------------------------------------------------------------ */

    public function listApplicantsForParentUser(int $parentUserId): array
    {
        if ($parentUserId <= 0) return [];
        $hasParentCol = $this->ci->db->field_exists('parent_user_id', 'ppdb_peserta');
        $childIds = [];
        if ($this->ci->db->table_exists('parent_siswa')) {
            $rows = $this->ci->db->select('id_siswa')->where('user_id', $parentUserId)->get('parent_siswa')->result();
            foreach ($rows as $r) $childIds[] = (int)$r->id_siswa;
        }
        if (!$hasParentCol && empty($childIds)) return [];

        $this->ci->db->select('p.id')->from('ppdb_peserta p')->group_start();
        if ($hasParentCol) $this->ci->db->where('p.parent_user_id', $parentUserId);
        if (!empty($childIds)) {
            if ($hasParentCol) $this->ci->db->or_where_in('p.id_siswa_migrasi', $childIds);
            else $this->ci->db->where_in('p.id_siswa_migrasi', $childIds);
        }
        $this->ci->db->group_end()->order_by('p.id', 'DESC');
        $ids = array_map(static function ($r) { return (int)$r->id; }, $this->ci->db->get()->result());

        $out = [];
        foreach ($ids as $pid) {
            $item = $this->buildAdmissionTracking($pid);
            if ($item) $out[] = $item;
        }
        return $out;
    }

    public function parentOwnsApplicant(int $parentUserId, int $pesertaId): bool
    {
        if ($parentUserId <= 0 || $pesertaId <= 0) return false;
        $row = $this->ci->db->get_where('ppdb_peserta', ['id' => $pesertaId])->row();
        if (!$row) return false;
        if (isset($row->parent_user_id) && (int)$row->parent_user_id === $parentUserId) return true;
        if (!empty($row->id_siswa_migrasi) && $this->ci->db->table_exists('parent_siswa')) {
            return $this->ci->db->where(['user_id' => $parentUserId, 'id_siswa' => (int)$row->id_siswa_migrasi])->count_all_results('parent_siswa') > 0;
        }
        return false;
    }

    protected function loadApplicant(int $pesertaId)
    {
        $select = 'p.*, g.nama AS nama_gelombang, g.tgl_pengumuman, j.nama AS nama_jalur, mk.nama_kelas AS kelas_diterima';
        if ($this->ci->db->field_exists('jadwal_seleksi', 'ppdb_gelombang')) {
            $select .= ', g.jadwal_seleksi, g.batas_daftar_ulang';
        }
        return $this->ci->db->select($select)
            ->from('ppdb_peserta p')
            ->join('ppdb_gelombang g', 'g.id = p.gelombang_id', 'left')
            ->join('ppdb_jalur j', 'j.id = p.jalur_id', 'left')
            ->join('master_kelas mk', 'mk.id_kelas = p.id_kelas_diterima', 'left')
            ->where('p.id', $pesertaId)
            ->get()->row();
    }

    protected function maskId(string $val): string
    {
        $v = trim($val);
        if (strlen($v) <= 4) return str_repeat('*', strlen($v));
        return substr($v, 0, 2) . str_repeat('*', max(2, strlen($v) - 4)) . substr($v, -2);
    }
}
