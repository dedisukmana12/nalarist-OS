<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------------
| URI ROUTING
| -------------------------------------------------------------------------
| This file lets you re-map URI requests to specific controller functions.
|
| Typically there is a one-to-one relationship between a URL string
| and its corresponding controller class/method. The segments in a
| URL normally follow this pattern:
|
|	example.com/class/method/id/
|
| In some instances, however, you may want to remap this relationship
| so that a different class/function is called than the one
| corresponding to the URL.
|
| Please see the user guide for complete details:
|
|	https://codeigniter.com/user_guide/general/routing.html
|
| -------------------------------------------------------------------------
| RESERVED ROUTES
| -------------------------------------------------------------------------
|
| There are three reserved routes:
|
|	$route['default_controller'] = 'welcome';
|
| This route indicates which controller class should be loaded if the
| URI contains no data. In the above example, the "welcome" class
| would be loaded.
|
|	$route['404_override'] = 'errors/page_missing';
|
| This route will tell the Router which controller/method to use if those
| provided in the URL cannot be matched to a valid route.
|
|	$route['translate_uri_dashes'] = FALSE;
|
| This is not exactly a route, but allows you to automatically route
| controller and method names that contain dashes. '-' isn't a valid
| class or method name character, so it requires translation.
| When you set this option to TRUE, it will replace ALL dashes in the
| controller and method URI segments.
|
| Examples:	my-controller/index	-> my_controller/index
|		my-controller/my-method	-> my_controller/my_method
*/
//$route['default_controller'] = 'welcome';
//$route['404_override'] = '';
//$route['translate_uri_dashes'] = FALSE;

$route['default_controller'] = 'auth'; //'install';
$route['login'] = 'Auth/index';
$route['logout'] = 'Auth/logout';

// Mobile REST API Routes
$route['api/branding'] = 'api/branding';
$route['api/login'] = 'api/login';

// Device Token Registration (FCM)
$route['api/device/register'] = 'api/device_register';

// Siswa Endpoints
$route['api/siswa/dashboard'] = 'api/siswa_dashboard';
$route['api/siswa/dashboard/(:any)'] = 'api/siswa_dashboard/$1';
$route['api/siswa/ujian'] = 'api/siswa_ujian';
$route['api/siswa/ujian/(:any)'] = 'api/siswa_ujian/$1';
$route['api/siswa/log_kiosk'] = 'api/log_kiosk';

// Guru Endpoints
$route['api/guru/scan_gerbang'] = 'api/guru_scan_gerbang';
$route['api/guru/checkin_kbm'] = 'api/guru_checkin_kbm';
$route['api/guru/radar_kbm'] = 'api/guru_radar_kbm';
$route['api/guru/radar_kbm/(:any)'] = 'api/guru_radar_kbm/$1';
$route['api/guru/jadwal'] = 'api/guru_jadwal';
$route['api/guru/jadwal/(:any)'] = 'api/guru_jadwal/$1';

// Orang Tua Endpoints
$route['api/orangtua/anak'] = 'api/orangtua_anak';
$route['api/orangtua/anak/(:any)'] = 'api/orangtua_anak/$1';
$route['api/orangtua/kehadiran/(:any)'] = 'api/orangtua_kehadiran/$1';
$route['api/orangtua/nilai/(:any)'] = 'api/orangtua_nilai/$1';
$route['api/orangtua/keuangan/(:any)'] = 'api/orangtua_keuangan/$1';
$route['api/orangtua/izin'] = 'api/orangtua_izin';

// Modern React SPA Routes (/app/*)
$route['app'] = 'appspa/index';
$route['app/(:any)'] = 'appspa/index';

// Modern Web REST API v1 (/api/v1/*) - session cookie + CSRF (same-origin)
$route['api/v1/bootstrap'] = 'api_v1/bootstrap';
$route['api/v1/eksekutif/summary'] = 'api_v1/eksekutif_summary';
$route['api/v1/eksekutif/intervensi'] = 'api_v1/eksekutif_save_intervensi';
$route['api/v1/eksekutif/intervensi/status'] = 'api_v1/eksekutif_update_intervensi';

// Modern Web REST API v1 — Pilot 2: Studio AI Guru
$route['api/v1/ai-studio/overview'] = 'aistudio/api_overview';
$route['api/v1/ai-studio/cp'] = 'aistudio/ajax_get_cp';
$route['api/v1/ai-studio/proyek'] = 'aistudio/ajax_create_proyek';
$route['api/v1/ai-studio/proyek/delete'] = 'aistudio/ajax_delete_proyek';
$route['api/v1/ai-studio/proyek/derive-tp'] = 'aistudio/ajax_derive_tp';
$route['api/v1/ai-studio/proyek/prota-promes'] = 'aistudio/ajax_calculate_prota_promes';
$route['api/v1/ai-studio/proyek/modul-ajar'] = 'aistudio/ajax_generate_modul_ajar';
$route['api/v1/ai-studio/proyek/lkpd'] = 'aistudio/ajax_generate_lkpd';
$route['api/v1/ai-studio/proyek/kisi-kisi'] = 'aistudio/ajax_generate_kisi_kisi';
$route['api/v1/ai-studio/proyek/inject-cbt'] = 'aistudio/ajax_inject_cbt';
$route['api/v1/ai-studio/slide'] = 'aistudio/ajax_generate_slide';
$route['api/v1/ai-studio/gambar'] = 'aistudio/ajax_generate_gambar';
$route['api/v1/ai-studio/media/publish'] = 'aistudio/ajax_publish_to_materi';
$route['api/v1/ai-studio/media/delete'] = 'aistudio/ajax_delete_media';

