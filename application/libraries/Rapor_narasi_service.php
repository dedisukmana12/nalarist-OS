<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Rapor_exception.php';
require_once __DIR__ . '/Portal_exception.php';
require_once __DIR__ . '/Portal_security.php';

/** PAUD/JSAN narrative child-development reports. */
class Rapor_narasi_service
{
    protected $ci;
    protected $security;

    protected $domains = [
        'agama_budi_pekerti' => 'Agama & Budi Pekerti',
        'jati_diri' => 'Jati Diri',
        'literasi_matematika_sains_teknologi_rekayasa_seni' => 'Dasar Literasi, Matematika, Sains, Teknologi, Rekayasa & Seni',
    ];

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->library('Portal_security', null, 'portal_security');
        $this->security = $this->ci->portal_security;
        $this->ensureSchema();
    }

    protected function ensureSchema(): void
    {
        $this->ci->db->query("CREATE TABLE IF NOT EXISTS `rapor_narasi` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_siswa` INT NOT NULL,
            `id_tp` INT NOT NULL,
            `id_smt` INT NOT NULL,
            `id_kelas` INT NOT NULL,
            `semester` VARCHAR(30) NULL,
            `status` ENUM('draft','final') NOT NULL DEFAULT 'draft',
            `refleksi_ortu` TEXT NULL,
            `catatan_guru` TEXT NULL,
            `tanggal` DATE NULL,
            `created_by` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_rapor_narasi` (`id_siswa`,`id_tp`,`id_smt`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->ci->db->query("CREATE TABLE IF NOT EXISTS `rapor_narasi_item` (
            `rapor_id` INT NOT NULL,
            `domain` VARCHAR(80) NOT NULL,
            `deskripsi` TEXT NULL,
            `status` ENUM('mulai','berkembang','sesuai','sangat_baik') NOT NULL DEFAULT 'mulai',
            PRIMARY KEY (`rapor_id`,`domain`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->ci->db->query("CREATE TABLE IF NOT EXISTS `rapor_narasi_lampiran` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `rapor_id` INT NOT NULL,
            `file_path` VARCHAR(255) NOT NULL,
            `nama_file` VARCHAR(255) NULL,
            `mime` VARCHAR(100) NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_narasi_lampiran` (`rapor_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    protected function period(): array { return $this->ci->rapor_auth->period(); }

    public function listReport($user): array
    {
        $p = $this->period();
        $query = $this->ci->db->select('rn.*, ms.nama, ms.nis, mk.nama_kelas')
            ->from('rapor_narasi rn')->join('master_siswa ms', 'ms.id_siswa = rn.id_siswa', 'inner')
            ->join('master_kelas mk', 'mk.id_kelas = rn.id_kelas', 'left')
            ->where('rn.id_tp', $p['id_tp'])->where('rn.id_smt', $p['id_smt']);
        if (!$this->ci->rapor_auth->globalManager($user)) {
            $classes = $this->ci->rapor_auth->waliClassIds($user);
            if (!$classes) return ['items' => []];
            $query->where_in('rn.id_kelas', $classes);
        }
        return ['items' => $query->order_by('ms.nama', 'ASC')->get()->result()];
    }

    public function saveReport($user, array $input): array
    {
        $p = $this->period();
        $studentId = (int)($input['id_siswa'] ?? 0);
        $class = $this->ci->rapor_auth->assertStudentReportAccess($user, $studentId);
        $id = (int)($input['id'] ?? 0);
        $existing = $id > 0 ? $this->ci->db->get_where('rapor_narasi', ['id' => $id, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->row() : null;
        if ($id > 0 && !$existing) throw new Rapor_exception('Rapor narasi tidak ditemukan.', 404, 'NOT_FOUND');
        if ($existing) $this->ci->rapor_auth->assertWaliClass($user, (int)$existing->id_kelas);
        $status = (string)($input['status'] ?? 'draft');
        if (!in_array($status, ['draft', 'final'], true)) throw new Rapor_exception('Status rapor tidak valid.');
        $refleksi = $this->security->optionalText($input['refleksi_ortu'] ?? '', 10000);
        $catatan = $this->security->optionalText($input['catatan_guru'] ?? '', 10000);
        $tanggal = $this->security->dateValue($input['tanggal'] ?? date('Y-m-d'), 'Tanggal rapor');
        $items = is_array($input['items'] ?? null) ? $input['items'] : [];
        $normalizedItems = [];
        foreach ($items as $item) {
            $domain = (string)($item['domain'] ?? '');
            if (!isset($this->domains[$domain])) continue;
            $itemStatus = (string)($item['status'] ?? 'mulai');
            if (!in_array($itemStatus, ['mulai', 'berkembang', 'sesuai', 'sangat_baik'], true)) $itemStatus = 'mulai';
            $normalizedItems[$domain] = ['domain' => $domain, 'deskripsi' => $this->security->optionalText($item['deskripsi'] ?? '', 10000), 'status' => $itemStatus];
        }
        $uploads = [];
        try {
            if (!empty($_FILES['lampiran']) && is_array($_FILES['lampiran']['name'] ?? null)) {
                $count = count($_FILES['lampiran']['name']);
                for ($index = 0; $index < $count; $index++) {
                    $error = (int)($_FILES['lampiran']['error'][$index] ?? UPLOAD_ERR_NO_FILE);
                    if ($error === UPLOAD_ERR_NO_FILE) continue;
                    if ($error !== UPLOAD_ERR_OK) throw new Portal_exception('Lampiran gagal diunggah.');
                    $_FILES['narasi_lampiran_tmp'] = [
                        'name' => $_FILES['lampiran']['name'][$index], 'type' => $_FILES['lampiran']['type'][$index],
                        'tmp_name' => $_FILES['lampiran']['tmp_name'][$index], 'error' => $_FILES['lampiran']['error'][$index], 'size' => $_FILES['lampiran']['size'][$index],
                    ];
                    $uploads[] = $this->security->upload('narasi_lampiran_tmp', 'rapor/narasi', ['png', 'jpg', 'jpeg', 'webp', 'pdf'], 3);
                }
            }
        } catch (Throwable $e) {
            foreach ($uploads as $upload) @unlink(FCPATH . $upload['path_file']);
            throw $e;
        }

        $this->ci->db->trans_begin();
        $payload = [
            'id_siswa' => $studentId, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt'], 'id_kelas' => (int)$class['id_kelas'],
            'semester' => $p['semester'], 'status' => $status, 'refleksi_ortu' => $refleksi,
            'catatan_guru' => $catatan, 'tanggal' => $tanggal, 'created_by' => (int)$user->id,
        ];
        if ($existing) $this->ci->db->where('id', (int)$existing->id)->update('rapor_narasi', $payload);
        else { $this->ci->db->insert('rapor_narasi', $payload); $id = (int)$this->ci->db->insert_id(); }
        $this->ci->db->where('rapor_id', $id)->delete('rapor_narasi_item');
        foreach ($normalizedItems as $item) $this->ci->db->insert('rapor_narasi_item', array_merge(['rapor_id' => $id], $item));
        foreach ($uploads as $upload) $this->ci->db->insert('rapor_narasi_lampiran', ['rapor_id' => $id, 'file_path' => $upload['path_file'], 'nama_file' => $upload['nama_file'], 'mime' => $upload['mime']]);
        $deleteIds = array_values(array_filter(array_map('intval', (array)($input['delete_attachment_ids'] ?? []))));
        if ($deleteIds) {
            $rows = $this->ci->db->where_in('id', $deleteIds)->where('rapor_id', $id)->get('rapor_narasi_lampiran')->result();
            foreach ($rows as $row) { $this->removeFile($row->file_path); $this->ci->db->delete('rapor_narasi_lampiran', ['id' => $row->id]); }
        }
        if ($this->ci->db->trans_status() === false) {
            $this->ci->db->trans_rollback();
            foreach ($uploads as $upload) @unlink(FCPATH . $upload['path_file']);
            throw new Rapor_exception('Rapor narasi gagal disimpan.', 500, 'SAVE_FAILED');
        }
        $this->ci->db->trans_commit();
        return $this->report($id);
    }

    public function deleteReport($user, int $id): array
    {
        $row = $this->ci->db->get_where('rapor_narasi', ['id' => $id])->row();
        if (!$row) throw new Rapor_exception('Rapor narasi tidak ditemukan.', 404, 'NOT_FOUND');
        if (!$this->ci->rapor_auth->globalManager($user)) $this->ci->rapor_auth->assertWaliClass($user, (int)$row->id_kelas);
        foreach ($this->ci->db->where('rapor_id', $id)->get('rapor_narasi_lampiran')->result() as $file) $this->removeFile($file->file_path);
        $this->ci->db->where('rapor_id', $id)->delete('rapor_narasi_item');
        $this->ci->db->where('rapor_id', $id)->delete('rapor_narasi_lampiran');
        $this->ci->db->delete('rapor_narasi', ['id' => $id]);
        return ['deleted' => true];
    }

    public function report(int $id): array
    {
        $row = $this->ci->db->select('rn.*, ms.nama, ms.nis, ms.nisn, mk.nama_kelas, g.nama_guru AS nama_wali')
            ->from('rapor_narasi rn')->join('master_siswa ms', 'ms.id_siswa = rn.id_siswa', 'inner')
            ->join('master_kelas mk', 'mk.id_kelas = rn.id_kelas', 'left')->join('master_guru g', 'g.id_guru = mk.guru_id', 'left')
            ->where('rn.id', $id)->get()->row();
        if (!$row) throw new Rapor_exception('Rapor narasi tidak ditemukan.', 404, 'NOT_FOUND');
        $items = $this->ci->db->where('rapor_id', $id)->get('rapor_narasi_item')->result();
        foreach ($items as $item) $item->label = $this->domains[$item->domain] ?? $item->domain;
        $lampiran = $this->ci->db->where('rapor_id', $id)->order_by('id')->get('rapor_narasi_lampiran')->result();
        foreach ($lampiran as $file) $file->url = base_url($file->file_path);
        return ['report' => $row, 'items' => $items, 'lampiran' => $lampiran, 'domains' => $this->domains];
    }

    public function printHtml(int $id): string
    {
        $data = $this->report($id);
        $report = $data['report'];
        $setting = $this->ci->dashboard->getSetting();
        $e = static function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); };
        $items = '';
        foreach ($data['items'] as $item) {
            $items .= '<section class="domain"><h3>' . $e($item->label) . '</h3><p><strong>Status:</strong> ' . $e(ucfirst(str_replace('_', ' ', $item->status))) . '</p><p>' . nl2br($e($item->deskripsi)) . '</p></section>';
        }
        $photos = '';
        foreach ($data['lampiran'] as $file) {
            $photos .= preg_match('~^image/~', (string)$file->mime) ? '<img src="' . $e($file->url) . '" alt="' . $e($file->nama_file) . '" />' : '<a href="' . $e($file->url) . '">' . $e($file->nama_file) . '</a>';
        }
        return '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Rapor Narasi - ' . $e($report->nama) . '</title><style>body{font-family:Arial,sans-serif;color:#1f2937;max-width:900px;margin:32px auto;padding:0 24px;line-height:1.55}header{text-align:center;border-bottom:3px solid #0f766e;padding-bottom:16px}h1{font-size:24px;margin:4px 0}h2{font-size:19px;color:#0f766e}.meta{display:grid;grid-template-columns:1fr 1fr;gap:6px 24px;margin:20px 0}.domain{border:1px solid #d1d5db;border-radius:8px;padding:14px;margin:12px 0;break-inside:avoid}.domain h3{margin:0 0 8px;font-size:16px}.domain p{margin:4px 0}.reflection{background:#f0fdfa;border-left:4px solid #0f766e;padding:14px;margin:18px 0}.photos{display:flex;flex-wrap:wrap;gap:12px}.photos img{max-width:220px;max-height:160px;object-fit:contain;border:1px solid #d1d5db;padding:4px}.signature{display:flex;justify-content:space-between;margin-top:36px}@media print{body{margin:0;max-width:none}.no-print{display:none}}</style></head><body><button class="no-print" onclick="window.print()">Cetak / Simpan PDF</button><header><h1>' . $e($setting->sekolah ?? 'Sekolah') . '</h1><p>' . $e($setting->alamat ?? '') . '</p><h2>Rapor Narasi Perkembangan Anak</h2><p>PAUD/TK/RA / Sekolah Alam</p></header><div class="meta"><div><strong>Nama:</strong> ' . $e($report->nama) . '</div><div><strong>NIS:</strong> ' . $e($report->nis) . '</div><div><strong>Kelas:</strong> ' . $e($report->nama_kelas) . '</div><div><strong>Semester:</strong> ' . $e($report->semester) . '</div><div><strong>Tanggal:</strong> ' . $e($report->tanggal) . '</div><div><strong>Status:</strong> ' . $e($report->status) . '</div></div>' . $items . '<div class="reflection"><h3>Refleksi Orang Tua</h3><p>' . nl2br($e($report->refleksi_ortu)) . '</p></div><h3>Lampiran Foto / Karya Anak</h3><div class="photos">' . $photos . '</div><div class="signature"><div>Guru / Wali Kelas<br><br><strong>' . $e($report->nama_wali) . '</strong></div><div>Orang Tua / Wali<br><br><br>____________________</div></div></body></html>';
    }

    protected function removeFile($path): void
    {
        if (!$path || strpos($path, '..') !== false || strpos($path, 'uploads/') !== 0) return;
        $full = FCPATH . $path;
        if (is_file($full)) @unlink($full);
    }
}
