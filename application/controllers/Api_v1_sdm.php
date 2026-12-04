<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';

/**
 * Api_v1_sdm — employee directory, daily attendance, leave, substitution and PKG.
 */
class Api_v1_sdm extends CI_Controller
{
    use Api_v1_controller_trait;

    protected $jsonBody = null;
    protected $authUser = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Sdmgtk_model', 'sdm');
        $this->load->library('Api_v1_policy', null, 'api_policy');
    }

    protected function canManage($user): bool
    {
        return $this->api_policy->can('sdm', 'manage', $user);
    }

    protected function ownPegawai($user)
    {
        if ($this->canManage($user)) return null;
        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $guru = $this->dashboard->getDataGuruByUserId((int)$user->id, $tp ? (int)$tp->id_tp : 0, $smt ? (int)$smt->id_smt : 0);
        return $guru ? $this->sdm->getPegawaiByGuruId((int)$guru->id_guru) : null;
    }

    protected function requireOwnPegawai($user)
    {
        $pegawai = $this->ownPegawai($user);
        if (!$pegawai) $this->sendError(403, 'FORBIDDEN', 'Profil SDM GTK Anda belum tersedia. Hubungi Admin/Ka TU.');
        return $pegawai;
    }

    protected function pegawaiPayload(array $in): array
    {
        $errors = [];
        $name = trim((string)($in['nama_lengkap'] ?? ''));
        if ($name === '') $errors['nama_lengkap'] = ['Nama lengkap pegawai wajib diisi.'];
        if (!empty($in['email']) && !filter_var($in['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = ['Email tidak valid.'];
        $data = [];
        foreach (['jenis_ptk', 'id_guru', 'nama_lengkap', 'nip', 'nuptk_pegid', 'jabatan', 'unit_kerja', 'status_kepegawaian', 'pangkat_golongan', 'pendidikan_terakhir', 'sertifikasi', 'tmt_kerja', 'no_hp', 'email', 'status_aktif'] as $field) {
            if (array_key_exists($field, $in)) $data[$field] = trim((string)$in[$field]);
        }
        if (array_key_exists('beban_jtm_manual', $in)) {
            $rawJtm = trim((string)$in['beban_jtm_manual']);
            $data['beban_jtm_manual'] = ($rawJtm === '' || !is_numeric($rawJtm)) ? null : max(0, min(60, (int)$rawJtm));
        }
        if (array_key_exists('tugas_tambahan_jtm', $in)) {
            $data['tugas_tambahan_jtm'] = max(0, min(24, (int)$in['tugas_tambahan_jtm']));
        }
        $data['nama_lengkap'] = mb_substr($name, 0, 150);
        $data['jenis_ptk'] = ($data['jenis_ptk'] ?? 'guru') === 'tendik' ? 'tendik' : 'guru';
        $data['id_guru'] = !empty($data['id_guru']) ? (int)$data['id_guru'] : null;
        $data['status_aktif'] = (int)($data['status_aktif'] ?? 1) ? 1 : 0;
        $data['tmt_kerja'] = !empty($data['tmt_kerja']) ? $data['tmt_kerja'] : null;
        if (!in_array($data['status_kepegawaian'] ?? 'GTY', ['PNS', 'PPPK', 'GTY', 'GTT', 'PTY', 'PTT'], true)) $errors['status_kepegawaian'] = ['Status kepegawaian tidak valid.'];
        if (!in_array($data['sertifikasi'] ?? 'belum', ['sudah', 'belum'], true)) $errors['sertifikasi'] = ['Status sertifikasi tidak valid.'];
        if (!empty($data['tmt_kerja']) && !DateTime::createFromFormat('Y-m-d', $data['tmt_kerja'])) $errors['tmt_kerja'] = ['Format tanggal harus YYYY-MM-DD.'];
        return [$data, $errors];
    }

    protected function computeJtmCompliance(array $pegawaiList): array
    {
        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $idTp = $tp ? (int)$tp->id_tp : 0;
        $idSmt = $smt ? (int)$smt->id_smt : 0;
        $jtmByGuru = [];
        if ($idTp > 0 && $idSmt > 0 && $this->db->table_exists('kelas_jadwal_mapel') && $this->db->table_exists('jabatan_guru')) {
            $jpMap = [];
            foreach ($this->db->select('id_kelas, id_mapel, COUNT(*) AS jml_jp')->from('kelas_jadwal_mapel')->where(['id_tp' => $idTp, 'id_smt' => $idSmt])->where('id_mapel >', 0)->group_by('id_kelas, id_mapel')->get()->result() as $jr) {
                $jpMap[$jr->id_kelas . '_' . $jr->id_mapel] = (int)$jr->jml_jp;
            }
            foreach ($this->db->select('id_guru, mapel_kelas')->from('jabatan_guru')->where(['id_tp' => $idTp, 'id_smt' => $idSmt])->get()->result() as $jb) {
                $mkArr = @unserialize((string)$jb->mapel_kelas);
                if (!is_array($mkArr)) $mkArr = json_decode((string)$jb->mapel_kelas, true);
                $sum = 0;
                if (is_array($mkArr)) {
                    foreach ($mkArr as $item) {
                        $idMapel = (int)($item['id_mapel'] ?? 0);
                        foreach ((array)($item['kelas_mapel'] ?? []) as $kl) {
                            $idKls = (int)($kl['kelas'] ?? 0);
                            $sum += $jpMap[$idKls . '_' . $idMapel] ?? 0;
                        }
                    }
                }
                $jtmByGuru[(int)$jb->id_guru] = ($jtmByGuru[(int)$jb->id_guru] ?? 0) + $sum;
            }
        }
        $items = [];
        $memenuhi = 0;
        $kurangSertifikasi = 0;
        foreach ($pegawaiList as $p) {
            if (($p->jenis_ptk ?? 'guru') !== 'guru' || (int)($p->status_aktif ?? 1) !== 1) continue;
            $gid = (int)($p->id_guru ?? 0);
            $jtmJadwal = $gid > 0 ? ($jtmByGuru[$gid] ?? 0) : 0;
            $tambahan = (int)($p->tugas_tambahan_jtm ?? 0);
            if ($tambahan === 0) {
                $jabLower = strtolower((string)($p->jabatan ?? ''));
                if (strpos($jabLower, 'wakil') !== false || strpos($jabLower, 'waka') !== false || strpos($jabLower, 'kepala lab') !== false || strpos($jabLower, 'kepala perpus') !== false) {
                    $tambahan = 12;
                } elseif (strpos($jabLower, 'wali kelas') !== false) {
                    $tambahan = 2;
                }
            }
            $totalJtm = ($p->beban_jtm_manual !== null && $p->beban_jtm_manual !== '') ? (int)$p->beban_jtm_manual : ($jtmJadwal + $tambahan);
            $isCert = ($p->sertifikasi ?? 'belum') === 'sudah';
            $status = $totalJtm >= 24 ? 'memenuhi' : ($isCert ? 'kurang_tpg' : 'pantau');
            if ($status === 'memenuhi') $memenuhi++;
            if ($status === 'kurang_tpg') $kurangSertifikasi++;
            $items[(int)$p->id] = [
                'id_pegawai' => (int)$p->id, 'nama_lengkap' => $p->nama_lengkap, 'sertifikasi' => $p->sertifikasi ?? 'belum',
                'jtm_jadwal' => $jtmJadwal, 'jtm_tambahan' => $tambahan, 'total_jtm' => $totalJtm,
                'min_jtm' => 24, 'kurang_jtm' => max(0, 24 - $totalJtm), 'status' => $status,
            ];
        }
        return [
            'min_jtm' => 24,
            'regulasi' => 'Permendikdasmen No. 4/2025 (Minimal 24 JTM untuk Tunjangan Profesi Guru)',
            'total_guru' => count($items),
            'memenuhi' => $memenuhi,
            'kurang_sertifikasi' => $kurangSertifikasi,
            'by_pegawai' => $items,
        ];
    }

    public function jtmCompliance()
    {
        $user = $this->requireAuth();
        $this->requirePermission('sdm', 'view');
        $manage = $this->canManage($user);
        $own = $manage ? null : $this->ownPegawai($user);
        $pegawai = $manage ? $this->sdm->getPegawaiList('guru') : ($own ? [$own] : []);
        $this->sendSuccess($this->computeJtmCompliance($pegawai), 'Analisis kepatuhan beban mengajar 24 JTM dimuat.');
    }

    public function overview()
    {
        $user = $this->requireAuth();
        $this->requirePermission('sdm', 'view');
        $manage = $this->canManage($user);
        $own = $manage ? null : $this->ownPegawai($user);
        if ($manage || !$own) $this->sdm->syncFromMasterGuru();
        if (!$manage) $own = $this->ownPegawai($user);
        $tanggal = trim((string)$this->input->get('tanggal', true)) ?: date('Y-m-d');
        $pegawai = $manage ? $this->sdm->getPegawaiList() : ($own ? [$own] : []);
        $cuti = array_values(array_filter($this->sdm->getIzinCutiList(200), static function ($row) use ($manage, $own) { return $manage || ($own && (int)$row->id_pegawai === (int)$own->id); }));
        $substitusi = array_values(array_filter($this->sdm->getSubstitusiList(200), static function ($row) use ($manage, $own) { return $manage || !$own || (int)$row->id_guru_pengganti === (int)$own->id_guru || (int)$row->id_guru_berhalangan === (int)$own->id_guru; }));
        $pkg = array_values(array_filter($this->sdm->getPkgDiklatList(200), static function ($row) use ($manage, $own) { return $manage || ($own && (int)$row->id_pegawai === (int)$own->id); }));
        $presensiMap = $this->sdm->getPresensiByDate($tanggal);
        if (!$manage) {
            $presensiMap = $own ? array_filter($presensiMap, static function ($row) use ($own) {
                return (int)$row->id_pegawai === (int)$own->id;
            }) : [];
        }
        $this->sendSuccess([
            'tanggal' => $tanggal,
            'stats' => $this->sdm->getStats($tanggal),
            'can_manage' => $manage,
            'my_pegawai' => $own,
            'pegawai' => $pegawai,
            'presensi_map' => $presensiMap,
            'cuti' => $cuti,
            'substitusi' => $substitusi,
            'pkg' => $pkg,
            'jtm_compliance' => $this->computeJtmCompliance($pegawai),
        ], 'Data SDM & presensi GTK berhasil dimuat.');
    }

    public function options()
    {
        $this->requirePermission('sdm', 'manage');
        $tp = $this->dashboard->getTahunActive(); $smt = $this->dashboard->getSemesterActive();
        $this->sendSuccess([
            'pegawai' => $this->sdm->getPegawaiList(),
            'guru' => $this->db->select('id_guru, nama_guru')->order_by('nama_guru')->get('master_guru')->result(),
            'kelas' => $this->db->select('id_kelas, nama_kelas')->where(['id_tp' => $tp ? (int)$tp->id_tp : 0, 'id_smt' => $smt ? (int)$smt->id_smt : 0])->order_by('nama_kelas')->get('master_kelas')->result(),
            'mapel' => $this->db->select('id_mapel, nama_mapel')->where('status', 1)->order_by('nama_mapel')->get('master_mapel')->result(),
        ], 'Pilihan data SDM berhasil dimuat.');
    }

    public function pegawai()
    {
        $this->requirePermission('sdm', 'manage');
        $jenis = trim((string)$this->input->get('jenis', true));
        $this->sendSuccess(['items' => $this->sdm->getPegawaiList($jenis)], 'Daftar pegawai berhasil dimuat.');
    }

    public function pegawaiSave()
    {
        $this->requirePostPermission('sdm', 'manage');
        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        if ($id > 0 && !$this->db->where('id', $id)->count_all_results('sdm_pegawai_profil')) $this->sendError(404, 'NOT_FOUND', 'Pegawai tidak ditemukan.');
        [$data, $errors] = $this->pegawaiPayload($in);
        if (!empty($data['id_guru'])) {
            if (!$this->db->where('id_guru', $data['id_guru'])->count_all_results('master_guru')) $errors['id_guru'] = ['Guru tidak ditemukan.'];
            if ($this->db->where('id_guru', $data['id_guru'])->where($id > 0 ? 'id <>' : '1', $id > 0 ? $id : 1)->count_all_results('sdm_pegawai_profil')) $errors['id_guru'] = ['Guru sudah memiliki profil SDM.'];
        }
        if ($errors) $this->sendError(422, 'VALIDATION_ERROR', 'Profil pegawai tidak valid.', $errors);
        if ($id > 0) $this->db->where('id', $id)->update('sdm_pegawai_profil', $data);
        else { $this->db->insert('sdm_pegawai_profil', $data); $id = (int)$this->db->insert_id(); }
        $this->sendSuccess(['id' => $id], 'Profil pegawai berhasil disimpan.', [], $id > 0 && (int)($in['id'] ?? 0) > 0 ? 200 : 201);
    }

    public function pegawaiDelete()
    {
        $this->requirePostPermission('sdm', 'manage');
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        if ($id <= 0 || !$this->db->where('id', $id)->count_all_results('sdm_pegawai_profil')) $this->sendError(404, 'NOT_FOUND', 'Pegawai tidak ditemukan.');
        foreach (['sdm_presensi_harian', 'sdm_izin_cuti', 'sdm_pkg_diklat'] as $table) {
            if ($this->db->where('id_pegawai', $id)->count_all_results($table) > 0) $this->sendError(409, 'IN_USE', 'Pegawai memiliki riwayat SDM. Nonaktifkan profil sebagai gantinya.');
        }
        $this->db->where('id', $id)->delete('sdm_pegawai_profil');
        $this->sendSuccess(['id' => $id], 'Profil pegawai berhasil dihapus.');
    }

    public function syncGuru()
    {
        $this->requirePostPermission('sdm', 'manage');
        $count = $this->sdm->syncFromMasterGuru();
        $this->sendSuccess(['synced' => $count], "{$count} guru baru ditambahkan ke direktori SDM.");
    }

    public function presensi()
    {
        $user = $this->requireAuth();
        $this->requirePermission('sdm', 'view');
        $manage = $this->canManage($user);
        $own = $manage ? null : $this->ownPegawai($user);
        $tanggal = trim((string)$this->input->get('tanggal', true)) ?: date('Y-m-d');
        $map = $this->sdm->getPresensiByDate($tanggal);
        if (!$manage && $own) $map = isset($map[(int)$own->id]) ? [(int)$own->id => $map[(int)$own->id]] : [];
        $this->sendSuccess(['tanggal' => $tanggal, 'pegawai' => $manage ? $this->sdm->getPegawaiList() : ($own ? [$own] : []), 'presensi_map' => $map, 'can_manage' => $manage], 'Presensi harian GTK berhasil dimuat.');
    }

    public function presensiSave()
    {
        $user = $this->requirePostPermission('sdm', 'manage');
        $in = $this->getJsonInput();
        $date = (string)($in['tanggal'] ?? date('Y-m-d'));
        if (!DateTime::createFromFormat('Y-m-d', $date)) $this->sendError(422, 'VALIDATION_ERROR', 'Tanggal presensi tidak valid.');
        $rows = (array)($in['rows'] ?? []);
        if (!$rows) $this->sendError(422, 'VALIDATION_ERROR', 'Data presensi pegawai kosong.');
        $valid = ['hadir', 'terlambat', 'izin', 'sakit', 'cuti', 'dinas_luar', 'alpha'];
        $count = 0;
        $this->db->trans_begin();
        foreach ($rows as $row) {
            $id = (int)($row['id_pegawai'] ?? 0);
            if ($id <= 0 || !$this->db->where('id', $id)->count_all_results('sdm_pegawai_profil')) continue;
            $status = (string)($row['status'] ?? 'hadir');
            if (!in_array($status, $valid, true)) $status = 'hadir';
            $this->sdm->savePresensi($id, $date, $status, (string)($row['jam_masuk'] ?? '') ?: null, (string)($row['jam_pulang'] ?? '') ?: null, (string)($row['keterangan'] ?? ''), (int)$user->id);
            $count++;
        }
        if ($this->db->trans_status() === FALSE) { $this->db->trans_rollback(); $this->sendError(500, 'SAVE_FAILED', 'Presensi GTK gagal disimpan.'); }
        $this->db->trans_commit();
        $this->sendSuccess(['saved' => $count], "Presensi {$count} pegawai berhasil disimpan.");
    }

    public function checkin()
    {
        $user = $this->requirePostPermission('sdm', 'self_checkin');
        $in = $this->getJsonInput();
        $manage = $this->canManage($user);
        $id = (int)($in['id_pegawai'] ?? 0);
        if (!$manage) {
            $own = $this->requireOwnPegawai($user);
            $id = (int)$own->id;
        }
        if ($id <= 0 || !$this->db->where('id', $id)->count_all_results('sdm_pegawai_profil')) $this->sendError(422, 'VALIDATION_ERROR', 'Profil pegawai tidak valid.');
        $today = date('Y-m-d'); $now = date('H:i:s');
        $existing = $this->db->get_where('sdm_presensi_harian', ['id_pegawai' => $id, 'tanggal' => $today])->row();
        if (($in['mode'] ?? 'masuk') === 'pulang') {
            $this->sdm->savePresensi($id, $today, $existing->status ?? 'hadir', $existing->jam_masuk ?? $now, $now, 'Check-out mandiri', (int)$user->id);
            $this->sendSuccess(['jam_pulang' => $now], "Check-out pulang tercatat pada {$now}.");
        }
        $status = strtotime($now) > strtotime('07:15:00') ? 'terlambat' : 'hadir';
        $this->sdm->savePresensi($id, $today, $status, $now, $existing->jam_pulang ?? null, 'Check-in mandiri', (int)$user->id);
        $this->sendSuccess(['status' => $status, 'jam_masuk' => $now], "Check-in masuk tercatat ({$status}).");
    }

    public function cuti()
    {
        $user = $this->requireAuth();
        $this->requirePermission('sdm', 'view');
        $manage = $this->canManage($user); $own = $manage ? null : $this->ownPegawai($user);
        $items = array_values(array_filter($this->sdm->getIzinCutiList(200), static function ($row) use ($manage, $own) { return $manage || ($own && (int)$row->id_pegawai === (int)$own->id); }));
        $this->sendSuccess(['items' => $items, 'can_manage' => $manage], 'Daftar izin & cuti berhasil dimuat.');
    }

    public function cutiSave()
    {
        $user = $this->requirePostPermission('sdm', 'self_leave');
        $in = $this->getJsonInput();
        $id = (int)($in['id_pegawai'] ?? 0);
        if (!$this->canManage($user)) $id = (int)$this->requireOwnPegawai($user)->id;
        $reason = trim((string)($in['alasan'] ?? ''));
        $start = (string)($in['tanggal_mulai'] ?? date('Y-m-d'));
        $end = (string)($in['tanggal_selesai'] ?? $start);
        if ($id <= 0 || !$this->db->where('id', $id)->count_all_results('sdm_pegawai_profil')) $this->sendError(422, 'VALIDATION_ERROR', 'Pegawai tidak valid.');
        if ($reason === '') $this->sendError(422, 'VALIDATION_ERROR', 'Alasan pengajuan wajib diisi.');
        if ($end < $start) $end = $start;
        if (!DateTime::createFromFormat('Y-m-d', $start) || !DateTime::createFromFormat('Y-m-d', $end)) $this->sendError(422, 'VALIDATION_ERROR', 'Rentang tanggal cuti tidak valid.');
        $newId = $this->sdm->saveIzinCuti(array_merge($in, ['id_pegawai' => $id, 'alasan' => $reason, 'tanggal_mulai' => $start, 'tanggal_selesai' => $end]));
        $this->sendSuccess(['id' => $newId], 'Pengajuan izin/cuti berhasil dikirim.', [], 201);
    }

    public function cutiProcess()
    {
        $user = $this->requirePostPermission('sdm', 'manage');
        $in = $this->getJsonInput();
        $status = (string)($in['status'] ?? '');
        if (!in_array($status, ['disetujui', 'ditolak'], true)) $this->sendError(422, 'VALIDATION_ERROR', 'Status persetujuan tidak valid.');
        if (!$this->sdm->prosesIzinCuti((int)($in['id'] ?? 0), $status, (string)($in['catatan_approval'] ?? ''), (int)$user->id)) $this->sendError(404, 'NOT_FOUND', 'Pengajuan cuti tidak ditemukan.');
        $this->sendSuccess(['id' => (int)($in['id'] ?? 0), 'status' => $status], 'Status pengajuan cuti diperbarui.');
    }

    public function substitusi()
    {
        $user = $this->requireAuth();
        $this->requirePermission('sdm', 'view');
        $manage = $this->canManage($user); $own = $manage ? null : $this->ownPegawai($user);
        $items = array_values(array_filter($this->sdm->getSubstitusiList(200), static function ($row) use ($manage, $own) { return $manage || !$own || (int)$row->id_guru_pengganti === (int)$own->id_guru || (int)$row->id_guru_berhalangan === (int)$own->id_guru; }));
        $this->sendSuccess(['items' => $items, 'can_manage' => $manage], 'Daftar substitusi & piket berhasil dimuat.');
    }

    public function substitusiSave()
    {
        $user = $this->requirePostPermission('sdm', 'manage');
        $in = $this->getJsonInput();
        foreach (['id_kelas', 'id_mapel', 'id_guru_berhalangan', 'id_guru_pengganti'] as $field) {
            if ((int)($in[$field] ?? 0) <= 0) $this->sendError(422, 'VALIDATION_ERROR', 'Kelas, mapel, dan guru wajib dipilih.');
        }
        $references = ['id_kelas' => 'master_kelas', 'id_mapel' => 'master_mapel', 'id_guru_berhalangan' => 'master_guru', 'id_guru_pengganti' => 'master_guru'];
        foreach ($references as $field => $table) {
            $key = $field === 'id_kelas' ? 'id_kelas' : ($field === 'id_mapel' ? 'id_mapel' : 'id_guru');
            if (!$this->db->where($key, (int)$in[$field])->count_all_results($table)) $this->sendError(422, 'VALIDATION_ERROR', 'Data referensi substitusi tidak ditemukan.');
        }
        $tp = $this->dashboard->getTahunActive(); $smt = $this->dashboard->getSemesterActive();
        $in['id_tp'] = $tp ? (int)$tp->id_tp : null; $in['id_smt'] = $smt ? (int)$smt->id_smt : null; $in['created_by'] = (int)$user->id;
        $id = $this->sdm->saveSubstitusi($in);
        $this->sendSuccess(['id' => $id], 'Jadwal substitusi berhasil disimpan.', [], 201);
    }

    public function substitusiUpdate()
    {
        $this->requirePostPermission('sdm', 'manage');
        $in = $this->getJsonInput();
        if (!$this->sdm->updateSubstitusiStatus((int)($in['id'] ?? 0), (string)($in['status'] ?? 'terlaksana'))) $this->sendError(404, 'NOT_FOUND', 'Substitusi tidak ditemukan.');
        $this->sendSuccess(['id' => (int)($in['id'] ?? 0)], 'Status substitusi diperbarui.');
    }

    public function substitusiDelete()
    {
        $this->requirePostPermission('sdm', 'manage');
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        if (!$this->sdm->deleteSubstitusi($id)) $this->sendError(404, 'NOT_FOUND', 'Substitusi tidak ditemukan.');
        $this->sendSuccess(['id' => $id], 'Substitusi berhasil dihapus.');
    }

    public function pkg()
    {
        $user = $this->requireAuth();
        $this->requirePermission('sdm', 'view');
        $manage = $this->canManage($user); $own = $manage ? null : $this->ownPegawai($user);
        $items = array_values(array_filter($this->sdm->getPkgDiklatList(200), static function ($row) use ($manage, $own) { return $manage || ($own && (int)$row->id_pegawai === (int)$own->id); }));
        $this->sendSuccess(['items' => $items, 'can_manage' => $manage], 'Daftar PKG & diklat berhasil dimuat.');
    }

    public function pkgSave()
    {
        $this->requirePostPermission('sdm', 'manage');
        $in = $this->getJsonInput();
        if ((int)($in['id_pegawai'] ?? 0) <= 0 || trim((string)($in['judul'] ?? '')) === '') $this->sendError(422, 'VALIDATION_ERROR', 'Pegawai dan judul PKG/diklat wajib diisi.');
        if (!$this->db->where('id', (int)$in['id_pegawai'])->count_all_results('sdm_pegawai_profil')) $this->sendError(422, 'VALIDATION_ERROR', 'Pegawai tidak ditemukan.');
        $id = $this->sdm->savePkgDiklat($in);
        $this->sendSuccess(['id' => $id], 'PKG/diklat berhasil disimpan.', [], 201);
    }

    public function pkgDelete()
    {
        $this->requirePostPermission('sdm', 'manage');
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        if (!$this->sdm->deletePkgDiklat($id)) $this->sendError(404, 'NOT_FOUND', 'PKG/diklat tidak ditemukan.');
        $this->sendSuccess(['id' => $id], 'PKG/diklat berhasil dihapus.');
    }

    public function rekap()
    {
        $this->requirePermission('sdm', 'manage');
        $bulan = trim((string)$this->input->get('bulan', true)) ?: date('Y-m');
        $this->sendSuccess(['bulan' => $bulan, 'items' => $this->sdm->getRekapBulanan($bulan)], 'Rekap bulanan SDM berhasil dimuat.');
    }
}
