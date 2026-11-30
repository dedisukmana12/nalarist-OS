<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Portal_exception.php';

/** Supervisor-ready curriculum readiness and supervision package. */
class Supervision_package_service
{
    protected $ci;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->model('Kurikulum_model', 'kurikulum');
    }

    protected function period(): array
    {
        $tp = $this->ci->dashboard->getTahunActive();
        $smt = $this->ci->dashboard->getSemesterActive();
        return ['id_tp' => $tp ? (int)$tp->id_tp : 0, 'tahun' => $tp ? $tp->tahun : null, 'id_smt' => $smt ? (int)$smt->id_smt : 0, 'semester' => $smt ? ($smt->nama_smt ?? $smt->smt) : null];
    }

    public function package(): array
    {
        $p = $this->period();
        $setting = $this->ci->dashboard->getSetting();
        $profile = $this->ci->settings_service->schoolProfile();
        $doc = $this->ci->kurikulum->getOrCreateDokumen($p['id_tp'], $p['id_smt'], $setting);
        $perangkat = $this->ci->kurikulum->getPerangkatList($p['id_tp'], $p['id_smt']);
        $supervisi = $this->ci->kurikulum->getSupervisiList($p['id_tp'], $p['id_smt']);
        $mgmp = $this->ci->kurikulum->getMgmpLogList($p['id_tp'], $p['id_smt']);
        $stats = ['total' => count($perangkat), 'draft' => 0, 'diajukan' => 0, 'revisi' => 0, 'disahkan' => 0];
        foreach ($perangkat as $row) if (isset($stats[$row->status_verifikasi])) $stats[$row->status_verifikasi]++;
        $supervisiStats = $this->ci->kurikulum->getSupervisiStats($p['id_tp'], $p['id_smt']);
        $readiness = [
            ['key' => 'curriculum_document', 'label' => $profile['terminology']['curriculum_document'], 'ready' => !empty($doc->judul_dokumen), 'detail' => $doc->judul_dokumen ?: 'Dokumen induk belum dilengkapi'],
            ['key' => 'lesson_plans', 'label' => 'Kelengkapan Perangkat Ajar', 'ready' => $stats['total'] > 0 && $stats['disahkan'] > 0, 'detail' => $stats['disahkan'] . ' disahkan dari ' . $stats['total'] . ' perangkat ajar'],
            ['key' => 'supervision', 'label' => 'Rekap Supervisi & ' . $profile['terminology']['supervision'], 'ready' => count($supervisi) > 0, 'detail' => count($supervisi) . ' kegiatan supervisi tercatat'],
            ['key' => 'mgmp', 'label' => 'Log MGMP / Kombel', 'ready' => count($mgmp) > 0, 'detail' => count($mgmp) . ' kegiatan komunitas belajar'],
        ];
        $readyCount = count(array_filter($readiness, static function ($item) { return $item['ready']; }));
        return [
            'school' => ['nama' => $setting->sekolah ?? '', 'alamat' => $setting->alamat ?? '', 'kepsek' => $setting->kepsek ?? '', 'nip' => $setting->nip ?? ''],
            'period' => $p, 'jenjang' => $profile['jenjang_code'], 'network_preset' => $profile['network_preset'], 'terminology' => $profile['terminology'],
            'document' => $doc, 'perangkat' => $perangkat, 'perangkat_stats' => $stats,
            'supervisi' => $supervisi, 'supervisi_stats' => $supervisiStats, 'mgmp' => $mgmp,
            'readiness' => $readiness, 'ready_count' => $readyCount, 'readiness_percent' => (int)round($readyCount / count($readiness) * 100),
            'generated_at' => date('Y-m-d H:i:s'),
        ];
    }

    public function html(): string
    {
        $data = $this->package();
        $e = static function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); };
        $readiness = '';
        foreach ($data['readiness'] as $item) $readiness .= '<tr><td>' . $e($item['label']) . '</td><td>' . ($item['ready'] ? '<span class="ok">Siap</span>' : '<span class="warn">Perlu tindak lanjut</span>') . '</td><td>' . $e($item['detail']) . '</td></tr>';
        $perangkat = '';
        foreach ($data['perangkat'] as $row) $perangkat .= '<tr><td>' . $e($row->nama_guru) . '</td><td>' . $e($row->nama_mapel) . '</td><td>' . $e($row->judul) . '</td><td>' . $e($row->status_verifikasi) . '</td></tr>';
        $supervisi = '';
        foreach ($data['supervisi'] as $row) $supervisi .= '<tr><td>' . $e($row->tanggal) . '</td><td>' . $e($row->nama_guru) . '</td><td>' . $e($row->nama_mapel) . '</td><td>' . $e($row->tahap) . '</td><td>' . $e($row->nilai_akhir) . '</td><td>' . $e($row->status) . '</td></tr>';
        return '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Paket Supervisi ' . $e($data['school']['nama']) . '</title><style>body{font-family:Arial,sans-serif;max-width:1100px;margin:28px auto;padding:0 24px;color:#1f2937;line-height:1.45}header{text-align:center;border-bottom:4px solid #0f766e;padding-bottom:16px}h1{font-size:23px;margin:4px 0}h2{color:#0f766e;font-size:18px;margin-top:26px}table{width:100%;border-collapse:collapse;margin:10px 0;font-size:12px}th,td{border:1px solid #d1d5db;padding:7px;text-align:left;vertical-align:top}th{background:#f0fdfa}.ok{color:#047857;font-weight:bold}.warn{color:#b45309;font-weight:bold}.summary{display:flex;gap:16px;margin:18px 0}.card{border:1px solid #d1d5db;border-radius:8px;padding:12px;flex:1}.no-print{display:block;margin-bottom:16px}@media print{body{margin:0;max-width:none}.no-print{display:none}table{font-size:10px}}</style></head><body><button class="no-print" onclick="window.print()">Cetak / Simpan PDF</button><header><h1>' . $e($data['school']['nama']) . '</h1><p>' . $e($data['school']['alamat']) . '</p><h2>Paket Supervisi Pengawas Sekolah / Madrasah</h2><p>' . $e($data['terminology']['curriculum_document']) . ' • ' . $e($data['period']['tahun']) . ' • Semester ' . $e($data['period']['semester']) . '</p></header><div class="summary"><div class="card"><strong>Kesiapan</strong><div>' . $data['readiness_percent'] . '% (' . $data['ready_count'] . '/4)</div></div><div class="card"><strong>Perangkat Ajar</strong><div>' . $data['perangkat_stats']['disahkan'] . ' disahkan / ' . $data['perangkat_stats']['total'] . ' total</div></div><div class="card"><strong>Supervisi</strong><div>' . count($data['supervisi']) . ' kegiatan</div></div></div><h2>Ringkasan Kesiapan</h2><table><thead><tr><th>Komponen</th><th>Status</th><th>Detail</th></tr></thead><tbody>' . $readiness . '</tbody></table><h2>Kelengkapan Perangkat Ajar Guru</h2><table><thead><tr><th>Guru</th><th>Mapel</th><th>Judul</th><th>Status</th></tr></thead><tbody>' . $perangkat . '</tbody></table><h2>Rekap Supervisi & ' . $e($data['terminology']['supervision']) . '</h2><table><thead><tr><th>Tanggal</th><th>Guru</th><th>Mapel</th><th>Tahap</th><th>Nilai</th><th>Status</th></tr></thead><tbody>' . $supervisi . '</tbody></table><p>Dibuat otomatis oleh NOS pada ' . $e($data['generated_at']) . '.</p></body></html>';
    }
}
