<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';

/**
 * Api_v1_guru — Teaching schedule and classroom management endpoints for guru role (WF-04).
 *
 * Routes:
 *   GET /api/v1/guru/jadwal  — authenticated guru's teaching schedule for current semester
 *
 * Authentication:
 *   Dual Bearer/session via requireAuth() (ADR-001).
 *   Guru identity is always resolved from the token or session — never accepted from URL/body.
 */
class Api_v1_guru extends CI_Controller
{
    use Api_v1_controller_trait;

    protected $jsonBody    = null;
    protected $authUser    = null;
    /** @var array|null Populated by requireMobileAuth() when Bearer token is used */
    protected $mobile_user = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Periode_akademik_model', 'periode_akademik');
        $this->load->model('Sekolah_profile_model', 'sekolah_profile');
        $this->load->library('Api_v1_policy', null, 'api_policy');
    }

    // -------------------------------------------------------------------------
    // Teaching schedule
    // -------------------------------------------------------------------------

    /**
     * GET /api/v1/guru/jadwal
     *
     * Returns the authenticated guru's teaching schedule for the current active period.
     * Guru identity is resolved from the Bearer token (mobile) or Ion Auth session (web SPA).
     * id_guru is NEVER accepted from URL parameters or request body (ADR-001).
     *
     * Response data items: hari, jam_ke, nama_kelas, nama_mapel, jam_mulai, jam_selesai
     */
    public function jadwal(): void
    {
        $user = $this->requireAuth();

        // Resolve active period
        $tp  = $this->periode_akademik->getTahunActive();
        $smt = $this->periode_akademik->getSemesterActive();
        $idTp  = $tp  ? (int)$tp->id_tp   : 0;
        $idSmt = $smt ? (int)$smt->id_smt : 0;

        if ($idTp <= 0 || $idSmt <= 0) {
            $this->sendSuccess([], 'Tidak ada periode akademik aktif.');
            return;
        }

        // Resolve guru profile from authenticated user (never from client input)
        $guru = $this->sekolah_profile->getDataGuruByUserId((int)$user->id, $idTp, $idSmt);
        if (!$guru) {
            $this->sendSuccess([], 'Profil guru aktif tidak ditemukan untuk akun ini.');
            return;
        }
        $idGuru = (int)$guru->id_guru;

        // Retrieve schedule rows for this guru in the active period
        $rows = $this->db
            ->select('jm.id_jadwal, jm.id_hari, jm.jam_ke, jm.id_kelas, mk.nama_kelas, mm.nama_mapel')
            ->from('kelas_jadwal_mapel jm')
            ->join('master_kelas mk', 'mk.id_kelas = jm.id_kelas', 'left')
            ->join('master_mapel mm', 'mm.id_mapel = jm.id_mapel', 'left')
            ->join('jabatan_guru jg',
                   'jg.id_kelas = jm.id_kelas AND jg.id_tp = jm.id_tp AND jg.id_smt = jm.id_smt AND jg.id_guru = ' . (int)$idGuru,
                   'inner')
            ->where('jm.id_tp', $idTp)
            ->where('jm.id_smt', $idSmt)
            ->order_by('jm.id_hari', 'ASC')
            ->order_by('jm.jam_ke', 'ASC')
            ->get()->result();

        // Retrieve KBM time slots to map jam_ke → jam_mulai/jam_selesai
        $this->load->model('Presensi_model', 'presensi');
        $slots = $this->presensi->getClassKbmTimeSlots($idTp, $idSmt);

        $namaHari = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'];

        $data = [];
        foreach ($rows as $r) {
            $jamKe  = (int)$r->jam_ke;
            $slot   = $slots[$jamKe] ?? null;
            $data[] = [
                'hari'        => $namaHari[(int)$r->id_hari] ?? ('Hari ' . (int)$r->id_hari),
                'jam_ke'      => $jamKe,
                'nama_kelas'  => (string)($r->nama_kelas ?? ''),
                'nama_mapel'  => (string)($r->nama_mapel ?? ''),
                'jam_mulai'   => $slot ? (string)$slot['mulai']   : '',
                'jam_selesai' => $slot ? (string)$slot['selesai'] : '',
            ];
        }

        $this->sendSuccess($data, 'Jadwal mengajar berhasil dimuat.');
    }
}
