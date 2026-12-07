<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Rapor_exception.php';
require_once __DIR__ . '/../libraries/Rapor_authorization.php';
require_once __DIR__ . '/../libraries/Rapor_service.php';
require_once __DIR__ . '/../libraries/Rapor_wali_service.php';

/** Modular rapor management API: KM, P5, wali class, K-2013, settings and locks. */
class Api_v1_rapor extends CI_Controller
{
    use Api_v1_controller_trait;
    protected $jsonBody = null;
    protected $authUser = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->library('Api_v1_policy', null, 'api_policy');
        $this->load->library('Rapor_authorization', null, 'rapor_auth');
        $this->load->library('Rapor_service', null, 'rapor_service');
        $this->load->library('Rapor_wali_service', null, 'rapor_wali');
        if (function_exists('saas_require_feature') && saas_has_feature('rapor')) saas_require_feature('rapor', 'Rapor');
        $this->requireFeature('rapor', 'Rapor');
    }

    protected function requireView(): void { $this->requirePermission('rapor', 'view'); }
    protected function requireTeach(): void { $this->requirePermission('rapor', 'teach'); }
    protected function requireWali(): void { $this->requirePermission('rapor', 'wali'); }
    protected function requireManage(): void { $this->requirePermission('rapor', 'manage'); }
    protected function requirePost(): void
    {
        if ($this->input->method() !== 'post') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
    }
    protected function respond(callable $callback, string $message = 'OK', int $code = 200, array $meta = []): void
    {
        try { $this->sendSuccess($callback(), $message, $meta, $code); }
        catch (Rapor_exception $e) { $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage()); }
        catch (Throwable $e) { log_message('error', 'Api_v1_rapor: ' . $e->getMessage()); $this->sendError(500, 'INTERNAL_ERROR', 'Permintaan rapor gagal diproses.'); }
    }
    protected function positiveId($value, string $label): int
    {
        $id = (int)$value; if ($id <= 0) throw new Rapor_exception('ID ' . strtolower($label) . ' tidak valid.'); return $id;
    }

    public function overview()
    {
        $user = $this->requireAuth(); $this->requireView(); $pag = $this->paginationParams();
        try {
            $data = $this->rapor_service->overview($user, $pag['page'], $pag['per_page'], $pag['search']);
            $this->sendSuccess($data, 'Data Rapor Merdeka & 8DPL berhasil dimuat.', $this->paginationMeta($pag, (int)$data['total']));
        } catch (Rapor_exception $e) { $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage()); }
        catch (Throwable $e) { log_message('error', 'Api_v1_rapor overview: ' . $e->getMessage()); $this->sendError(500, 'INTERNAL_ERROR', 'Permintaan rapor gagal diproses.'); }
    }

    public function options()
    {
        $user = $this->requireAuth(); $this->requireView();
        $this->respond(function () use ($user) { return $this->rapor_service->options($user); });
    }

    public function settings()
    {
        $user = $this->requireAuth(); $this->requireView();
        $this->respond(function () use ($user) { $this->rapor_auth->globalManager($user); return $this->rapor_service->settings(); });
    }

    public function saveSettings()
    {
        $user = $this->requireAuth(); $this->requireManage(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->rapor_service->saveSettings($user, $this->getJsonInput()); }, 'Pengaturan rapor disimpan.');
    }

    public function lock()
    {
        $user = $this->requireAuth(); $this->requireManage(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->rapor_service->setLock($user, !empty($this->getJsonInput()['dikunci'])); }, 'Status kunci input nilai diperbarui.');
    }

    public function unlockRequests()
    {
        $user = $this->requireAuth(); $this->requireView();
        $this->respond(function () use ($user) { return $this->rapor_service->unlockRequests($user); }, 'Daftar permohonan buka kunci dimuat.');
    }

    public function createUnlockRequest()
    {
        $user = $this->requireAuth(); $this->requireView(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->rapor_service->createUnlockRequest($user, $this->getJsonInput()); }, 'Permohonan buka kunci nilai dikirim ke Admin/Kepala Sekolah.', 201);
    }

    public function reviewUnlockRequest()
    {
        $user = $this->requireAuth(); $this->requireManage(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->rapor_service->reviewUnlockRequest($user, $this->getJsonInput()); }, 'Permohonan buka kunci diproses.');
    }

    public function kktp()
    {
        $user = $this->requireAuth(); $this->requireView(); $mapelId = (int)$this->input->get('id_mapel'); $tingkat = trim((string)$this->input->get('tingkat', true));
        $this->respond(function () use ($user, $mapelId, $tingkat) { return $this->rapor_service->tpList($user, $mapelId, $tingkat); });
    }

    public function atpOptions()
    {
        $user = $this->requireAuth(); $this->requireView();
        $schoolId = (int)$this->session->userdata('school_id');
        $idMapel = (int)$this->input->get('id_mapel');
        $levelId = trim((string)$this->input->get('level_id', true));
        
        if ($schoolId <= 0) {
            $this->sendError(403, 'FORBIDDEN', 'School ID tidak valid.');
            return;
        }
        
        $this->load->model('Rapormerdeka_model', 'rapormerdeka');
        $options = $this->rapormerdeka->getAtpOptions($schoolId, $idMapel, $levelId);
        $this->sendSuccess(['atp_options' => $options], 'Daftar ATP berhasil dimuat.');
    }

    public function saveTp()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->rapor_service->saveTp($user, $this->getJsonInput()); }, 'TP/KKTP disimpan.', 201);
    }

    public function saveMatrikulasi()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->rapor_service->saveMatrikulasi($user, $this->getJsonInput()); }, 'Nilai matrikulasi siswa pindahan disimpan.', 201);
    }

    public function deleteTp()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $this->requirePost();
        $this->respond(function () use ($user) { $this->rapor_service->deleteTp($user, $this->positiveId($this->getJsonInput()['id'] ?? 0, 'TP')); return ['deleted' => true]; }, 'TP dihapus.');
    }

    public function nilaiGrid()
    {
        $user = $this->requireAuth(); $this->requireView(); $classId = $this->positiveId($this->input->get('id_kelas'), 'kelas'); $mapelId = $this->positiveId($this->input->get('id_mapel'), 'mapel');
        $this->respond(function () use ($user, $classId, $mapelId) { return $this->rapor_service->nilaiGrid($user, $classId, $mapelId); });
    }

    public function saveNilai()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->rapor_service->saveNilaiBulk($user, $this->getJsonInput()); }, 'Nilai KM dan deskripsi capaian disimpan.');
    }

    public function projek()
    {
        $user = $this->requireAuth(); $this->requireView();
        $this->respond(function () use ($user) { return $this->rapor_service->projects($user); });
    }

    public function saveProject()
    {
        $user = $this->requireAuth(); $this->requireManage(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->rapor_service->saveProject($user, $this->getJsonInput()); }, 'Projek P5 disimpan.', 201);
    }

    public function deleteProject()
    {
        $user = $this->requireAuth(); $this->requireManage(); $this->requirePost();
        $this->respond(function () use ($user) { $this->rapor_service->deleteProject($user, $this->positiveId($this->getJsonInput()['id'] ?? 0, 'projek')); return ['deleted' => true]; }, 'Projek P5 dihapus.');
    }

    public function p5Grid()
    {
        $user = $this->requireAuth(); $this->requireView(); $projectId = $this->positiveId($this->input->get('id_projek'), 'projek'); $classId = $this->positiveId($this->input->get('id_kelas'), 'kelas');
        $this->respond(function () use ($user, $projectId, $classId) { return $this->rapor_service->p5Grid($user, $projectId, $classId); });
    }

    public function saveP5Nilai()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->rapor_service->saveP5Nilai($user, $this->getJsonInput()); }, 'Capaian projek P5 disimpan.');
    }

    public function waliGrid()
    {
        $user = $this->requireAuth(); $this->requireWali(); $classId = $this->positiveId($this->input->get('id_kelas'), 'kelas');
        $this->respond(function () use ($user, $classId) { return $this->rapor_wali->waliGrid($user, $classId); });
    }

    public function saveWali()
    {
        $user = $this->requireAuth(); $this->requireWali(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->rapor_wali->saveWaliBulk($user, $this->getJsonInput()); }, 'Catatan wali, kehadiran, prestasi, sikap, dan kenaikan kelas disimpan.');
    }

    public function syncAttendance()
    {
        $user = $this->requireAuth(); $this->requireWali(); $this->requirePost(); $classId = $this->positiveId($this->getJsonInput()['id_kelas'] ?? 0, 'kelas');
        $this->respond(function () use ($user, $classId) { return $this->rapor_wali->syncAttendance($user, $classId); }, 'Kehadiran rapor disinkronkan.');
    }

    public function k13Grid()
    {
        $user = $this->requireAuth(); $this->requireView(); $classId = $this->positiveId($this->input->get('id_kelas'), 'kelas'); $mapelId = $this->positiveId($this->input->get('id_mapel'), 'mapel');
        $this->respond(function () use ($user, $classId, $mapelId) { return $this->rapor_wali->k13Grid($user, $classId, $mapelId); });
    }

    public function saveK13Nilai()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->rapor_wali->saveK13Nilai($user, $this->getJsonInput()); }, 'Nilai K-2013 disimpan.');
    }

    public function saveKikd()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->rapor_wali->saveKikd($user, $this->getJsonInput()); }, 'KD disimpan.', 201);
    }

    public function deleteKikd()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $this->requirePost();
        $this->respond(function () use ($user) { $this->rapor_wali->deleteKikd($user, $this->positiveId($this->getJsonInput()['id'] ?? 0, 'KD')); return ['deleted' => true]; }, 'KD dihapus.');
    }

    // === Remedial Management ===

    public function remedialList()
    {
        $user = $this->requireAuth(); $this->requireView();
        $kelasId = (int)$this->input->get('id_kelas');
        $mapelId = (int)$this->input->get('id_mapel');
        $status = $this->input->get('status') ?: 'menunggu';
        
        $this->respond(function () use ($user, $kelasId, $mapelId, $status) {
            return $this->rapor_service->remedialList($user, $kelasId, $mapelId, $status);
        });
    }

    public function saveRemedial()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $this->requirePost();
        
        $this->respond(function () use ($user) {
            return $this->rapor_service->saveRemedial($user, $this->getJsonInput());
        }, 'Nilai remedial disimpan.');
    }

    // === Phase 2 HIGH: Legger Nilai Management ===

    /**
     * Get Legger grid for class and mapel
     * GET /api/v1/rapor/legger?id_kelas=X&id_mapel=Y
     */
    public function legger()
    {
        $user = $this->requireAuth(); $this->requireView();
        $kelasId = $this->positiveId($this->input->get('id_kelas'), 'kelas');
        $mapelId = $this->positiveId($this->input->get('id_mapel'), 'mapel');
        
        $this->load->library('Rapor_legger_service');
        $p = $this->rapor_auth->period();
        
        $this->respond(function () use ($kelasId, $mapelId, $p) {
            $grid = $this->rapor_legger_service->getLeggerGrid(
                (int)$p['id_tp'],
                (int)$p['id_smt'],
                $kelasId,
                $mapelId
            );
            return ['grid' => $grid, 'count' => count($grid)];
        });
    }

    /**
     * Generate/regenerate Legger for class and mapel
     * POST /api/v1/rapor/legger/regenerate
     */
    public function leggerRegenerate()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $this->requirePost();
        
        $input = $this->getJsonInput();
        $kelasId = $this->positiveId($input['id_kelas'] ?? 0, 'kelas');
        $mapelId = $this->positiveId($input['id_mapel'] ?? 0, 'mapel');
        
        $this->load->library('Rapor_legger_service');
        $p = $this->rapor_auth->period();
        
        $this->respond(function () use ($kelasId, $mapelId, $p) {
            $result = $this->rapor_legger_service->generateLegger(
                (int)$p['id_tp'],
                (int)$p['id_smt'],
                $kelasId,
                $mapelId
            );
            return $result;
        }, 'Legger nilai berhasil di-generate.', 200);
    }

    /**
     * Get Legger by student (all mapel)
     * GET /api/v1/rapor/legger/siswa?id_siswa=X
     */
    public function leggerSiswa()
    {
        $user = $this->requireAuth(); $this->requireView();
        $siswaId = $this->positiveId($this->input->get('id_siswa'), 'siswa');
        
        $this->load->library('Rapor_legger_service');
        $p = $this->rapor_auth->period();
        
        $this->respond(function () use ($siswaId, $p) {
            $records = $this->rapor_legger_service->getLeggerBySiswa(
                (int)$p['id_tp'],
                (int)$p['id_smt'],
                $siswaId
            );
            return ['records' => $records, 'count' => count($records)];
        });
    }

    // === Phase 2 HIGH: Ekstrakurikuler Management ===

    /**
     * Get list of active ekstrakurikuler
     * GET /api/v1/rapor/ekstra/list
     */
    public function ekstraList()
    {
        $user = $this->requireAuth(); $this->requireView();
        $this->load->library('Rapor_ekstra_service');
        $p = $this->rapor_auth->period();
        
        $this->respond(function () use ($p) {
            $list = $this->rapor_ekstra_service->getEkstraList(
                (int)$p['id_tp'],
                (int)$p['id_smt']
            );
            return ['list' => $list, 'count' => count($list)];
        });
    }

    /**
     * Get student's ekstrakurikuler enrollments with scores
     * GET /api/v1/rapor/ekstra/siswa?id_siswa=X
     */
    public function ekstraSiswa()
    {
        $user = $this->requireAuth(); $this->requireView();
        $siswaId = $this->positiveId($this->input->get('id_siswa'), 'siswa');
        
        $this->load->library('Rapor_ekstra_service');
        $p = $this->rapor_auth->period();
        
        $this->respond(function () use ($siswaId, $p) {
            $list = $this->rapor_ekstra_service->getSiswaEkstraList(
                (int)$p['id_tp'],
                (int)$p['id_smt'],
                $siswaId
            );
            return ['list' => $list, 'count' => count($list)];
        });
    }

    /**
     * Get ekstrakurikuler nilai grid for pembina
     * GET /api/v1/rapor/ekstra/grid?id_ekstra=X
     */
    public function ekstraGrid()
    {
        $user = $this->requireAuth(); $this->requireView();
        $ekstraId = $this->positiveId($this->input->get('id_ekstra'), 'ekstra');
        
        $this->load->library('Rapor_ekstra_service');
        $p = $this->rapor_auth->period();
        
        $this->respond(function () use ($ekstraId, $p) {
            $grid = $this->rapor_ekstra_service->getEkstraNilaiGrid(
                (int)$p['id_tp'],
                (int)$p['id_smt'],
                $ekstraId
            );
            return ['grid' => $grid, 'count' => count($grid)];
        });
    }

    /**
     * Get ekstrakurikuler nilai by class (wali kelas view)
     * GET /api/v1/rapor/ekstra/kelas?id_kelas=X
     */
    public function ekstraKelas()
    {
        $user = $this->requireAuth(); $this->requireWali();
        $kelasId = $this->positiveId($this->input->get('id_kelas'), 'kelas');
        
        $this->load->library('Rapor_ekstra_service');
        $p = $this->rapor_auth->period();
        
        $this->respond(function () use ($kelasId, $p) {
            $data = $this->rapor_ekstra_service->getEkstraNilaiByKelas(
                (int)$p['id_tp'],
                (int)$p['id_smt'],
                $kelasId
            );
            return ['data' => $data, 'count' => count($data)];
        });
    }

    /**
     * Save ekstrakurikuler nilai
     * POST /api/v1/rapor/ekstra/save
     */
    public function ekstraSave()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $this->requirePost();
        
        $input = $this->getJsonInput();
        $siswaId = $this->positiveId($input['id_siswa'] ?? 0, 'siswa');
        $ekstraId = $this->positiveId($input['id_ekstra'] ?? 0, 'ekstra');
        $predikat = trim((string)($input['predikat'] ?? ''));
        $deskripsi = trim((string)($input['deskripsi'] ?? ''));
        
        if (!in_array($predikat, ['Sangat Baik', 'Baik', 'Cukup'], true)) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Predikat tidak valid');
        }
        
        $this->load->library('Rapor_ekstra_service');
        $p = $this->rapor_auth->period();
        
        $this->respond(function () use ($siswaId, $ekstraId, $predikat, $deskripsi, $p, $user) {
            $this->rapor_ekstra_service->saveEkstraNilai(
                (int)$p['id_tp'],
                (int)$p['id_smt'],
                $siswaId,
                $ekstraId,
                $predikat,
                $deskripsi ?: null,
                (int)$user->id
            );
            return ['id_siswa' => $siswaId, 'id_ekstra' => $ekstraId];
        }, 'Nilai ekstrakurikuler disimpan.', 200);
    }

    /**
     * Delete ekstrakurikuler nilai
     * POST /api/v1/rapor/ekstra/delete
     */
    public function ekstraDelete()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $this->requirePost();
        
        $input = $this->getJsonInput();
        $siswaId = $this->positiveId($input['id_siswa'] ?? 0, 'siswa');
        $ekstraId = $this->positiveId($input['id_ekstra'] ?? 0, 'ekstra');
        
        $this->load->library('Rapor_ekstra_service');
        $p = $this->rapor_auth->period();
        
        $this->respond(function () use ($siswaId, $ekstraId, $p) {
            $deleted = $this->rapor_ekstra_service->deleteEkstraNilai(
                (int)$p['id_tp'],
                (int)$p['id_smt'],
                $siswaId,
                $ekstraId
            );
            if (!$deleted) {
                throw new Exception('Nilai ekstrakurikuler tidak ditemukan');
            }
            return ['deleted' => true];
        }, 'Nilai ekstrakurikuler dihapus.', 200);
    }
}