// Modern Web REST API v1 — Fase 4: Presensi, Keuangan & Kurikulum
$route['api/v1/presensi/overview'] = 'api_v1/presensi_overview';
$route['api/v1/presensi/izin/review'] = 'api_v1/presensi_review_izin';
$route['api/v1/keuangan/overview'] = 'api_v1/keuangan_overview';
$route['api/v1/keuangan/verifikasi'] = 'api_v1/keuangan_verifikasi';
$route['api/v1/kurikulum/overview'] = 'api_v1/kurikulum_overview';
$route['api/v1/kurikulum/perangkat/verify'] = 'api_v1/kurikulum_verify_perangkat';

// Modern Web REST API v1 — BK & Kedisiplinan
$route['api/v1/bk/overview'] = 'api_v1/bk_overview';
$route['api/v1/bk/catatan/save'] = 'api_v1/bk_save_catatan';

// Modern Web REST API v1 — Wave 2: E-Perpustakaan & Sirkulasi
$route['api/v1/perpustakaan/overview'] = 'api_v1/perpustakaan_overview';
$route['api/v1/perpustakaan/buku/save'] = 'api_v1/perpustakaan_save_buku';
$route['api/v1/perpustakaan/buku/delete'] = 'api_v1/perpustakaan_delete_buku';
$route['api/v1/perpustakaan/pinjam'] = 'api_v1/perpustakaan_pinjam';
$route['api/v1/perpustakaan/kembali'] = 'api_v1/perpustakaan_kembali';

// Modern Web REST API v1 — Wave 2: Sarpras (Wakil Kepala Sarpras / KA TU)
$route['api/v1/sarpras/overview'] = 'api_v1/sarpras_overview';
$route['api/v1/sarpras/inventaris/save'] = 'api_v1/sarpras_save_inventaris';
$route['api/v1/sarpras/inventaris/delete'] = 'api_v1/sarpras_delete_inventaris';
$route['api/v1/sarpras/pemeliharaan/save'] = 'api_v1/sarpras_save_pemeliharaan';
$route['api/v1/sarpras/proker/save'] = 'api_v1/sarpras_save_proker';

// Modern Web REST API v1 — Wave 2: Humas & Kemitraan (Wakil Kepala Humas)
$route['api/v1/humas/overview'] = 'api_v1/humas_overview';
$route['api/v1/humas/kemitraan/save'] = 'api_v1/humas_save_kemitraan';
$route['api/v1/humas/kemitraan/delete'] = 'api_v1/humas_delete_kemitraan';
$route['api/v1/humas/tamu/save'] = 'api_v1/humas_save_tamu';
$route['api/v1/humas/komite/save'] = 'api_v1/humas_save_komite';

// Modern Web REST API v1 — Wave 2: Manajemen Akun User (Admin Only)
$route['api/v1/users/overview'] = 'api_v1/users_overview';
$route['api/v1/users/create'] = 'api_v1/users_create';
$route['api/v1/users/toggle-active'] = 'api_v1/users_toggle_active';
$route['api/v1/users/reset-password'] = 'api_v1/users_reset_password';
$route['api/v1/users/delete'] = 'api_v1/users_delete';

// Modern Web REST API v1 — Wave 2: Kesiswaan (Wakil Kepala Kesiswaan)
$route['api/v1/kesiswaan/overview'] = 'api_v1/kesiswaan_overview';
$route['api/v1/kesiswaan/prestasi/save'] = 'api_v1/kesiswaan_save_prestasi';
$route['api/v1/kesiswaan/prestasi/delete'] = 'api_v1/kesiswaan_delete_prestasi';
$route['api/v1/kesiswaan/osim/save'] = 'api_v1/kesiswaan_save_osim';
$route['api/v1/kesiswaan/layanan/save'] = 'api_v1/kesiswaan_save_layanan';
$route['api/v1/kesiswaan/proker/save'] = 'api_v1/kesiswaan_save_proker';

// Modern Web REST API v1 — Fase 5: Data Master (Server-Side Pagination)
$route['api/v1/master/stats'] = 'api_v1/master_stats';
$route['api/v1/master/siswa'] = 'api_v1/master_siswa';
$route['api/v1/master/guru'] = 'api_v1/master_guru';
$route['api/v1/master/kelas'] = 'api_v1/master_kelas';
$route['api/v1/master/mapel'] = 'api_v1/master_mapel';
$route['api/v1/master/mapel/save'] = 'api_v1/master_save_mapel';
$route['api/v1/master/mapel/delete'] = 'api_v1/master_delete_mapel';

// Modern Web REST API v1 — Fase 6: CBT Command Center & Rapor Merdeka 8DPL
$route['api/v1/cbt/overview'] = 'api_v1/cbt_overview';
$route['api/v1/cbt/token/refresh'] = 'api_v1/cbt_refresh_token';
$route['api/v1/rapor/overview'] = 'api_v1/rapor_overview';

$route['404_override'] = 'auth';

$route['translate_uri_dashes'] = FALSE;
