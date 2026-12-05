<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Rapor_exception.php';
require_once __DIR__ . '/Rapor_authorization.php';

/** Homeroom-teacher rapor records, attendance synchronization and K-2013 compatibility. */
class Rapor_wali_service
{
    protected $ci;
    protected $auth;
    protected $core;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->auth = $this->ci->rapor_auth;
        $this->core = $this->ci->rapor_service;
    }

    protected function periodIds(): array
    {
        $period = $this->auth->period();
        return ['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']];
    }

    protected function assertDb(bool $ok, string $message): void
    {
        if (!$ok) throw new Rapor_exception($message, 500, 'TRANSACTION_FAILED');
    }

    protected function transactional(callable $callback)
    {
        $this->ci->db->trans_begin();
        try {
            $result = $callback();
            if (!$this->ci->db->trans_status()) throw new Rapor_exception('Transaksi rapor wali gagal dibukukan.', 500, 'TRANSACTION_FAILED');
            $this->ci->db->trans_commit();
            return $result;
        } catch (Throwable $e) {
            $this->ci->db->trans_rollback();
            if ($e instanceof Rapor_exception) throw $e;
            log_message('error', 'Rapor wali transaction: ' . $e->getMessage());
            throw new Rapor_exception('Transaksi rapor wali gagal dibukukan.', 500, 'TRANSACTION_FAILED');
        }
    }

    protected function students(int $classId, array $period): array
    {
        return $this->ci->db->select('s.id_siswa,s.nama,s.nis,s.nisn')->from('kelas_siswa ks')->join('master_siswa s', 's.id_siswa=ks.id_siswa', 'inner')
            ->where(['ks.id_kelas' => $classId, 'ks.id_tp' => $period['id_tp'], 'ks.id_smt' => $period['id_smt']])->order_by('s.nama')->get()->result();
    }

    protected function classExtras(int $classId, array $period): array
    {
        $row = $this->ci->db->get_where('kelas_ekstra', ['id_kelas' => $classId, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->row();
        $raw = $row ? (string)$row->ekstra : ''; $data = @unserialize($raw);
        if (!is_array($data)) $data = json_decode($raw, true);
        $out = [];
        foreach (is_array($data) ? $data : [] as $item) {
            $id = is_array($item) ? (int)($item['id_ekstra'] ?? $item['id'] ?? 0) : (int)$item;
            if ($id <= 0) continue;
            $master = $this->ci->db->get_where('master_ekstra', ['id_ekstra' => $id])->row();
            $out[$id] = ['id_ekstra' => $id, 'nama_ekstra' => $master ? $master->nama_ekstra : (is_array($item) ? (string)($item['nama_ekstra'] ?? '') : '')];
        }
        return $out;
    }

    public function waliGrid($user, int $classId): array
    {
        $this->auth->assertWaliClass($user, $classId); $period = $this->periodIds();
        $students = $this->students($classId, $period); $maps = ['catatan' => [], 'kehadiran' => [], 'prestasi' => [], 'sikap' => [], 'naik' => [], 'ekstra' => []];
        foreach ($this->ci->db->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_kelas' => $classId])->get('rapor_catatan_wali')->result() as $row) $maps['catatan'][(int)$row->id_siswa] = $row;
        foreach ($this->ci->db->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_kelas' => $classId])->get('rapor_kehadiran')->result() as $row) $maps['kehadiran'][(int)$row->id_siswa] = $row;
        foreach ($this->ci->db->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_kelas' => $classId])->get('rapor_prestasi')->result() as $row) $maps['prestasi'][(int)$row->id_siswa] = $row;
        foreach ($this->ci->db->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_kelas' => $classId])->get('rapor_nilai_sikap')->result() as $row) {
            $decoded = @unserialize((string)$row->nilai);
            $row->predikat = is_array($decoded) ? (string)($decoded['predikat'] ?? '') : '';
            $maps['sikap'][(int)$row->id_siswa][(int)$row->jenis] = $row;
        }
        foreach ($this->ci->db->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->get('rapor_naik')->result() as $row) if (in_array((int)$row->id_siswa, array_map(static function ($s) { return (int)$s->id_siswa; }, $students), true)) $maps['naik'][(int)$row->id_siswa] = $row;
        foreach ($this->ci->db->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_kelas' => $classId])->get('rapor_nilai_ekstra')->result() as $row) $maps['ekstra'][(int)$row->id_siswa][(int)$row->id_ekstra] = $row;
        return ['kelas' => $this->ci->db->get_where('master_kelas', ['id_kelas' => $classId])->row(), 'siswa' => $students, 'catatan' => $maps['catatan'], 'kehadiran' => $maps['kehadiran'], 'prestasi' => $maps['prestasi'], 'sikap' => $maps['sikap'], 'naik' => $maps['naik'], 'ekstra' => $maps['ekstra'], 'daftar_ekstra' => $this->classExtras($classId, $period), 'settings' => $this->core->settings()];
    }

    protected function countValue($value, string $label): int
    {
        if ($value === '' || $value === null) return 0;
        if (!is_numeric($value) || (int)$value < 0 || (int)$value > 366) throw new Rapor_exception($label . ' harus 0-366.');
        return (int)$value;
    }

    public function saveWaliBulk($user, array $input): array
    {
        $classId = (int)($input['id_kelas'] ?? 0); $this->auth->assertWaliClass($user, $classId);
        $period = $this->periodIds(); $students = $this->students($classId, $period); $ids = array_map(static function ($row) { return (int)$row->id_siswa; }, $students);
        $extras = $this->classExtras($classId, $period); $items = (array)($input['items'] ?? []);
        foreach ($items as $item) if (!in_array((int)($item['id_siswa'] ?? 0), $ids, true)) throw new Rapor_exception('Siswa bukan anggota kelas perwalian ini.', 403, 'FORBIDDEN');
        $saved = $this->transactional(function () use ($user, $items, $classId, $period, $extras) {
            $this->core->assertUnlockedLocked();
            $count = 0;
            foreach ($items as $item) {
                $sid = (int)$item['id_siswa']; $sakit = $this->countValue($item['sakit'] ?? 0, 'Sakit'); $izin = $this->countValue($item['izin'] ?? 0, 'Izin'); $alpa = $this->countValue($item['alpa'] ?? 0, 'Alpa');
                $note = trim(strip_tags((string)($item['catatan'] ?? '')));
                $att = serialize(['s' => $sakit, 'i' => $izin, 'a' => $alpa]);
                $where = ['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_siswa' => $sid];
                $this->assertDb($this->core->upsert('rapor_catatan_wali', $where, ['id_kelas' => $classId, 'nilai' => $att, 'deskripsi' => $note]), 'Catatan wali gagal disimpan.');
                $payload = ['id_kelas' => $classId, 'sakit' => $sakit, 'izin' => $izin, 'alpa' => $alpa, 'catatan' => $note, 'sumber' => 'manual', 'updated_by' => (int)$user->id];
                $this->assertDb($this->core->upsert('rapor_kehadiran', $where, $payload), 'Kehadiran rapor gagal disimpan.');
                $prestasi = (array)($item['prestasi'] ?? []);
                // Permendikbudristek No. 21/2022: class ranking is prohibited; store 0 for legacy column compatibility.
                $prestasiPayload = array_merge($where, ['id_kelas' => $classId, 'ranking' => 0, 'deskripsi' => mb_substr(trim(strip_tags((string)($prestasi['deskripsi'] ?? ''))), 0, 100)]);
                for ($i = 1; $i <= 3; $i++) { $prestasiPayload['p' . $i] = mb_substr(trim(strip_tags((string)($prestasi['p' . $i] ?? ''))), 0, 100); $prestasiPayload['p' . $i . '_desk'] = mb_substr(trim(strip_tags((string)($prestasi['p' . $i . '_desk'] ?? ''))), 0, 100); }
                $this->assertDb($this->core->upsert('rapor_prestasi', $where, $prestasiPayload), 'Prestasi gagal disimpan.');
                foreach ((array)($item['sikap'] ?? []) as $sikap) {
                    $jenis = (int)($sikap['jenis'] ?? 0); $predikat = strtoupper(trim((string)($sikap['predikat'] ?? '')));
                    if (!in_array($jenis, [1, 2], true) || !in_array($predikat, ['A', 'B', 'C', 'D'], true)) throw new Rapor_exception('Predikat sikap harus A-D untuk jenis 1/2.');
                    $payload = ['id_kelas' => $classId, 'nilai' => serialize(['predikat' => $predikat]), 'deskripsi' => trim(strip_tags((string)($sikap['deskripsi'] ?? '')))];
                    $this->assertDb($this->core->upsert('rapor_nilai_sikap', array_merge($where, ['jenis' => $jenis]), $payload), 'Sikap gagal disimpan.');
                }
                // BL-001 fix (2026-12-04 Phase 3): Use SELECT FOR UPDATE to prevent race condition
                $naik = !empty($item['naik']) ? 1 : 0;
                
                // Lock row to prevent concurrent modification
                $existing = $this->ci->db->query(
                    'SELECT id_naik FROM rapor_naik WHERE id_tp=? AND id_smt=? AND id_siswa=? LIMIT 1 FOR UPDATE',
                    [$period['id_tp'], $period['id_smt'], $sid]
                )->row();
                
                if ($existing) {
                    // Update with lock held
                    $this->ci->db->where('id_naik', $existing->id_naik)
                                 ->update('rapor_naik', [
                                     'naik' => $naik,
                                     'updated_at' => date('Y-m-d H:i:s')
                                 ]);
                } else {
                    // Insert new record
                    $this->ci->db->insert('rapor_naik', array_merge($where, [
                        'naik' => $naik,
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s')
                    ]));
                }
                
                $this->assertDb($this->ci->db->affected_rows() >= 0, 'Keputusan kenaikan kelas gagal disimpan.');
                foreach ((array)($item['ekstra'] ?? []) as $ekstra) {
                    $ekstraId = (int)($ekstra['id_ekstra'] ?? 0); if (!isset($extras[$ekstraId])) throw new Rapor_exception('Ekstrakurikuler tidak tersedia untuk kelas ini.');
                    $nilai = $this->countValue($ekstra['nilai'] ?? 0, 'Nilai ekstra'); if ($nilai > 100) throw new Rapor_exception('Nilai ekstra harus 0-100.');
                    $payload = ['id_kelas' => $classId, 'nilai' => $nilai, 'predikat' => $this->predikat($nilai, 75), 'deskripsi' => trim(strip_tags((string)($ekstra['deskripsi'] ?? '')))];
                    $this->assertDb($this->core->upsert('rapor_nilai_ekstra', array_merge($where, ['id_ekstra' => $ekstraId]), $payload), 'Nilai ekstra gagal disimpan.');
                }
                $count++;
            }
            return $count;
        });
        return ['saved' => $saved];
    }

    public function syncAttendance($user, int $classId): array
    {
        $this->auth->assertWaliClass($user, $classId); $period = $this->periodIds(); $students = $this->students($classId, $period);
        $ids = array_map(static function ($row) { return (int)$row->id_siswa; }, $students); if (!$ids) return ['saved' => 0];
        $sets = []; foreach ($ids as $id) $sets[$id] = ['sakit' => [], 'izin' => [], 'alpa' => []];
        foreach ($this->ci->db->select('id_siswa,tanggal,jenis,status')->from('presensi_gerbang')->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_kelas' => $classId])->where_in('id_siswa', $ids)->get()->result() as $row) {
            if (!isset($sets[(int)$row->id_siswa])) continue;
            if ($row->status === 'izin_sakit') $sets[(int)$row->id_siswa]['sakit'][] = $row->tanggal;
            elseif (in_array($row->status, ['izin_keluarga', 'dispensasi'], true)) $sets[(int)$row->id_siswa]['izin'][] = $row->tanggal;
            elseif ($row->status === 'alfa_cutoff' || $row->jenis === 'alfa_cutoff') $sets[(int)$row->id_siswa]['alpa'][] = $row->tanggal;
        }
        $rows = $this->ci->db->select('s.id_siswa,s.tanggal,s.status')->from('presensi_kbm_siswa s')->join('presensi_kbm_jurnal j', 'j.id=s.id_jurnal', 'inner')
            ->where(['j.id_tp' => $period['id_tp'], 'j.id_smt' => $period['id_smt'], 's.id_kelas' => $classId])->where_in('s.id_siswa', $ids)->get()->result();
        foreach ($rows as $row) {
            if (!isset($sets[(int)$row->id_siswa])) continue;
            if ($row->status === 'sakit') $sets[(int)$row->id_siswa]['sakit'][] = $row->tanggal;
            elseif (in_array($row->status, ['izin', 'dispen'], true)) $sets[(int)$row->id_siswa]['izin'][] = $row->tanggal;
            elseif (in_array($row->status, ['alfa', 'bolos'], true)) $sets[(int)$row->id_siswa]['alpa'][] = $row->tanggal;
        }
        $saved = $this->transactional(function () use ($user, $sets, $classId, $period) {
            $count = 0;
            foreach ($sets as $sid => $dates) {
                $sakit = count(array_unique($dates['sakit'])); $izin = count(array_unique($dates['izin'])); $alpa = count(array_unique($dates['alpa']));
                $where = ['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_siswa' => $sid];
                $payload = ['id_kelas' => $classId, 'sakit' => $sakit, 'izin' => $izin, 'alpa' => $alpa, 'sumber' => 'sinkron', 'updated_by' => (int)$user->id];
                $this->assertDb($this->core->upsert('rapor_kehadiran', $where, $payload), 'Sinkronisasi kehadiran gagal.');
                $note = $this->ci->db->get_where('rapor_catatan_wali', $where)->row(); $noteText = $note ? (string)$note->deskripsi : '';
                $this->assertDb($this->core->upsert('rapor_catatan_wali', $where, ['id_kelas' => $classId, 'nilai' => serialize(['s' => $sakit, 'i' => $izin, 'a' => $alpa]), 'deskripsi' => $noteText]), 'Catatan kehadiran gagal disimpan.');
                $count++;
            }
            return $count;
        });
        return ['saved' => $saved];
    }

    /**
     * KKTP Interval Scale (Permendikbudristek No. 21/2022 — no rigid single KKM).
     */
    protected function predikat(float $nilai, int $_unused = 0): string
    {
        if ($nilai <= 40) return 'Belum Mencapai';
        if ($nilai <= 60) return 'Perlu Bimbingan';
        if ($nilai <= 80) return 'Cakap';
        return 'Mahir';
    }

    protected function assertK13Access($user, int $classId, int $mapelId, bool $write = false): void
    {
        if ($this->auth->globalManager($user)) return;
        if (!$write && in_array($classId, $this->auth->waliClassIds($user), true)) return;
        $this->auth->assertMapelClass($user, $mapelId, $classId);
    }

    public function k13Grid($user, int $classId, int $mapelId): array
    {
        $this->assertK13Access($user, $classId, $mapelId); $period = $this->periodIds(); $students = $this->students($classId, $period);
        $kkmRow = $this->ci->db->get_where('rapor_kkm', ['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_kelas' => $classId, 'id_mapel' => $mapelId])->row();
        $harian = []; $pts = []; $akhir = [];
        foreach ($this->ci->db->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_kelas' => $classId, 'id_mapel' => $mapelId])->get('rapor_nilai_harian')->result() as $row) $harian[(int)$row->id_siswa] = $row;
        foreach ($this->ci->db->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_kelas' => $classId, 'id_mapel' => $mapelId])->get('rapor_nilai_pts')->result() as $row) $pts[(int)$row->id_siswa] = $row;
        foreach ($this->ci->db->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_kelas' => $classId, 'id_mapel' => $mapelId])->get('rapor_nilai_akhir')->result() as $row) $akhir[(int)$row->id_siswa] = $row;
        return ['kelas' => $this->ci->db->get_where('master_kelas', ['id_kelas' => $classId])->row(), 'siswa' => $students, 'kkm' => $kkmRow, 'harian' => $harian, 'pts' => $pts, 'akhir' => $akhir, 'kikd' => $this->kikdList($classId, $mapelId, $this->auth->globalManager($user)), 'settings' => $this->core->settings(), 'nilai_dikunci' => (int)$this->core->settings()['nilai_dikunci']];
    }

    public function saveK13Nilai($user, array $input): array
    {
        $classId = (int)($input['id_kelas'] ?? 0); $mapelId = (int)($input['id_mapel'] ?? 0);
        if ($classId <= 0 || $mapelId <= 0) throw new Rapor_exception('Kelas dan mapel wajib diisi.');
        $this->assertK13Access($user, $classId, $mapelId, true);
        $period = $this->periodIds(); $students = $this->students($classId, $period); $ids = array_map(static function ($row) { return (int)$row->id_siswa; }, $students);
        $kkmRow = $this->ci->db->get_where('rapor_kkm', ['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_kelas' => $classId, 'id_mapel' => $mapelId])->row(); $kkm = (int)($kkmRow->kkm ?? $this->core->settings()['kkm']);
        $items = (array)($input['items'] ?? []); foreach ($items as $item) if (!in_array((int)($item['id_siswa'] ?? 0), $ids, true)) throw new Rapor_exception('Siswa bukan anggota kelas ini.', 403, 'FORBIDDEN');
        $saved = $this->transactional(function () use ($user, $items, $classId, $mapelId, $period, $kkm) {
            $this->core->assertUnlockedLocked();
            $count = 0;
            foreach ($items as $item) {
                $sid = (int)$item['id_siswa']; $where = array_merge($period, ['id_kelas' => $classId, 'id_mapel' => $mapelId, 'id_siswa' => $sid]); $payload = $where; $p = []; $k = [];
                for ($i = 1; $i <= 8; $i++) {
                    $pv = $this->core->score($item['p' . $i] ?? null, 'Nilai P' . $i); $kv = $this->core->score($item['k' . $i] ?? null, 'Nilai K' . $i);
                    $payload['p' . $i] = $pv; $payload['k' . $i] = $kv; if ($pv !== null) $p[] = $pv; if ($kv !== null) $k[] = $kv;
                }
                $payload['p_rata_rata'] = $p ? round(array_sum($p) / count($p), 2) : null; $payload['k_rata_rata'] = $k ? round(array_sum($k) / count($k), 2) : null;
                $payload['p_predikat'] = $payload['p_rata_rata'] !== null ? $this->predikat($payload['p_rata_rata'], $kkm) : null; $payload['k_predikat'] = $payload['k_rata_rata'] !== null ? $this->predikat($payload['k_rata_rata'], $kkm) : null;
                $payload['p_deskripsi'] = trim(strip_tags((string)($item['p_deskripsi'] ?? ''))); $payload['k_deskripsi'] = trim(strip_tags((string)($item['k_deskripsi'] ?? ''))); $payload['jml'] = count($p) + count($k);
                $this->assertDb($this->core->upsert('rapor_nilai_harian', $where, $payload), 'Nilai harian K-2013 gagal disimpan.');
                $pts = $this->core->score($item['nilai_pts'] ?? null, 'Nilai PTS'); $pas = $this->core->score($item['nilai_pas'] ?? null, 'Nilai PAS'); $akhir = $this->core->score($item['nilai_akhir'] ?? null, 'Nilai akhir');
                $ptsPayload = ['nilai' => $pts, 'predikat' => $pts !== null ? $this->predikat($pts, $kkm) : null];
                $this->assertDb($this->core->upsert('rapor_nilai_pts', $where, $ptsPayload), 'Nilai PTS gagal disimpan.');
                $akhirPayload = ['nilai' => $pas, 'akhir' => $akhir, 'predikat' => ($akhir ?? $pas) !== null ? $this->predikat((float)($akhir ?? $pas), $kkm) : null];
                $this->assertDb($this->core->upsert('rapor_nilai_akhir', $where, $akhirPayload), 'Nilai akhir K-2013 gagal disimpan.');
                $count++;
            }
            return $count;
        });
        return ['saved' => $saved];
    }

    public function kikdList(int $classId, int $mapelId, bool $includeLegacy = false): array
    {
        $period = $this->periodIds();
        $this->ci->db->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']]);
        if ($includeLegacy) {
            $legacyKey = (int)($mapelId . $classId);
            $this->ci->db->group_start()->where(['id_kelas' => $classId, 'id_mapel' => $mapelId])
                ->or_group_start()->where('id_mapel', null)->where('id_kelas', null)->where('id_mapel_kelas', $legacyKey)->group_end()->group_end();
        } else $this->ci->db->where(['id_kelas' => $classId, 'id_mapel' => $mapelId]);
        return $this->ci->db->order_by('aspek')->get('rapor_kikd')->result();
    }

    public function saveKikd($user, array $input): array
    {
        $classId = (int)($input['id_kelas'] ?? 0); $mapelId = (int)($input['id_mapel'] ?? 0);
        if ($classId <= 0 || $mapelId <= 0) throw new Rapor_exception('Kelas dan mapel wajib diisi.');
        $this->auth->assertMapelClass($user, $mapelId, $classId);
        $period = $this->periodIds(); $id = (int)($input['id'] ?? 0); $aspek = (int)($input['aspek'] ?? 0); $materi = trim(strip_tags((string)($input['materi_kikd'] ?? '')));
        if (!in_array($aspek, [1, 2, 3, 4], true) || $materi === '') throw new Rapor_exception('Aspek 1-4 dan materi KD wajib diisi.');
        $payload = ['id_mapel_kelas' => (int)($mapelId . $classId), 'id_mapel' => $mapelId, 'id_kelas' => $classId, 'aspek' => $aspek, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'materi_kikd' => $materi];
        if ($id > 0) {
            $old = $this->ci->db->get_where('rapor_kikd', ['id_kikd' => $id, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->row();
            if (!$old) throw new Rapor_exception('KD tidak ditemukan.', 404, 'NOT_FOUND');
            $this->auth->assertMapelClass($user, (int)$old->id_mapel, (int)$old->id_kelas);
            if ((int)$old->id_mapel !== $mapelId || (int)$old->id_kelas !== $classId) throw new Rapor_exception('KD tidak dapat dipindahkan ke mapel/kelas lain.', 409, 'INVALID_ITEM');
            $this->assertDb((bool)$this->ci->db->where(['id_kikd' => $id, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->update('rapor_kikd', $payload), 'KD gagal diperbarui.');
        } else $this->assertDb((bool)$this->ci->db->insert('rapor_kikd', $payload), 'KD gagal disimpan.');
        return ['id' => $id ?: (int)$this->ci->db->insert_id()];
    }

    public function deleteKikd($user, int $id): void
    {
        $period = $this->periodIds();
        $row = $this->ci->db->get_where('rapor_kikd', ['id_kikd' => $id, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->row(); if (!$row) throw new Rapor_exception('KD tidak ditemukan.', 404, 'NOT_FOUND');
        $this->auth->assertMapelClass($user, (int)$row->id_mapel, (int)$row->id_kelas); $this->assertDb((bool)$this->ci->db->where(['id_kikd' => $id, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->delete('rapor_kikd'), 'KD gagal dihapus.');
    }
}
