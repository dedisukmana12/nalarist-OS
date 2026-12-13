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

$__nos_host = strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
$__nos_owner_domain = defined('NOS_OWNER_DOMAIN') ? strtolower((string)NOS_OWNER_DOMAIN) : '';
$__nos_raw_platform_hosts = defined('NOS_PLATFORM_HOSTS') && trim((string)NOS_PLATFORM_HOSTS) !== ''
    ? (string)NOS_PLATFORM_HOSTS
    : (defined('NOS_LANDING_DOMAIN') ? (string)NOS_LANDING_DOMAIN : '');
$__nos_platform_hosts = array_values(array_filter(array_map('strtolower', array_map('trim', explode(',', $__nos_raw_platform_hosts)))));
$route['default_controller'] = in_array($__nos_host, $__nos_platform_hosts, true)
    ? 'appspa/platformRoot'
    : (($__nos_owner_domain !== '' && $__nos_host === $__nos_owner_domain) ? 'appspa/saasownerRedirect' : 'auth');

// SaaS Owner domain-aware routing
$route[''] = 'appspa/platformRoot';
$route['login'] = 'Auth/index';
$route['logout'] = 'Auth/logout';

// Mobile REST API Routes
$route['api/branding'] = 'api/branding';
$route['api/login'] = 'api/login';

// Device Token Registration (FCM)
$route['api/device/register'] = 'api/device_register';

// Legacy student/parent mobile APIs accepted client-supplied identities and are retired.
$route['api/siswa/dashboard'] = 'api_v1_siswa/legacyBlocked';
$route['api/siswa/dashboard/(:any)'] = 'api_v1_siswa/legacyBlocked';
$route['api/siswa/ujian'] = 'api_v1_siswa/legacyBlocked';
$route['api/siswa/ujian/(:any)'] = 'api_v1_siswa/legacyBlocked';
$route['api/siswa/log_kiosk'] = 'api_v1_siswa/legacyBlocked';
$route['api/siswa/(:any)'] = 'api_v1_siswa/legacyBlocked';

// Guru Endpoints
$route['api/guru/scan_gerbang'] = 'api/guru_scan_gerbang';
$route['api/guru/checkin_kbm'] = 'api/guru_checkin_kbm';
$route['api/guru/radar_kbm'] = 'api/guru_radar_kbm';
$route['api/guru/radar_kbm/(:any)'] = 'api/guru_radar_kbm/$1';
$route['api/guru/jadwal'] = 'api/guru_jadwal';
$route['api/guru/jadwal/(:any)'] = 'api/guru_jadwal/$1';

// Legacy parent mobile APIs are replaced by parent_siswa-scoped modular endpoints.
$route['api/orangtua/anak'] = 'api_v1_orangtua/legacyBlocked';
$route['api/orangtua/anak/(:any)'] = 'api_v1_orangtua/legacyBlocked';
$route['api/orangtua/kehadiran/(:any)'] = 'api_v1_orangtua/legacyBlocked';
$route['api/orangtua/nilai/(:any)'] = 'api_v1_orangtua/legacyBlocked';
$route['api/orangtua/keuangan/(:any)'] = 'api_v1_orangtua/legacyBlocked';
$route['api/orangtua/izin'] = 'api_v1_orangtua/legacyBlocked';
$route['api/orangtua/(:any)'] = 'api_v1_orangtua/legacyBlocked';

// Legacy AdminLTE module URLs now redirect to the React portals without changing legacy files.
$route['siswa'] = 'appspa/siswaRedirect';
$route['siswa/(:any)'] = 'appspa/siswaRedirect/$1';
$route['orangtua'] = 'appspa/orangtuaRedirect';
$route['orangtua/(:any)'] = 'appspa/orangtuaRedirect/$1';

// Modern React SPA Routes (/app/*)
$route['saasowner'] = 'appspa/saasownerRedirect';
$route['saasowner/(.+)'] = 'appspa/saasownerRedirect/$1';
$route['app'] = 'appspa/index';
$route['app/public'] = 'appspa/index';
$route['app/public/(.+)'] = 'appspa/index';
$route['app/saasowner'] = 'appspa/index';
$route['app/saasowner/(.+)'] = 'appspa/index';
$route['app/(.+)'] = 'appspa/index';

// Batch 11 public SPA shortcuts. Legacy URLs remain compatible through redirects.
$route['portal/sitemap.xml'] = 'api_v1_public/sitemap';
$route['portal'] = 'appspa/publicRedirect/portal';
$route['portal/read/(:any)'] = 'appspa/publicRedirect/portalRead/$1';
$route['ppdb'] = 'appspa/publicRedirect/ppdb';
$route['ppdb/daftar'] = 'appspa/publicRedirect/ppdbDaftar';
$route['ppdb/portal'] = 'appspa/publicRedirect/ppdbPortal';
$route['ppdb/referral'] = 'appspa/publicRedirect/ppdbReferral';
$route['alumni'] = 'appspa/publicRedirect/alumni';
$route['persuratan/verifikasi/(:any)'] = 'appspa/publicRedirect/surat/$1';
$route['landing'] = 'appspa/publicRedirect/landing';

// Case-insensitive equivalents for public SPA shortcuts (placed before legacy catch-all blocks).
$route['(?i)portal/sitemap.xml'] = 'api_v1_public/sitemap';
$route['(?i)portal'] = 'appspa/publicRedirect/portal';
$route['(?i)portal/read/(:any)'] = 'appspa/publicRedirect/portalRead/$1';
$route['(?i)ppdb'] = 'appspa/publicRedirect/ppdb';
$route['(?i)ppdb/daftar'] = 'appspa/publicRedirect/ppdbDaftar';
$route['(?i)ppdb/portal'] = 'appspa/publicRedirect/ppdbPortal';
$route['(?i)ppdb/referral'] = 'appspa/publicRedirect/ppdbReferral';
$route['(?i)alumni'] = 'appspa/publicRedirect/alumni';
$route['(?i)persuratan/verifikasi/(:any)'] = 'appspa/publicRedirect/surat/$1';
$route['(?i)landing'] = 'appspa/publicRedirect/landing';

// Explicitly block legacy Eksekutif write endpoints before the legacy module redirect loop.
$route['eksekutif/save_intervensi'] = 'api_v1_public/legacyBlocked';
$route['eksekutif/update_intervensi'] = 'api_v1_public/legacyBlocked';
$route['(?i)eksekutif/save_intervensi'] = 'api_v1_public/legacyBlocked';
$route['(?i)eksekutif/update_intervensi'] = 'api_v1_public/legacyBlocked';
$route['(?i)eksekutif/save_intervensi/(.+)'] = 'api_v1_public/legacyBlocked';
$route['(?i)eksekutif/update_intervensi/(.+)'] = 'api_v1_public/legacyBlocked';

// Route legacy AdminLTE pages to their corresponding React SPA modules.
$__nos_legacy_module_routes = [
    'dashboard' => ['dashboard', 'compare', 'guruview', 'pengumuman'],
    'master' => ['datatp', 'datatahun', 'datajurusan', 'jurusanmapel', 'datamapel', 'dataekstra', 'datakelas', 'dataguru', 'datasiswa', 'profilsiswa', 'bukuinduk'],
    'sdm' => ['sdm', 'sdmgtk'],
    'presensi' => ['presensi', 'absensi', 'walenter'],
    'elearning' => ['elearning', 'kelasjadwal', 'kelasmateri', 'kelasmaterijadwal', 'kelastugas', 'kelasnilai', 'kelascatatan', 'kelasabsensiharian', 'kelasabsensibulanan', 'kelasstatus', 'jadwalgenerator', 'siswakarya'],
    'kurikulum' => ['kurikulum', 'perangkatajar', 'gurukarya'],
    'cbt' => ['cbtjenis', 'cbtruang', 'cbtsesi', 'cbtsesisiswa', 'cbtnomorpeserta', 'cbtbanksoal', 'cbtjadwal', 'cbtalokasi', 'cbtpengawas', 'cbttoken', 'cbtstatus', 'cbtcetak', 'cbtnilai', 'cbtanalisis', 'cbtrekap', 'hasilujian'],
    'rapor' => ['rapor', 'cetakrapor', 'bukurapor', 'rapormerdeka', 'rdmexport', 'walicatatan', 'walisiswa', 'walistruktur'],
    'keuangan' => ['keuangan', 'pembayaran', 'kaskelas'],
    'keuangan-institusi' => ['keuanganinstitusi'],
    'ai-studio' => ['aistudio', 'aichat', 'aiknowledge', 'aigenerator'],
    'bk' => ['bk', 'kedisiplinan'],
    'kesiswaan' => ['kesiswaan'],
    'perpustakaan' => ['perpustakaan'],
    'sarpras' => ['sarpras'],
    'humas' => ['humas', 'komunikasi'],
    'operasional' => ['operasional', 'persuratan', 'tahfidz', 'uks', 'akreditasi', 'layananpenunjang'],
    'webprofile' => ['webprofile'],
    'users' => ['useradmin', 'userguru', 'usersiswa', 'userorangtua', 'useralumni', 'dataalumni', 'users'],
    'pengaturan' => ['settings', 'pengaturan', 'dbmanager', 'dbclear', 'update'],
    'eksekutif' => ['eksekutif', 'intervensibelajar'],
];
foreach ($__nos_legacy_module_routes as $__module => $__controllers) {
    foreach ($__controllers as $__controller) {
        $route[$__controller] = 'appspa/legacyModuleRedirect/' . $__module;
        $route[$__controller . '/(.+)'] = 'appspa/legacyModuleRedirect/' . $__module;
        $route['(?i)' . $__controller] = 'appspa/legacyModuleRedirect/' . $__module;
        $route['(?i)' . $__controller . '/(.+)'] = 'appspa/legacyModuleRedirect/' . $__module;
    }
}

// Retire insecure legacy public write endpoints and unauthenticated installer without touching legacy controllers.
$route['install'] = 'api_v1_public/legacyBlocked';
$route['install/(.+)'] = 'api_v1_public/legacyBlocked';
$route['(?i)install'] = 'api_v1_public/legacyBlocked';
$route['(?i)install/(.+)'] = 'api_v1_public/legacyBlocked';
$route['welcome'] = 'api_v1_public/legacyBlocked';
$route['welcome/(.+)'] = 'api_v1_public/legacyBlocked';
$route['(?i)welcome'] = 'api_v1_public/legacyBlocked';
$route['(?i)welcome/(.+)'] = 'api_v1_public/legacyBlocked';
$route['cbt_v2'] = 'api_v1_public/legacyBlocked';
$route['cbt_v2/(.+)'] = 'api_v1_public/legacyBlocked';
$route['(?i)cbt_v2'] = 'api_v1_public/legacyBlocked';
$route['(?i)cbt_v2/(.+)'] = 'api_v1_public/legacyBlocked';
$route['ppdb/proses_daftar'] = 'api_v1_public/legacyBlocked';
$route['ppdb/login_portal'] = 'api_v1_public/legacyBlocked';
$route['ppdb/upload_berkas'] = 'api_v1_public/legacyBlocked';
$route['ppdb/upload_bukti_bayar'] = 'api_v1_public/legacyBlocked';
$route['ppdb/putusan_seleksi'] = 'api_v1_public/legacyBlocked';
$route['ppdb/matrikulasi_siswa'] = 'api_v1_public/legacyBlocked';
$route['ppdb/(.+)'] = 'api_v1_public/legacyBlocked';
$route['(?i)ppdb/proses_daftar'] = 'api_v1_public/legacyBlocked';
$route['(?i)ppdb/login_portal'] = 'api_v1_public/legacyBlocked';
$route['(?i)ppdb/upload_berkas'] = 'api_v1_public/legacyBlocked';
$route['(?i)ppdb/upload_bukti_bayar'] = 'api_v1_public/legacyBlocked';
$route['(?i)ppdb/putusan_seleksi'] = 'api_v1_public/legacyBlocked';
$route['(?i)ppdb/matrikulasi_siswa'] = 'api_v1_public/legacyBlocked';
$route['(?i)ppdb/(.+)'] = 'api_v1_public/legacyBlocked';
$route['alumni/request_otp'] = 'api_v1_public/legacyBlocked';
$route['alumni/verify_otp'] = 'api_v1_public/legacyBlocked';
$route['alumni/post_forum'] = 'api_v1_public/legacyBlocked';
$route['alumni/kirim_komentar'] = 'api_v1_public/legacyBlocked';
$route['alumni/suka_post'] = 'api_v1_public/legacyBlocked';
$route['alumni/submit_rsvp'] = 'api_v1_public/legacyBlocked';
$route['alumni/(.+)'] = 'api_v1_public/legacyBlocked';
$route['(?i)alumni/request_otp'] = 'api_v1_public/legacyBlocked';
$route['(?i)alumni/verify_otp'] = 'api_v1_public/legacyBlocked';
$route['(?i)alumni/post_forum'] = 'api_v1_public/legacyBlocked';
$route['(?i)alumni/kirim_komentar'] = 'api_v1_public/legacyBlocked';
$route['(?i)alumni/suka_post'] = 'api_v1_public/legacyBlocked';
$route['(?i)alumni/submit_rsvp'] = 'api_v1_public/legacyBlocked';
$route['(?i)alumni/(.+)'] = 'api_v1_public/legacyBlocked';
$route['landing/submit_trial'] = 'api_v1_saas_public/legacyBlocked';
$route['landing/(.+)'] = 'api_v1_public/legacyBlocked';
$route['(?i)landing/submit_trial'] = 'api_v1_saas_public/legacyBlocked';
$route['(?i)landing/(.+)'] = 'api_v1_public/legacyBlocked';
$route['portal/(.+)'] = 'api_v1_public/legacyBlocked';
$route['(?i)portal/(.+)'] = 'api_v1_public/legacyBlocked';

// Modern Web REST API v1 (/api/v1/*) - session cookie + CSRF (same-origin)
$route['api/v1/bootstrap'] = 'api_v1/bootstrap';
$route['api/v1/impersonate/consume'] = 'api_v1/impersonate_consume';
$route['api/v1/mobile/device/register'] = 'api_v1_mobile/register';
$route['api/v1/mobile/device/guard'] = 'api_v1_mobile/guard';

// Android APK Bearer-token auth (WF-04) — no Ion Auth session required
$route['api/v1/auth/login'] = 'Api_v1_auth/login';
$route['api/v1/auth/refresh'] = 'Api_v1_auth/refresh';
$route['api/v1/auth/logout'] = 'Api_v1_auth/logout';

// WF-04: FCM device registration + profile
$route['api/v1/auth/device/register'] = 'Api_v1_auth/deviceRegister';
$route['api/v1/auth/device/unregister'] = 'Api_v1_auth/deviceUnregister';
$route['api/v1/auth/me'] = 'Api_v1_auth/me';

// WF-04: Guru endpoints
$route['api/v1/guru/jadwal'] = 'Api_v1_guru/jadwal';

// WF-04: Radar KBM modern
$route['api/v1/presensi/kbm/radar'] = 'Api_v1_presensi/radarKbm';

// Modern SaaS Owner Backoffice — separate 3-role internal session
$route['api/v1/saasowner/login'] = 'api_v1_saasowner/login';
$route['api/v1/saasowner/forgot-password/request'] = 'api_v1_saasowner/forgotPasswordRequest';
$route['api/v1/saasowner/forgot-password/status'] = 'api_v1_saasowner/forgotPasswordStatus';
$route['api/v1/saasowner/forgot-password/reset'] = 'api_v1_saasowner/forgotPasswordReset';
$route['api/v1/saasowner/bootstrap'] = 'api_v1_saasowner/bootstrap';
$route['api/v1/saasowner/audit-logs'] = 'api_v1_saasowner/auditLogs';
$route['api/v1/saasowner/server-health'] = 'api_v1_saasowner/serverHealth';
$route['api/v1/saasowner/ai-credits/topup'] = 'api_v1_saasowner/aiCreditTopup';
$route['api/v1/saasowner/packages'] = 'api_v1_saasowner/packages';
$route['api/v1/saasowner/packages/save'] = 'api_v1_saasowner/packageSave';
$route['api/v1/saasowner/packages/toggle'] = 'api_v1_saasowner/packageToggle';
$route['api/v1/saasowner/packages/delete'] = 'api_v1_saasowner/packageDelete';
$route['api/v1/saasowner/owner-whatsapp'] = 'api_v1_saasowner/ownerWhatsappUsers';
$route['api/v1/saasowner/owner-whatsapp/save'] = 'api_v1_saasowner/ownerWhatsappSave';
$route['api/v1/saasowner/tenant/options'] = 'api_v1_saasowner/tenantOptions';
$route['api/v1/saasowner/tenant/provision'] = 'api_v1_saasowner/tenantProvision';
$route['api/v1/saasowner/leads'] = 'api_v1_saasowner/leads';
$route['api/v1/saasowner/leads/save'] = 'api_v1_saasowner/leadSave';
$route['api/v1/saasowner/leads/detail'] = 'api_v1_saasowner/leadDetail';
$route['api/v1/saasowner/leads/followup'] = 'api_v1_saasowner/leadFollowup';
$route['api/v1/saasowner/partners'] = 'api_v1_saasowner/partners';
$route['api/v1/saasowner/partners/save'] = 'api_v1_saasowner/partnerSave';
$route['api/v1/saasowner/helpdesk'] = 'api_v1_saasowner/helpdesk';
$route['api/v1/saasowner/helpdesk/save'] = 'api_v1_saasowner/ticketSave';
$route['api/v1/saasowner/helpdesk/messages'] = 'api_v1_saasowner/helpdeskMessages';
$route['api/v1/saasowner/helpdesk/message'] = 'api_v1_saasowner/helpdeskMessage';
$route['api/v1/saasowner/quotation'] = 'api_v1_saasowner/quotation';
$route['api/v1/saasowner/invoice'] = 'api_v1_saasowner/invoice';
$route['api/v1/saasowner/receipt'] = 'api_v1_saasowner/receipt';
$route['api/v1/saasowner/commissions'] = 'api_v1_saasowner/partnerCommissions';
$route['api/v1/saasowner/commissions/payout'] = 'api_v1_saasowner/commissionPayout';
$route['api/v1/saasowner/commissions/payout-partner'] = 'api_v1_saasowner/commissionPartnerPayout';
$route['api/v1/saasowner/travel/request'] = 'api_v1_saasowner/travelRequest';
$route['api/v1/saasowner/travel/pay'] = 'api_v1_saasowner/travelPay';
$route['api/v1/saasowner/travel/lpj'] = 'api_v1_saasowner/travelLpj';
$route['api/v1/saasowner/travel/settle'] = 'api_v1_saasowner/travelSettlement';
$route['api/v1/saasowner/payroll'] = 'api_v1_saasowner/payroll';
$route['api/v1/saasowner/reports/profit-loss'] = 'api_v1_saasowner/profitLoss';
$route['api/v1/saasowner/reports/balance-sheet'] = 'api_v1_saasowner/balanceSheet';
$route['api/v1/saasowner/reports/tax'] = 'api_v1_saasowner/tax';
$route['api/v1/saasowner/journals'] = 'api_v1_saasowner/journals';
$route['api/v1/saasowner/legal/generate'] = 'api_v1_saasowner/legalGenerate';
$route['api/v1/saasowner/legal'] = 'api_v1_saasowner/legalList';
$route['api/v1/saasowner/legal/detail'] = 'api_v1_saasowner/legalDetail';
$route['api/v1/saasowner/legal/status'] = 'api_v1_saasowner/legalStatus';
$route['api/v1/saasowner/legal/archive'] = 'api_v1_saasowner/legalArchive';
$route['api/v1/saasowner/legal/docx'] = 'api_v1_saasowner/legalDocx';
$route['api/v1/saasowner/impersonate'] = 'api_v1_saasowner/impersonate';
$route['api/v1/saasowner/migration/run'] = 'api_v1_saasowner/migrationRun';
$route['api/v1/saasowner/impact-report'] = 'api_v1_saasowner/impactReport';
$route['api/v1/saasowner/suspend'] = 'api_v1_saasowner/suspendLifecycle';
$route['api/v1/saasowner/demo/reset'] = 'api_v1_saasowner/demoReset';
$route['api/v1/saasowner/migration/garuda-preview'] = 'api_v1_saasowner/garudaPreview';
$route['api/v1/saasowner/migration/garuda-import'] = 'api_v1_saasowner/garudaImport';
$route['api/v1/saasowner/maintenance/status'] = 'api_v1_saasowner/maintenanceStatus';
$route['api/v1/saasowner/maintenance/backup'] = 'api_v1_saasowner/maintenanceBackup';
$route['api/v1/saasowner/maintenance/cleanup'] = 'api_v1_saasowner/maintenanceCleanup';
$route['api/v1/saasowner/maintenance/cache'] = 'api_v1_saasowner/maintenanceDomainCache';
$route['api/v1/saasowner/maintenance/dbclear/request'] = 'api_v1_saasowner/maintenanceDbclearRequest';
$route['api/v1/saasowner/maintenance/dbclear/execute'] = 'api_v1_saasowner/maintenanceDbclearExecute';
$route['api/v1/saasowner/maintenance/archive'] = 'api_v1_saasowner/maintenanceArchive';
$route['api/v1/saasowner/ai-worker/knowledge'] = 'api_v1_saasowner/aiWorkerKnowledge';
$route['api/v1/saasowner/ai-worker/knowledge/save'] = 'api_v1_saasowner/aiWorkerKnowledgeSave';
$route['api/v1/saasowner/ai-worker/ask'] = 'api_v1_saasowner/aiWorkerAsk';
$route['api/v1/saasowner/ai-config'] = 'api_v1_saasowner/aiConfig';
$route['api/v1/saasowner/ai-config/save'] = 'api_v1_saasowner/aiConfigSave';
$route['api/v1/saasowner/ai-config/test'] = 'api_v1_saasowner/aiConfigTest';
$route['api/v1/saasowner/ai-gateway/config'] = 'api_v1_saasowner/aiConfig';
$route['api/v1/saasowner/ai-gateway/save'] = 'api_v1_saasowner/aiConfigSave';
$route['api/v1/saasowner/ai-gateway/test'] = 'api_v1_saasowner/aiConfigTest';
$route['api/v1/saasowner/company-profile'] = 'api_v1_saasowner/companyProfile';
$route['api/v1/saasowner/company-profile/save'] = 'api_v1_saasowner/companyProfileSave';
$route['api/v1/saasowner/quotation-catalog'] = 'api_v1_saasowner/quotationCatalog';
$route['api/v1/saasowner/quotation-catalog/save'] = 'api_v1_saasowner/quotationCatalogSave';
$route['api/v1/saasowner/crm/activities'] = 'api_v1_saasowner/crmActivities';
$route['api/v1/saasowner/crm/activities/save'] = 'api_v1_saasowner/crmActivitiesSave';
$route['api/v1/saasowner/billing/lifecycle'] = 'api_v1_saasowner/billingLifecycle';
$route['api/v1/saasowner/billing/document/export'] = 'api_v1_saasowner/billingDocumentExport';
$route['api/v1/saasowner/hr/staff-profiles'] = 'api_v1_saasowner/hrStaffProfiles';
$route['api/v1/saasowner/hr/staff-profiles/save'] = 'api_v1_saasowner/hrStaffProfileSave';
$route['api/v1/saasowner/hr/attendance-kpi'] = 'api_v1_saasowner/hrAttendanceKpi';
$route['api/v1/saasowner/hr/attendance/clock'] = 'api_v1_saasowner/hrAttendanceClock';
$route['api/v1/saasowner/hr/payrolls'] = 'api_v1_saasowner/hrPayrolls';
$route['api/v1/saasowner/hr/payslip/export'] = 'api_v1_saasowner/hrPayslipExport';
$route['api/v1/saasowner/finance/payment-vouchers'] = 'api_v1_saasowner/paymentVouchers';
$route['api/v1/saasowner/finance/payment-vouchers/save'] = 'api_v1_saasowner/paymentVoucherSave';
$route['api/v1/saasowner/finance/payment-vouchers/export'] = 'api_v1_saasowner/paymentVoucherExport';
$route['api/v1/saasowner/finance/bank-reconcile-ledger'] = 'api_v1_saasowner/bankReconcileLedger';
$route['api/v1/saasowner/radar'] = 'api_v1_saasowner/radar';
$route['api/v1/saasowner/account/profile'] = 'api_v1_saasowner/accountProfile';
$route['api/v1/saasowner/account/profile/save'] = 'api_v1_saasowner/accountProfileSave';
$route['api/v1/saasowner/account/avatar'] = 'api_v1_saasowner/accountAvatarUpload';
$route['api/v1/saasowner/account/password'] = 'api_v1_saasowner/accountPasswordChange';
$route['api/v1/saasowner/accounts'] = 'api_v1_saasowner/ownerAccounts';
$route['api/v1/saasowner/accounts/save'] = 'api_v1_saasowner/ownerAccountSave';
$route['api/v1/saasowner/tenants/migrate-all'] = 'api_v1_saasowner/migrateAllTenants';
$route['api/v1/saasowner/tenants/monitoring'] = 'api_v1_saasowner/tenantMonitoring';
$route['api/v1/saasowner/tenants/modules/save'] = 'api_v1_saasowner/tenantModulesSave';
$route['api/v1/saasowner/addons/intelligence-prompt'] = 'api_v1_saasowner/addonIntelligencePrompt';
$route['api/v1/saasowner/addons/intelligence-prompt/package-toggle'] = 'api_v1_saasowner/addonPackageToggle';
$route['api/v1/saasowner/addons/intelligence-prompt/tenant-toggle'] = 'api_v1_saasowner/addonTenantToggle';
$route['api/v1/saasowner/addons/intelligence-prompt/blueprint-save'] = 'api_v1_saasowner/addonBlueprintSave';
$route['api/v1/saasowner/addons/intelligence-prompt/blueprint-toggle'] = 'api_v1_saasowner/addonBlueprintToggle';
// NOS-P3-01: Module Preset Good/Better/Best
$route['api/v1/saasowner/module-presets'] = 'api_v1_saasowner/modulePresets';
$route['api/v1/saasowner/packages/(:num)/apply-preset'] = 'api_v1_saasowner/applyModulePreset/$1';
// NOS-P3-02: Yayasan Executive Rollup
$route['api/v1/saasowner/yayasan']['GET'] = 'api_v1_saasowner/listYayasan';
$route['api/v1/saasowner/yayasan']['POST'] = 'api_v1_saasowner/createYayasan';
$route['api/v1/saasowner/yayasan/(:num)/assign-tenant'] = 'api_v1_saasowner/assignTenantYayasan/$1';
$route['api/v1/saasowner/yayasan/(:num)/rollup'] = 'api_v1_saasowner/yayasanRollup/$1';
$route['api/v1/saasowner/governance/fase-g'] = 'api_v1_saasowner/governanceFaseG';
$route['api/v1/saasowner/governance/deal-lock/save'] = 'api_v1_saasowner/dealLockSave';
$route['api/v1/saasowner/governance/holding/save'] = 'api_v1_saasowner/holdingSave';
$route['api/v1/saasowner/governance/ropa/save'] = 'api_v1_saasowner/ropaSave';

// Modern Web REST API v1 — Batch 13: School Settings & Onboarding (Admin/Kepsek)
$route['api/v1/settings/profile'] = 'api_v1_settings/profile';
$route['api/v1/settings/profile/save'] = 'api_v1_settings/saveProfile';
$route['api/v1/settings/onboarding-status'] = 'api_v1_settings/onboardingStatus';
$route['api/v1/settings/feature-preset'] = 'api_v1_settings/featurePreset';
$route['api/v1/settings/support-ticket'] = 'api_v1_settings/supportTicket';
$route['api/v1/settings/support-tickets'] = 'api_v1_settings/supportTickets';
$route['api/v1/settings/support/messages'] = 'api_v1_settings/supportMessages';
$route['api/v1/settings/support/message'] = 'api_v1_settings/supportMessage';

// Modern Web REST API v1 — Batch 14: Multi-Jenjang Academic Features
$route['api/v1/rapor/narasi'] = 'api_v1_batch14/narasiList';
$route['api/v1/rapor/narasi/detail'] = 'api_v1_batch14/narasiDetail';
$route['api/v1/rapor/narasi/save'] = 'api_v1_batch14/narasiSave';
$route['api/v1/rapor/narasi/delete'] = 'api_v1_batch14/narasiDelete';
$route['api/v1/rapor/narasi/print'] = 'api_v1_batch14/narasiPrint';
$route['api/v1/kesiswaan/pkl'] = 'api_v1_batch14/pklOverview';
$route['api/v1/kesiswaan/pkl/save'] = 'api_v1_batch14/pklSave';
$route['api/v1/kesiswaan/pkl/delete'] = 'api_v1_batch14/pklDelete';
$route['api/v1/kurikulum/supervisi-package'] = 'api_v1_batch14/supervisionPackage';
$route['api/v1/eksekutif/summary'] = 'api_v1/eksekutif_summary';
$route['api/v1/eksekutif/intervensi'] = 'api_v1/eksekutif_save_intervensi';
$route['api/v1/eksekutif/intervensi/status'] = 'api_v1/eksekutif_update_intervensi';

// Modern Web REST API v1 — Batch 9: AI Suite, Knowledge Base & Co-Pilot
// Pilot 2-compatible /ai-studio/* routes now use the modular controller.
$route['api/v1/ai-studio/overview'] = 'api_v1_ai/overview';
$route['api/v1/ai-studio/cp'] = 'api_v1_ai/cp';
$route['api/v1/ai-studio/proyek'] = 'api_v1_ai/createProject';
$route['api/v1/ai-studio/proyek/delete'] = 'api_v1_ai/deleteProject';
$route['api/v1/ai-studio/proyek/derive-tp'] = 'api_v1_ai/deriveTp';
$route['api/v1/ai-studio/proyek/prota-promes'] = 'api_v1_ai/protaPromes';
$route['api/v1/ai-studio/proyek/modul-ajar'] = 'api_v1_ai/modulAjar';
$route['api/v1/ai-studio/proyek/lkpd'] = 'api_v1_ai/lkpd';
$route['api/v1/ai-studio/proyek/kisi-kisi'] = 'api_v1_ai/kisiKisi';
$route['api/v1/ai-studio/proyek/inject-cbt'] = 'api_v1_ai/injectCbt';
$route['api/v1/ai-studio/slide'] = 'api_v1_ai/generateSlide';
$route['api/v1/ai-studio/gambar'] = 'api_v1_ai/generateVisual';
$route['api/v1/ai-studio/media/publish'] = 'api_v1_ai/publishMedia';
$route['api/v1/ai-studio/media/delete'] = 'api_v1_ai/deleteMedia';

$route['api/v1/ai/context'] = 'api_v1_ai/context';
$route['api/v1/ai/studio/overview'] = 'api_v1_ai/overview';
$route['api/v1/ai/studio/cp'] = 'api_v1_ai/cp';
$route['api/v1/ai/studio/proyek'] = 'api_v1_ai/createProject';
$route['api/v1/ai/studio/proyek/delete'] = 'api_v1_ai/deleteProject';
$route['api/v1/ai/studio/proyek/derive-tp'] = 'api_v1_ai/deriveTp';
$route['api/v1/ai/studio/proyek/prota-promes'] = 'api_v1_ai/protaPromes';
$route['api/v1/ai/studio/proyek/modul-ajar'] = 'api_v1_ai/modulAjar';
$route['api/v1/ai/studio/proyek/lkpd'] = 'api_v1_ai/lkpd';
$route['api/v1/ai/studio/proyek/kisi-kisi'] = 'api_v1_ai/kisiKisi';
$route['api/v1/ai/studio/proyek/inject-cbt'] = 'api_v1_ai/injectCbt';
$route['api/v1/ai/studio/proyek/bundle'] = 'api_v1_ai/bundle';
$route['api/v1/ai/media/slide'] = 'api_v1_ai/generateSlide';
$route['api/v1/ai/media/visual'] = 'api_v1_ai/generateVisual';
$route['api/v1/ai/media/storyboard'] = 'api_v1_ai/generateStoryboard';
$route['api/v1/ai/media/publish'] = 'api_v1_ai/publishMedia';
$route['api/v1/ai/media/delete'] = 'api_v1_ai/deleteMedia';
$route['api/v1/ai/media/download'] = 'api_v1_ai/downloadMedia';
$route['api/v1/ai/chat/skills'] = 'api_v1_ai/chatSkills';
$route['api/v1/ai/chat/sessions'] = 'api_v1_ai/chatSessions';
$route['api/v1/ai/chat/messages'] = 'api_v1_ai/chatMessages';
$route['api/v1/ai/chat/session'] = 'api_v1_ai/chatSessionAction';
$route['api/v1/ai/chat/send'] = 'api_v1_ai/chatSend';
$route['api/v1/ai/chat/export'] = 'api_v1_ai/chatExport';
$route['api/v1/ai/copilot'] = 'api_v1_ai/copilot';
$route['api/v1/ai/settings'] = 'api_v1_ai/settings';
$route['api/v1/ai/settings/save'] = 'api_v1_ai/saveSettings';
$route['api/v1/ai/settings/test'] = 'api_v1_ai/testConnection';
$route['api/v1/ai/settings/models'] = 'api_v1_ai/fetchModels';
$route['api/v1/ai/specialist/roles'] = 'api_v1_ai/specialistRoles';
$route['api/v1/ai/specialist/generate'] = 'api_v1_ai/specialistGenerate';
$route['api/v1/ai/video/enqueue'] = 'api_v1_ai/videoEnqueue';
$route['api/v1/ai/video/jobs'] = 'api_v1_ai/videoJobs';
$route['api/v1/ai/video/publish'] = 'api_v1_ai/videoPublish';
$route['api/v1/ai/video/worker'] = 'api_v1_ai/videoWorker';
$route['api/v1/ai/knowledge/docs'] = 'api_v1_ai_knowledge/docs';
$route['api/v1/ai/knowledge/docs/save'] = 'api_v1_ai_knowledge/saveDoc';
$route['api/v1/ai/knowledge/docs/toggle'] = 'api_v1_ai_knowledge/toggleDoc';
$route['api/v1/ai/knowledge/docs/delete'] = 'api_v1_ai_knowledge/deleteDoc';

// NOS Intelligence Prompt Add-On (Sub-menu of NOS AI Studio)
$route['api/v1/ai/intelligence-prompt/bootstrap'] = 'api_v1_intelligence_prompt/bootstrap';
$route['api/v1/ai/intelligence-prompt/curriculum-context'] = 'api_v1_intelligence_prompt/curriculumContext';
$route['api/v1/ai/intelligence-prompt/generate'] = 'api_v1_intelligence_prompt/generate';
$route['api/v1/ai/intelligence-prompt/evaluate'] = 'api_v1_intelligence_prompt/evaluate';
$route['api/v1/ai/intelligence-prompt/optimize'] = 'api_v1_intelligence_prompt/optimize';
$route['api/v1/ai/intelligence-prompt/library'] = 'api_v1_intelligence_prompt/library';
$route['api/v1/ai/intelligence-prompt/detail'] = 'api_v1_intelligence_prompt/detail';
$route['api/v1/ai/intelligence-prompt/delete'] = 'api_v1_intelligence_prompt/delete';
$route['api/v1/ai/intelligence-prompt/request-approval'] = 'api_v1_intelligence_prompt/requestApproval';
$route['api/v1/ai/intelligence-prompt/review-approval'] = 'api_v1_intelligence_prompt/reviewApproval';
$route['api/v1/ai/knowledge/search'] = 'api_v1_ai_knowledge/search';
$route['api/v1/ai/knowledge/skills'] = 'api_v1_ai_knowledge/skills';

// Modern Web REST API v1 — Batch 10: Operasional & CMS
$route['api/v1/operasional/overview'] = 'api_v1_operasional/overview';
$route['api/v1/operasional/surat'] = 'api_v1_operasional/suratOverview';
$route['api/v1/operasional/surat/next-nomor'] = 'api_v1_operasional/nextNomor';
$route['api/v1/operasional/surat/save'] = 'api_v1_operasional/saveSurat';
$route['api/v1/operasional/surat/delete'] = 'api_v1_operasional/deleteSurat';
$route['api/v1/operasional/surat/disposisi'] = 'api_v1_operasional/saveDisposisi';
$route['api/v1/operasional/surat/disposisi/update'] = 'api_v1_operasional/updateDisposisi';
$route['api/v1/operasional/surat/verifikasi/(:any)'] = 'api_v1_operasional/verifySurat/$1';
$route['api/v1/operasional/diagnostik'] = 'api_v1_operasional/diagnostikOverview';
$route['api/v1/operasional/diagnostik/save'] = 'api_v1_operasional/saveDiagnostik';
$route['api/v1/operasional/diagnostik/program'] = 'api_v1_operasional/saveProgram';
$route['api/v1/operasional/diagnostik/program/hasil'] = 'api_v1_operasional/updateHasil';
$route['api/v1/operasional/diagnostik/program/delete'] = 'api_v1_operasional/deleteProgram';
$route['api/v1/operasional/diagnostik/pull-remedial'] = 'api_v1_operasional/pullRemedial';
$route['api/v1/operasional/tahfidz'] = 'api_v1_operasional/tahfidzOverview';
$route['api/v1/operasional/tahfidz/setoran'] = 'api_v1_operasional/saveSetoran';
$route['api/v1/operasional/tahfidz/setoran/delete'] = 'api_v1_operasional/deleteSetoran';
$route['api/v1/operasional/tahfidz/pembiasaan'] = 'api_v1_operasional/savePembiasaan';
$route['api/v1/operasional/tahfidz/pembiasaan/delete'] = 'api_v1_operasional/deletePembiasaan';
$route['api/v1/operasional/uks'] = 'api_v1_operasional/uksOverview';
$route['api/v1/operasional/uks/rekam'] = 'api_v1_operasional/saveRekam';
$route['api/v1/operasional/uks/kunjungan'] = 'api_v1_operasional/saveKunjungan';
$route['api/v1/operasional/uks/kunjungan/delete'] = 'api_v1_operasional/deleteKunjungan';
$route['api/v1/operasional/kantin'] = 'api_v1_operasional/kantinOverview';
$route['api/v1/operasional/kantin/produk'] = 'api_v1_operasional/saveProduk';
$route['api/v1/operasional/kantin/produk/delete'] = 'api_v1_operasional/deleteProduk';
$route['api/v1/operasional/kantin/topup'] = 'api_v1_operasional/topup';
$route['api/v1/operasional/kantin/checkout'] = 'api_v1_operasional/checkout';
$route['api/v1/operasional/akreditasi'] = 'api_v1_operasional/akreditasiOverview';
$route['api/v1/operasional/akreditasi/bukti'] = 'api_v1_operasional/saveBukti';
$route['api/v1/operasional/akreditasi/bukti/verifikasi'] = 'api_v1_operasional/verifikasiBukti';
$route['api/v1/operasional/akreditasi/bukti/delete'] = 'api_v1_operasional/deleteBukti';

$route['api/v1/webprofile/overview'] = 'api_v1_webprofile/overview';
$route['api/v1/webprofile/config'] = 'api_v1_webprofile/saveConfig';
$route['api/v1/webprofile/sections'] = 'api_v1_webprofile/saveSection';
$route['api/v1/webprofile/sections/delete'] = 'api_v1_webprofile/deleteSection';
$route['api/v1/webprofile/sections/items'] = 'api_v1_webprofile/saveSectionItem';
$route['api/v1/webprofile/sections/items/delete'] = 'api_v1_webprofile/deleteSectionItem';
$route['api/v1/webprofile/posts'] = 'api_v1_webprofile/savePost';
$route['api/v1/webprofile/posts/delete'] = 'api_v1_webprofile/deletePost';
$route['api/v1/webprofile/sitemap'] = 'api_v1_webprofile/sitemap';

// Modern Public API v1 — Batch 11 (no Ion Auth; CI3 CSRF remains enabled for writes)
$route['api/v1/public/branding'] = 'Api_v1_public/brandingV1';
$route['api/v1/public/portal'] = 'api_v1_public/portal';
$route['api/v1/public/portal/post/(:any)'] = 'api_v1_public/portalPost/$1';
$route['api/v1/public/sitemap'] = 'api_v1_public/sitemap';
$route['api/v1/public/ppdb/overview'] = 'api_v1_public/ppdbOverview';
$route['api/v1/public/ppdb/register'] = 'api_v1_public/ppdbRegister';
$route['api/v1/public/ppdb/login'] = 'api_v1_public/ppdbLogin';
$route['api/v1/public/ppdb/status'] = 'api_v1_public/ppdbStatus';
$route['api/v1/public/ppdb/berkas'] = 'api_v1_public/ppdbUploadDocument';
$route['api/v1/public/ppdb/bukti-bayar'] = 'api_v1_public/ppdbUploadPayment';
$route['api/v1/public/ppdb/file'] = 'api_v1_public/ppdbFile';
$route['api/v1/public/ppdb/logout'] = 'api_v1_public/ppdbLogout';
$route['api/v1/public/ppdb/referral/login'] = 'api_v1_public/ppdbReferralLogin';
$route['api/v1/public/ppdb/referral/dashboard'] = 'api_v1_public/ppdbReferralDashboard';
$route['api/v1/public/ppdb/referral/logout'] = 'api_v1_public/ppdbReferralLogout';
$route['api/v1/public/alumni/overview'] = 'api_v1_public/alumniOverview';
$route['api/v1/public/alumni/request-otp'] = 'api_v1_public/alumniRequestOtp';
$route['api/v1/public/alumni/verify-otp'] = 'api_v1_public/alumniVerifyOtp';
$route['api/v1/public/verify-skl/(:any)'] = 'api_v1_public/verifySkl/$1';
$route['api/v1/public/verify-skl'] = 'api_v1_public/verifySkl';
$route['api/v1/public/alumni/logout'] = 'api_v1_public/alumniLogout';
$route['api/v1/public/alumni/rsvp'] = 'api_v1_public/alumniRsvp';
$route['api/v1/public/alumni/forum/post'] = 'api_v1_public/alumniCreatePost';
$route['api/v1/public/alumni/forum/comment'] = 'api_v1_public/alumniCreateComment';
$route['api/v1/public/alumni/forum/like'] = 'api_v1_public/alumniLikePost';
$route['api/v1/public/payment-webhook/(:any)'] = 'api_v1_public/paymentWebhook/$1';
$route['api/v1/public/surat/verifikasi/(:any)'] = 'api_v1_public/suratVerification/$1';
$route['api/v1/public/saas/landing'] = 'api_v1_saas_public/landing';
$route['api/v1/public/saas/leads'] = 'api_v1_saas_public/submitLead';
$route['api/v1/public/saas/partner/register'] = 'api_v1_saas_public/partnerRegister';
$route['api/v1/public/saas/partner/login'] = 'api_v1_saas_public/partnerLogin';
$route['api/v1/public/saas/partner/logout'] = 'api_v1_saas_public/partnerLogout';
$route['api/v1/public/saas/partner/dashboard'] = 'api_v1_saas_public/partnerDashboard';
$route['api/v1/public/saas/partner/leads/save'] = 'api_v1_saas_public/partnerSubmitLead';

// Modern Web REST API v1 — Batch 12: Student & Parent Portals
$route['api/v1/siswa/dashboard'] = 'api_v1_siswa/dashboard';
$route['api/v1/siswa/schedule'] = 'api_v1_siswa/schedule';
$route['api/v1/siswa/materials'] = 'api_v1_siswa/materials';
$route['api/v1/siswa/materials/detail'] = 'api_v1_siswa/materialDetail';
$route['api/v1/siswa/materials/read'] = 'api_v1_siswa/materialRead';
$route['api/v1/siswa/tasks'] = 'api_v1_siswa/tasks';
$route['api/v1/siswa/tasks/submit'] = 'api_v1_siswa/taskSubmit';
$route['api/v1/siswa/attendance'] = 'api_v1_siswa/attendance';
$route['api/v1/siswa/notes'] = 'api_v1_siswa/notes';
$route['api/v1/siswa/portfolio'] = 'api_v1_siswa/portfolio';
$route['api/v1/siswa/announcements'] = 'api_v1_siswa/announcements';
$route['api/v1/siswa/cbt/schedules'] = 'api_v1_siswa/cbtSchedules';
$route['api/v1/siswa/cbt/start'] = 'api_v1_siswa/cbtStart';
$route['api/v1/siswa/cbt/package'] = 'api_v1_siswa/cbtPackage';
$route['api/v1/siswa/cbt/autosave'] = 'api_v1_siswa/cbtAutosave';
$route['api/v1/siswa/cbt/violation'] = 'api_v1_siswa/cbtViolation';
$route['api/v1/siswa/cbt/finish'] = 'api_v1_siswa/cbtFinish';
$route['api/v1/siswa/cbt/results'] = 'api_v1_siswa/cbtResults';
$route['api/v1/siswa/cbt/explain'] = 'api_v1_siswa/cbtExplain';

$route['api/v1/orangtua/children'] = 'api_v1_orangtua/children';
$route['api/v1/orangtua/dashboard'] = 'api_v1_orangtua/dashboard';
$route['api/v1/orangtua/attendance'] = 'api_v1_orangtua/attendance';
$route['api/v1/orangtua/attendance/leave'] = 'api_v1_orangtua/leave';
$route['api/v1/orangtua/academic'] = 'api_v1_orangtua/academic';
$route['api/v1/orangtua/exams'] = 'api_v1_orangtua/exams';
$route['api/v1/orangtua/finance'] = 'api_v1_orangtua/finance';
$route['api/v1/orangtua/finance/payment'] = 'api_v1_orangtua/payment';
$route['api/v1/orangtua/finance/byog/checkout'] = 'api_v1_orangtua/byogCheckout';
$route['api/v1/orangtua/finance/receipt'] = 'api_v1_orangtua/receipt';
$route['api/v1/orangtua/discipline'] = 'api_v1_orangtua/discipline';
$route['api/v1/orangtua/announcements'] = 'api_v1_orangtua/announcements';
$route['api/v1/orangtua/services'] = 'api_v1_orangtua/services';
$route['api/v1/orangtua/services/ai'] = 'api_v1_orangtua/aiSend';
$route['api/v1/orangtua/services/escalate'] = 'api_v1_orangtua/escalate';
$route['api/v1/orangtua/services/threads'] = 'api_v1_orangtua/threads';
$route['api/v1/orangtua/services/thread'] = 'api_v1_orangtua/thread';
$route['api/v1/orangtua/services/reply'] = 'api_v1_orangtua/reply';
$route['api/v1/orangtua/services/blast-read'] = 'api_v1_orangtua/blastRead';
$route['api/v1/orangtua/consent'] = 'api_v1_orangtua/consent';
$route['api/v1/orangtua/consent/save'] = 'api_v1_orangtua/saveConsent';

// Modern Web REST API v1 — Batch 3: Presensi, KBM & WhatsApp Center
$route['api/v1/presensi/overview'] = 'api_v1_presensi/overview';
$route['api/v1/presensi/izin/review'] = 'api_v1_presensi/reviewIzin';
$route['api/v1/presensi/gate'] = 'api_v1_presensi/gate';
$route['api/v1/presensi/gate/scan'] = 'api_v1_presensi/gateScan';
$route['api/v1/presensi/gate/search'] = 'api_v1_presensi/gateSearch';
$route['api/v1/presensi/gate/cutoff'] = 'api_v1_presensi/cutoff';
$route['api/v1/presensi/izin'] = 'api_v1_presensi/izinList';
$route['api/v1/presensi/izin/save'] = 'api_v1_presensi/izinSave';
$route['api/v1/presensi/kbm/context'] = 'api_v1_presensi/kbmContext';
$route['api/v1/presensi/modul-ajar-options'] = 'api_v1_presensi/modulAjarOptions';
$route['api/v1/presensi/kbm/checkin'] = 'api_v1_presensi/kbmCheckin';
$route['api/v1/presensi/kbm/detail'] = 'api_v1_presensi/kbmDetail';
$route['api/v1/presensi/kbm/save'] = 'api_v1_presensi/kbmSave';
$route['api/v1/presensi/kbm/verify-bolos'] = 'api_v1_presensi/verifyBolos';
$route['api/v1/presensi/kbm/remind-empty'] = 'api_v1_presensi/remindEmpty';
$route['api/v1/presensi/cards'] = 'api_v1_presensi/cards';
$route['api/v1/presensi/cards/regenerate-token'] = 'api_v1_presensi/regenerateToken';
$route['api/v1/presensi/config'] = 'api_v1_presensi/config';
$route['api/v1/presensi/config/save'] = 'api_v1_presensi/configSave';
$route['api/v1/presensi/rekap'] = 'api_v1_presensi/rekap';
$route['api/v1/presensi/rekap/export'] = 'api_v1_presensi/rekapExport';
$route['api/v1/presensi/wa/overview'] = 'api_v1_presensi/waOverview';
$route['api/v1/presensi/wa/save'] = 'api_v1_presensi/waSave';
$route['api/v1/presensi/wa/status'] = 'api_v1_presensi/waStatus';
$route['api/v1/presensi/wa/action'] = 'api_v1_presensi/waAction';
$route['api/v1/presensi/wa/test'] = 'api_v1_presensi/waTest';
$route['api/v1/presensi/wa/process'] = 'api_v1_presensi/waProcess';
$route['api/v1/presensi/wa/retry'] = 'api_v1_presensi/waRetry';
$route['api/v1/safety/monitor'] = 'api_v1_safety/monitor';
$route['api/v1/safety/sos/student'] = 'api_v1_safety/studentSos';
$route['api/v1/safety/sos/staff'] = 'api_v1_safety/staffSos';
$route['api/v1/safety/locations'] = 'api_v1_safety/locations';
$route['api/v1/safety/ping'] = 'api_v1_safety/ping';
$route['api/v1/safety/ping/pending'] = 'api_v1_safety/pingPending';
$route['api/v1/safety/ping/response'] = 'api_v1_safety/pingResponse';
$route['api/v1/safety/missing-report'] = 'api_v1_safety/missingReport';
$route['api/v1/safety/tppk/report'] = 'api_v1_safety/reportTppk';
$route['api/v1/safety/tppk/list'] = 'api_v1_safety/tppkList';
$route['api/v1/safety/tppk/update'] = 'api_v1_safety/tppkUpdate';

// Modern Web REST API v1 — Batch 3: SDM & Presensi GTK
$route['api/v1/sdm/overview'] = 'api_v1_sdm/overview';
$route['api/v1/sdm/jtm'] = 'api_v1_sdm/jtmCompliance';
$route['api/v1/sdm/options'] = 'api_v1_sdm/options';
$route['api/v1/sdm/pegawai'] = 'api_v1_sdm/pegawai';
$route['api/v1/sdm/pegawai/save'] = 'api_v1_sdm/pegawaiSave';
$route['api/v1/sdm/pegawai/delete'] = 'api_v1_sdm/pegawaiDelete';
$route['api/v1/sdm/sync-guru'] = 'api_v1_sdm/syncGuru';
$route['api/v1/sdm/presensi'] = 'api_v1_sdm/presensi';
$route['api/v1/sdm/presensi/save'] = 'api_v1_sdm/presensiSave';
$route['api/v1/sdm/checkin'] = 'api_v1_sdm/checkin';
$route['api/v1/sdm/cuti'] = 'api_v1_sdm/cuti';
$route['api/v1/sdm/cuti/save'] = 'api_v1_sdm/cutiSave';
$route['api/v1/sdm/cuti/process'] = 'api_v1_sdm/cutiProcess';
$route['api/v1/sdm/substitusi'] = 'api_v1_sdm/substitusi';
$route['api/v1/sdm/substitusi/save'] = 'api_v1_sdm/substitusiSave';
$route['api/v1/sdm/substitusi/update'] = 'api_v1_sdm/substitusiUpdate';
$route['api/v1/sdm/substitusi/delete'] = 'api_v1_sdm/substitusiDelete';
$route['api/v1/sdm/pkg'] = 'api_v1_sdm/pkg';
$route['api/v1/sdm/pkg/save'] = 'api_v1_sdm/pkgSave';
$route['api/v1/sdm/pkg/delete'] = 'api_v1_sdm/pkgDelete';
$route['api/v1/sdm/rekap'] = 'api_v1_sdm/rekap';

// Modern Web REST API v1 — Batch 4: E-Learning & Penjadwalan (Modular Controllers)
$route['api/v1/jadwal/overview'] = 'api_v1_jadwal/overview';
$route['api/v1/jadwal/print-induk'] = 'api_v1_jadwal/printInduk';
$route['api/v1/jadwal/schedules'] = 'api_v1_jadwal/schedules';
$route['api/v1/jadwal/schedules/save'] = 'api_v1_jadwal/saveSlot';
$route['api/v1/jadwal/schedules/delete'] = 'api_v1_jadwal/deleteSlot';
$route['api/v1/jadwal/kbm'] = 'api_v1_jadwal/kbmConfig';
$route['api/v1/jadwal/kbm/save'] = 'api_v1_jadwal/kbmConfigSave';
$route['api/v1/jadwal/config'] = 'api_v1_jadwal/overview';
$route['api/v1/jadwal/config/save'] = 'api_v1_jadwal/configSave';
$route['api/v1/jadwal/bobot/save'] = 'api_v1_jadwal/bobotSave';
$route['api/v1/jadwal/bobot/reset'] = 'api_v1_jadwal/bobotReset';
$route['api/v1/jadwal/rules'] = 'api_v1_jadwal/rules';
$route['api/v1/jadwal/rules/save'] = 'api_v1_jadwal/ruleSave';
$route['api/v1/jadwal/rules/delete'] = 'api_v1_jadwal/ruleDelete';
$route['api/v1/jadwal/availability'] = 'api_v1_jadwal/availability';
$route['api/v1/jadwal/availability/save'] = 'api_v1_jadwal/availabilitySave';
$route['api/v1/jadwal/availability/delete'] = 'api_v1_jadwal/availabilityDelete';
$route['api/v1/jadwal/preview'] = 'api_v1_jadwal/preview';
$route['api/v1/jadwal/generate'] = 'api_v1_jadwal/generate';
$route['api/v1/jadwal/clear'] = 'api_v1_jadwal/clear';

$route['api/v1/elearning/overview'] = 'api_v1_elearning/overview';
$route['api/v1/elearning/materials'] = 'api_v1_elearning/materials';
$route['api/v1/elearning/materials/detail'] = 'api_v1_elearning/materialDetail';
$route['api/v1/elearning/materials/save'] = 'api_v1_elearning/materialSave';
$route['api/v1/elearning/materials/delete'] = 'api_v1_elearning/materialDelete';
$route['api/v1/elearning/submissions'] = 'api_v1_elearning/submissions';
$route['api/v1/elearning/grades'] = 'api_v1_elearning/grades';
$route['api/v1/elearning/grades/save'] = 'api_v1_elearning/gradeSave';
$route['api/v1/elearning/recap'] = 'api_v1_elearning/recap';
$route['api/v1/elearning/recap/export'] = 'api_v1_elearning/recapExport';
$route['api/v1/elearning/students'] = 'api_v1_elearning/students';
$route['api/v1/elearning/notes'] = 'api_v1_elearning/notes';
$route['api/v1/elearning/notes/save'] = 'api_v1_elearning/noteSave';
$route['api/v1/elearning/notes/delete'] = 'api_v1_elearning/noteDelete';
$route['api/v1/elearning/file'] = 'api_v1_elearning/file';
// Modern Web REST API v1 — Batch 6: Complete Finance (modular, transactional)
$route['api/v1/keuangan/overview'] = 'api_v1_keuangan/overview';
$route['api/v1/keuangan/verifikasi'] = 'api_v1_keuangan/verifikasi';
$route['api/v1/keuangan/options'] = 'api_v1_keuangan/options';
$route['api/v1/keuangan/byog/config'] = 'api_v1_keuangan/byogConfig';
$route['api/v1/keuangan/byog/config/save'] = 'api_v1_keuangan/byogConfigSave';
$route['api/v1/keuangan/students'] = 'api_v1_keuangan/students';
$route['api/v1/keuangan/students/card'] = 'api_v1_keuangan/studentCard';
$route['api/v1/keuangan/kasir/pay'] = 'api_v1_keuangan/pay';
$route['api/v1/keuangan/transaksi'] = 'api_v1_keuangan/transactions';
$route['api/v1/keuangan/kwitansi'] = 'api_v1_keuangan/receipt';
$route['api/v1/keuangan/transaksi/void'] = 'api_v1_keuangan/voidTransaction';
$route['api/v1/keuangan/verifikasi/pending'] = 'api_v1_keuangan/pending';
$route['api/v1/keuangan/tagihan'] = 'api_v1_keuangan/invoices';
$route['api/v1/keuangan/tagihan/generate'] = 'api_v1_keuangan/generateInvoices';
$route['api/v1/keuangan/tunggakan'] = 'api_v1_keuangan/arrears';
$route['api/v1/keuangan/tunggakan/blast'] = 'api_v1_keuangan/blastArrears';
$route['api/v1/keuangan/rekap'] = 'api_v1_keuangan/report';
$route['api/v1/keuangan/rekap/export'] = 'api_v1_keuangan/exportCsv';
$route['api/v1/keuangan/deposit'] = 'api_v1_keuangan/deposits';
$route['api/v1/keuangan/deposit/mutasi'] = 'api_v1_keuangan/depositMutations';
$route['api/v1/keuangan/deposit/mutate'] = 'api_v1_keuangan/mutateDeposit';
$route['api/v1/keuangan/master'] = 'api_v1_keuangan/master';
$route['api/v1/keuangan/master/item/save'] = 'api_v1_keuangan/saveItem';
$route['api/v1/keuangan/master/item/delete'] = 'api_v1_keuangan/deleteItem';
$route['api/v1/keuangan/master/tarif'] = 'api_v1_keuangan/tariffs';
$route['api/v1/keuangan/master/tarif/save'] = 'api_v1_keuangan/saveTariffs';
$route['api/v1/keuangan/master/metode/save'] = 'api_v1_keuangan/saveMethod';
$route['api/v1/keuangan/master/metode/delete'] = 'api_v1_keuangan/deleteMethod';
$route['api/v1/keuangan/master/keringanan/save'] = 'api_v1_keuangan/saveDiscount';
$route['api/v1/keuangan/master/keringanan/delete'] = 'api_v1_keuangan/deleteDiscount';
$route['api/v1/keuangan/config/save'] = 'api_v1_keuangan/saveConfig';
$route['api/v1/keuangan/kas-kelas'] = 'api_v1_keuangan/classCash';
$route['api/v1/keuangan/kas-kelas/mutasi'] = 'api_v1_keuangan/saveClassMutation';
$route['api/v1/keuangan/kas-kelas/delete'] = 'api_v1_keuangan/deleteClassMutation';
$route['api/v1/keuangan/bukti'] = 'api_v1_keuangan/proof';

$route['api/v1/keuangan/institusi/overview'] = 'api_v1_keuangan_institusi/overview';
$route['api/v1/keuangan/institusi/spj/calculate-tax'] = 'api_v1_keuangan_institusi/calculateTax';
$route['api/v1/keuangan/institusi/rkas/save'] = 'api_v1_keuangan_institusi/saveRkas';
$route['api/v1/keuangan/institusi/rkas/delete'] = 'api_v1_keuangan_institusi/deleteRkas';
$route['api/v1/keuangan/institusi/bku'] = 'api_v1_keuangan_institusi/bku';
$route['api/v1/keuangan/institusi/bku/save'] = 'api_v1_keuangan_institusi/saveBku';
$route['api/v1/keuangan/institusi/bku/approve'] = 'api_v1_keuangan_institusi/approveBku';
$route['api/v1/keuangan/institusi/bku/delete'] = 'api_v1_keuangan_institusi/deleteBku';
$route['api/v1/keuangan/institusi/bku/print'] = 'api_v1_keuangan_institusi/printBku';
$route['api/v1/keuangan/institusi/bku/export'] = 'api_v1_keuangan_institusi/exportBku';
$route['api/v1/keuangan/institusi/bku/bukti'] = 'api_v1_keuangan_institusi/proof';
$route['api/v1/keuangan/institusi/payroll'] = 'api_v1_keuangan_institusi/payroll';
$route['api/v1/keuangan/institusi/payroll/generate'] = 'api_v1_keuangan_institusi/generatePayroll';
$route['api/v1/keuangan/institusi/payroll/save'] = 'api_v1_keuangan_institusi/savePayroll';
$route['api/v1/keuangan/institusi/payroll/pay'] = 'api_v1_keuangan_institusi/payPayroll';
$route['api/v1/keuangan/institusi/payroll/delete'] = 'api_v1_keuangan_institusi/deletePayroll';
$route['api/v1/keuangan/institusi/payroll/slip'] = 'api_v1_keuangan_institusi/payslip';
$route['api/v1/kurikulum/overview'] = 'api_v1_kurikulum/overview';
$route['api/v1/kurikulum/options'] = 'api_v1_kurikulum/options';
$route['api/v1/kurikulum/dokumen'] = 'api_v1_kurikulum/dokumen';
$route['api/v1/kurikulum/dokumen/discovery'] = 'api_v1_kurikulum/discoverySave';
$route['api/v1/kurikulum/dokumen/meta'] = 'api_v1_kurikulum/metaSave';
$route['api/v1/kurikulum/dokumen/status'] = 'api_v1_kurikulum/statusSave';
$route['api/v1/kurikulum/dokumen/refresh-stats'] = 'api_v1_kurikulum/refreshStats';
$route['api/v1/kurikulum/dokumen/rollover'] = 'api_v1_kurikulum/rollover';
$route['api/v1/kurikulum/export-docx'] = 'api_v1_kurikulum/exportDocx';
$route['api/v1/kurikulum/bab'] = 'api_v1_kurikulum/bab';
$route['api/v1/kurikulum/bab/save'] = 'api_v1_kurikulum/babSave';
$route['api/v1/kurikulum/bab/delete'] = 'api_v1_kurikulum/babDelete';
$route['api/v1/kurikulum/bab/generate-ai'] = 'api_v1_kurikulum/babGenerateAi';
$route['api/v1/kurikulum/struktur'] = 'api_v1_kurikulum/struktur';
$route['api/v1/kurikulum/struktur/save'] = 'api_v1_kurikulum/strukturSave';
$route['api/v1/kurikulum/struktur/add'] = 'api_v1_kurikulum/strukturAdd';
$route['api/v1/kurikulum/struktur/delete'] = 'api_v1_kurikulum/strukturDelete';
$route['api/v1/kurikulum/struktur/sync'] = 'api_v1_kurikulum/strukturSync';
$route['api/v1/kurikulum/kokurikuler'] = 'api_v1_kurikulum/kokurikuler';
$route['api/v1/kurikulum/kokurikuler/save'] = 'api_v1_kurikulum/kokurikulerSave';
$route['api/v1/kurikulum/kokurikuler/delete'] = 'api_v1_kurikulum/kokurikulerDelete';
$route['api/v1/kurikulum/kalender'] = 'api_v1_kurikulum/kalender';
$route['api/v1/kurikulum/kalender/save'] = 'api_v1_kurikulum/kalenderSave';
$route['api/v1/kurikulum/kalender/delete'] = 'api_v1_kurikulum/kalenderDelete';
$route['api/v1/kurikulum/evaluasi'] = 'api_v1_kurikulum/evaluasi';
$route['api/v1/kurikulum/evaluasi/save'] = 'api_v1_kurikulum/evaluasiSave';
$route['api/v1/kurikulum/evaluasi/delete'] = 'api_v1_kurikulum/evaluasiDelete';
$route['api/v1/kurikulum/cp-bank'] = 'api_v1_kurikulum/cpBank';
$route['api/v1/kurikulum/cp-bank/save'] = 'api_v1_kurikulum/cpBankSave';
$route['api/v1/kurikulum/cp-bank/delete'] = 'api_v1_kurikulum/cpBankDelete';
$route['api/v1/kurikulum/cp-bank/to-tp'] = 'api_v1_kurikulum/cpBankToTp';
$route['api/v1/kurikulum/tp-list'] = 'api_v1_kurikulum/tpList';
$route['api/v1/kurikulum/perangkat'] = 'api_v1_kurikulum/perangkat';
$route['api/v1/kurikulum/perangkat/detail'] = 'api_v1_kurikulum/perangkatDetail';
$route['api/v1/kurikulum/perangkat/save'] = 'api_v1_kurikulum/perangkatSave';
$route['api/v1/kurikulum/perangkat/submit'] = 'api_v1_kurikulum/perangkatSubmit';
$route['api/v1/kurikulum/perangkat/verify'] = 'api_v1_kurikulum/verifyPerangkat';
$route['api/v1/kurikulum/perangkat/delete'] = 'api_v1_kurikulum/perangkatDelete';
$route['api/v1/kurikulum/perangkat/file'] = 'api_v1_kurikulum/perangkatFile';
$route['api/v1/kurikulum/perangkat/export-docx'] = 'api_v1_kurikulum/perangkatExportDocx';
$route['api/v1/kurikulum/proker'] = 'api_v1_kurikulum/proker';
$route['api/v1/kurikulum/proker/save'] = 'api_v1_kurikulum/prokerSave';
$route['api/v1/kurikulum/proker/delete'] = 'api_v1_kurikulum/prokerDelete';
$route['api/v1/kurikulum/beban-kerja'] = 'api_v1_kurikulum/bebanKerja';
$route['api/v1/kurikulum/supervisi'] = 'api_v1_kurikulum/supervisi';
$route['api/v1/kurikulum/supervisi/print'] = 'api_v1_kurikulum/supervisiPrint';
$route['api/v1/kurikulum/supervisi/save'] = 'api_v1_kurikulum/supervisiSave';
$route['api/v1/kurikulum/supervisi/delete'] = 'api_v1_kurikulum/supervisiDelete';
$route['api/v1/kurikulum/mgmp'] = 'api_v1_kurikulum/mgmp';
$route['api/v1/kurikulum/mgmp/save'] = 'api_v1_kurikulum/mgmpSave';
$route['api/v1/kurikulum/mgmp/delete'] = 'api_v1_kurikulum/mgmpDelete';
$route['api/v1/kurikulum/mgmp/export-docx'] = 'api_v1_kurikulum/mgmpExportDocx';
$route['api/v1/kurikulum/pleno'] = 'api_v1_kurikulum/pleno';
$route['api/v1/kurikulum/pleno/print'] = 'api_v1_kurikulum/plenoPrint';
$route['api/v1/kurikulum/pleno/save'] = 'api_v1_kurikulum/plenoSave';
$route['api/v1/kurikulum/pleno/delete'] = 'api_v1_kurikulum/plenoDelete';
$route['api/v1/kurikulum/skl'] = 'api_v1_kurikulum/sklList';
$route['api/v1/kurikulum/skl/issue'] = 'api_v1_kurikulum/sklIssue';
$route['api/v1/kurikulum/skl/delete'] = 'api_v1_kurikulum/sklDelete';
$route['api/v1/kurikulum/knowledge-pack'] = 'api_v1_kurikulum/knowledgePack';
$route['api/v1/kurikulum/laporan'] = 'api_v1_kurikulum/laporan';

// Modern Web REST API v1 — BK & Kedisiplinan
$route['api/v1/bk/overview'] = 'api_v1/bk_overview';
$route['api/v1/bk/catatan/save'] = 'api_v1/bk_save_catatan';
$route['api/v1/bk/catatan/delete'] = 'api_v1/bk_delete_catatan';
$route['api/v1/bk/prestasi/save'] = 'api_v1/bk_save_prestasi';
$route['api/v1/bk/prestasi/delete'] = 'api_v1/bk_delete_prestasi';
$route['api/v1/bk/ai-advisor'] = 'api_v1/bk_ai_advisor';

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
$route['api/v1/sarpras/pemeliharaan/delete'] = 'api_v1/sarpras_delete_pemeliharaan';
$route['api/v1/sarpras/proker/delete'] = 'api_v1/sarpras_delete_proker';
$route['api/v1/sarpras/print/kir'] = 'api_v1/sarpras_print_kir';
$route['api/v1/sarpras/print/ba-hapus'] = 'api_v1/sarpras_print_ba_hapus';
$route['api/v1/sarpras/print/laporan'] = 'api_v1/sarpras_print_laporan';
$route['api/v1/sarpras/proker/save'] = 'api_v1/sarpras_save_proker';
$route['api/v1/sarpras/peminjaman/save'] = 'api_v1/sarpras_save_peminjaman';
$route['api/v1/sarpras/peminjaman/delete'] = 'api_v1/sarpras_delete_peminjaman';
$route['api/v1/sarpras/usulan/save'] = 'api_v1/sarpras_save_usulan';
$route['api/v1/sarpras/usulan/delete'] = 'api_v1/sarpras_delete_usulan';
$route['api/v1/sarpras/sharing/save'] = 'api_v1/sarpras_save_sharing';
$route['api/v1/sarpras/sharing/delete'] = 'api_v1/sarpras_delete_sharing';

// Modern Web REST API v1 — Wave 2: Humas & Kemitraan (Wakil Kepala Humas)
$route['api/v1/humas/overview'] = 'api_v1/humas_overview';
$route['api/v1/humas/kemitraan/save'] = 'api_v1/humas_save_kemitraan';
$route['api/v1/humas/kemitraan/delete'] = 'api_v1/humas_delete_kemitraan';
$route['api/v1/humas/tamu/save'] = 'api_v1/humas_save_tamu';
$route['api/v1/humas/tamu/delete'] = 'api_v1/humas_delete_tamu';
$route['api/v1/humas/komite/save'] = 'api_v1/humas_save_komite';
$route['api/v1/humas/komite/delete'] = 'api_v1/humas_delete_komite';
$route['api/v1/humas/proker/save'] = 'api_v1/humas_save_proker';
$route['api/v1/humas/proker/delete'] = 'api_v1/humas_delete_proker';
$route['api/v1/humas/publikasi/save'] = 'api_v1/humas_save_publikasi';
$route['api/v1/humas/publikasi/delete'] = 'api_v1/humas_delete_publikasi';

// Modern Web REST API v1 — Batch 1B: Manajemen Akun User (Admin Only)
$route['api/v1/users/overview'] = 'api_v1_users/overview';
$route['api/v1/users/create'] = 'api_v1_users/create';
$route['api/v1/users/update'] = 'api_v1_users/update';
$route['api/v1/users/toggle-active'] = 'api_v1_users/toggleActive';
$route['api/v1/users/reset-password'] = 'api_v1_users/resetPassword';
$route['api/v1/users/delete'] = 'api_v1_users/delete';
$route['api/v1/users/unlinked'] = 'api_v1_users/unlinked';
$route['api/v1/users/student-options'] = 'api_v1_users/studentOptions';
$route['api/v1/users/generate-account'] = 'api_v1_users/generateAccount';
$route['api/v1/users/generate-accounts'] = 'api_v1_users/generateAccounts';
$route['api/v1/users/parent/save'] = 'api_v1_users/parentSave';
$route['api/v1/users/parent/link'] = 'api_v1_users/parentLink';
$route['api/v1/users/parent/unlink'] = 'api_v1_users/parentUnlink';
$route['api/v1/users/alumni/overview'] = 'api_v1_users/alumniOverview';
$route['api/v1/users/alumni/export'] = 'api_v1_users/alumniExport';
$route['api/v1/users/alumni/save'] = 'api_v1_users/alumniSave';
$route['api/v1/users/alumni/toggle-verification'] = 'api_v1_users/alumniToggleVerification';
$route['api/v1/users/alumni/toggle-status'] = 'api_v1_users/alumniToggleStatus';
$route['api/v1/users/alumni/link-siswa'] = 'api_v1_users/alumniLinkSiswa';
$route['api/v1/users/alumni/reset-access'] = 'api_v1_users/alumniResetAccess';
$route['api/v1/users/alumni/delete'] = 'api_v1_users/alumniDelete';
$route['api/v1/users/rbac'] = 'api_v1_users/rbacData';
$route['api/v1/users/rbac/role'] = 'api_v1_users/rbacSaveRole';
$route['api/v1/users/rbac/assign'] = 'api_v1_users/rbacAssign';
$route['api/v1/users/rbac/revoke'] = 'api_v1_users/rbacRevoke';

// Modern Web REST API v1 — Wave 2: Kesiswaan (Wakil Kepala Kesiswaan)
$route['api/v1/kesiswaan/overview'] = 'api_v1/kesiswaan_overview';
$route['api/v1/kesiswaan/print/proker'] = 'api_v1/kesiswaan_print_proker';
$route['api/v1/kesiswaan/print/osim'] = 'api_v1/kesiswaan_print_osim';
$route['api/v1/kesiswaan/print/mutasi'] = 'api_v1/kesiswaan_print_mutasi';
$route['api/v1/kesiswaan/print/laporan'] = 'api_v1/kesiswaan_print_laporan';
$route['api/v1/kesiswaan/prestasi/save'] = 'api_v1/kesiswaan_save_prestasi';
$route['api/v1/kesiswaan/prestasi/delete'] = 'api_v1/kesiswaan_delete_prestasi';
$route['api/v1/kesiswaan/osim/save'] = 'api_v1/kesiswaan_save_osim';
$route['api/v1/kesiswaan/osim/delete'] = 'api_v1/kesiswaan_delete_osim';
$route['api/v1/kesiswaan/layanan/save'] = 'api_v1/kesiswaan_save_layanan';
$route['api/v1/kesiswaan/layanan/delete'] = 'api_v1/kesiswaan_delete_layanan';
$route['api/v1/kesiswaan/proker/save'] = 'api_v1/kesiswaan_save_proker';
$route['api/v1/kesiswaan/proker/delete'] = 'api_v1/kesiswaan_delete_proker';
$route['api/v1/kesiswaan/matsama/save'] = 'api_v1/kesiswaan_save_matsama';
$route['api/v1/kesiswaan/matsama/delete'] = 'api_v1/kesiswaan_delete_matsama';
$route['api/v1/kesiswaan/jurnal/save'] = 'api_v1/kesiswaan_save_jurnal';
$route['api/v1/kesiswaan/jurnal/delete'] = 'api_v1/kesiswaan_delete_jurnal';
$route['api/v1/kesiswaan/tppk/save'] = 'api_v1/kesiswaan_save_tppk';
$route['api/v1/kesiswaan/tppk/delete'] = 'api_v1/kesiswaan_delete_tppk';

// Modern Web REST API v1 — Batch 14: Smart Import Dapodik/EMIS
$route['api/v1/master/import/preview'] = 'api_v1_master/smartImportPreview';
$route['api/v1/master/import/run'] = 'api_v1_master/smartImportRun';
$route['api/v1/master/import/template'] = 'api_v1_master/importTemplate';
$route['api/v1/master/guru/import'] = 'api_v1_master/guruImport';

// Modern Web REST API v1 — Batch 2: Academic Master Data (Modular Controller)
$route['api/v1/master/stats'] = 'api_v1_master/stats';
$route['api/v1/master/akademik'] = 'api_v1_master/akademik';
$route['api/v1/master/siswa'] = 'api_v1_master/siswa';
$route['api/v1/master/guru'] = 'api_v1_master/guru';
$route['api/v1/master/kelas'] = 'api_v1_master/listRecords/kelas';
$route['api/v1/master/mapel'] = 'api_v1_master/listRecords/mapel';
$route['api/v1/master/tp'] = 'api_v1_master/listRecords/tp';
$route['api/v1/master/smt'] = 'api_v1_master/listRecords/smt';
$route['api/v1/master/jurusan'] = 'api_v1_master/listRecords/jurusan';
$route['api/v1/master/ekstra'] = 'api_v1_master/listRecords/ekstra';
$route['api/v1/master/detail/guru'] = 'api_v1_master/detail/guru';
$route['api/v1/master/detail/siswa'] = 'api_v1_master/detail/siswa';
foreach (['tp', 'smt', 'jurusan', 'mapel', 'ekstra', 'kelas'] as $masterResource) {
    $route['api/v1/master/' . $masterResource . '/save'] = 'api_v1_master/saveRecord/' . $masterResource;
    $route['api/v1/master/' . $masterResource . '/delete'] = 'api_v1_master/deleteRecord/' . $masterResource;
}
$route['api/v1/master/mapel/update'] = 'api_v1_master/saveRecord/mapel';
$route['api/v1/master/tp/set-active'] = 'api_v1_master/setActive/tp';
$route['api/v1/master/smt/set-active'] = 'api_v1_master/setActive/smt';
$route['api/v1/master/kelas/members'] = 'api_v1_master/kelasMembers';
$route['api/v1/master/kelas/assign'] = 'api_v1_master/kelasAssign';
$route['api/v1/master/kelas/remove'] = 'api_v1_master/kelasRemove';
$route['api/v1/master/kelas/promote'] = 'api_v1_master/kelasPromote';
$route['api/v1/master/guru/save'] = 'api_v1_master/guruSave';
$route['api/v1/master/guru/delete'] = 'api_v1_master/guruDelete';
$route['api/v1/master/guru/jabatan/save'] = 'api_v1_master/guruJabatanSave';
$route['api/v1/master/guru/jabatan/delete'] = 'api_v1_master/guruJabatanDelete';
$route['api/v1/master/siswa/save'] = 'api_v1_master/siswaSave';
$route['api/v1/master/siswa/pindah-rombel'] = 'api_v1_master/siswaPindahRombel';
$route['api/v1/master/siswa/delete'] = 'api_v1_master/siswaDelete';
$route['api/v1/master/siswa/options'] = 'api_v1_master/siswaOptions';
$route['api/v1/master/siswa/import'] = 'api_v1_master/siswaImport';
$route['api/v1/master/siswa/export'] = 'api_v1_master/siswaExport';
$route['api/v1/master/siswa/template'] = 'api_v1_master/siswaTemplate';
$route['api/v1/master/buku-induk'] = 'api_v1_master/bukuInduk';
$route['api/v1/master/buku-induk/save'] = 'api_v1_master/bukuIndukSave';
$route['api/v1/master/buku-induk/sync'] = 'api_v1_master/bukuIndukSync';
$route['api/v1/master/standards/matrix'] = 'api_v1_master/standardsMatrix';

// Modern Web REST API v1 — PPDB Admission & Student Promotion Governance
$route['api/v1/ppdb/bootstrap-schema'] = 'api_v1_ppdb/bootstrapSchema';
$route['api/v1/ppdb/config'] = 'api_v1_ppdb/config';
$route['api/v1/ppdb/gelombang/save'] = 'api_v1_ppdb/gelombangSave';
$route['api/v1/ppdb/gelombang/toggle'] = 'api_v1_ppdb/gelombangToggle';
$route['api/v1/ppdb/gelombang/delete'] = 'api_v1_ppdb/gelombangDelete';
$route['api/v1/ppdb/jalur/save'] = 'api_v1_ppdb/jalurSave';
$route['api/v1/ppdb/jalur/toggle'] = 'api_v1_ppdb/jalurToggle';
$route['api/v1/ppdb/jalur/delete'] = 'api_v1_ppdb/jalurDelete';
$route['api/v1/ppdb/my-referral'] = 'api_v1_ppdb/myReferral';
$route['api/v1/ppdb/referrals'] = 'api_v1_ppdb/referrals';
$route['api/v1/ppdb/referrals/save'] = 'api_v1_ppdb/referralSave';
$route['api/v1/ppdb/referrals/toggle'] = 'api_v1_ppdb/referralToggle';
$route['api/v1/ppdb/referrals/prospects'] = 'api_v1_ppdb/referralProspects';
$route['api/v1/ppdb/referrals/mark-paid'] = 'api_v1_ppdb/referralMarkPaid';
$route['api/v1/ppdb/referrals/delete'] = 'api_v1_ppdb/referralDelete';
$route['api/v1/ppdb/applicants'] = 'api_v1_ppdb/applicants';
$route['api/v1/ppdb/applicants/detail'] = 'api_v1_ppdb/applicantDetail';
$route['api/v1/ppdb/payment/verify'] = 'api_v1_ppdb/verifyPayment';
$route['api/v1/ppdb/document/verify'] = 'api_v1_ppdb/verifyDocument';
$route['api/v1/ppdb/selection/decide'] = 'api_v1_ppdb/decideSelection';
$route['api/v1/ppdb/daftar-ulang/verify'] = 'api_v1_ppdb/verifyDaftarUlang';
$route['api/v1/ppdb/promotion/preview'] = 'api_v1_ppdb/promotionPreview';
$route['api/v1/ppdb/promotion/execute'] = 'api_v1_ppdb/promotionExecute';
$route['api/v1/ppdb/promotion/batch'] = 'api_v1_ppdb/promotionBatch';

// Modern Web REST API v1 — PPDB WhatsApp Automation & Autoblast
$route['api/v1/ppdb/wa/overview'] = 'api_v1_ppdb_wa/overview';
$route['api/v1/ppdb/wa/config/save'] = 'api_v1_ppdb_wa/configSave';
$route['api/v1/ppdb/wa/connection/test'] = 'api_v1_ppdb_wa/connectionTest';
$route['api/v1/ppdb/wa/templates/save'] = 'api_v1_ppdb_wa/templateSave';
$route['api/v1/ppdb/wa/templates/toggle'] = 'api_v1_ppdb_wa/templateToggle';
$route['api/v1/ppdb/wa/templates/preview'] = 'api_v1_ppdb_wa/templatePreview';
$route['api/v1/ppdb/wa/blast/preview'] = 'api_v1_ppdb_wa/blastPreview';
$route['api/v1/ppdb/wa/blast/execute'] = 'api_v1_ppdb_wa/blastExecute';
$route['api/v1/ppdb/wa/trigger/event'] = 'api_v1_ppdb_wa/triggerBatchEvent';
$route['api/v1/ppdb/wa/messages'] = 'api_v1_ppdb_wa/messages';
$route['api/v1/ppdb/wa/messages/retry'] = 'api_v1_ppdb_wa/retryMessage';
$route['api/v1/ppdb/wa/queue/process'] = 'api_v1_ppdb_wa/processQueue';
$route['api/v1/ppdb/wa/opt-out'] = 'api_v1_ppdb_wa/operatorOptOut';
$route['api/v1/public/ppdb/wa/opt-out'] = 'api_v1_ppdb_wa/publicOptOut';
$route['api/v1/public/ppdb/wa/webhook'] = 'api_v1_ppdb_wa/webhook';
$route['api/v1/public/ppdb/notifications'] = 'api_v1_ppdb_wa/publicNotifications';
$route['api/v1/public/ppdb/notifications/read'] = 'api_v1_ppdb_wa/publicNotificationsRead';
$route['api/v1/public/ppdb/preferences'] = 'api_v1_ppdb_wa/publicPreferencesSave';
$route['api/v1/public/ppdb/device/register'] = 'api_v1_ppdb_wa/publicDeviceRegister';
$route['api/v1/public/ppdb/device/unregister'] = 'api_v1_ppdb_wa/publicDeviceUnregister';

// Authenticated Parent App & Parent Portal — Admission Tracking & FCM Token Lifecycle
$route['api/v1/orangtua/admission/list'] = 'api_v1_orangtua/admissionList';
$route['api/v1/orangtua/admission/detail'] = 'api_v1_orangtua/admissionDetail';
$route['api/v1/orangtua/admission/notifications'] = 'api_v1_orangtua/admissionNotifications';
$route['api/v1/orangtua/admission/notifications/read'] = 'api_v1_orangtua/admissionNotificationsRead';
$route['api/v1/orangtua/admission/preferences'] = 'api_v1_orangtua/admissionPreferencesSave';
$route['api/v1/mobile/token/refresh'] = 'api_v1_mobile/refreshToken';
$route['api/v1/mobile/token/unregister'] = 'api_v1_mobile/unregisterToken';

// Modern Web REST API v1 — Batch 7: Complete CBT (modular Admin/Guru/Proktor)
// Fase 6 endpoints remain byte-for-byte compatible at the route level.
$route['api/v1/cbt/overview'] = 'api_v1_cbt/overview';
$route['api/v1/cbt/options'] = 'api_v1_cbt/options';
$route['api/v1/cbt/tp-options'] = 'api_v1_cbt/tpOptions';
$route['api/v1/cbt/token'] = 'api_v1_cbt/token';
$route['api/v1/cbt/token/refresh'] = 'api_v1_cbt/refreshToken';
$route['api/v1/cbt/token/settings'] = 'api_v1_cbt/saveTokenSettings';
foreach (['jenis', 'ruang', 'sesi'] as $cbtMaster) {
    $route['api/v1/cbt/master/' . $cbtMaster . '/save'] = 'api_v1_cbt/saveMaster/' . $cbtMaster;
    $route['api/v1/cbt/master/' . $cbtMaster . '/delete'] = 'api_v1_cbt/deleteMaster/' . $cbtMaster;
}
$route['api/v1/cbt/participants'] = 'api_v1_cbt/participants';
$route['api/v1/cbt/participants/number'] = 'api_v1_cbt/saveParticipantNumber';
$route['api/v1/cbt/participants/generate-numbers'] = 'api_v1_cbt/generateParticipantNumbers';
$route['api/v1/cbt/placements'] = 'api_v1_cbt/saveSessionStudent';
$route['api/v1/cbt/placements/generate'] = 'api_v1_cbt/generateSessionStudents';
$route['api/v1/cbt/proctors'] = 'api_v1_cbt/proctors';
$route['api/v1/cbt/proctors/save'] = 'api_v1_cbt/saveProctor';
$route['api/v1/cbt/proctors/delete'] = 'api_v1_cbt/deleteProctor';
$route['api/v1/cbt/banks'] = 'api_v1_cbt/banks';
$route['api/v1/cbt/banks/save'] = 'api_v1_cbt/saveBank';
$route['api/v1/cbt/banks/delete'] = 'api_v1_cbt/deleteBank';
$route['api/v1/cbt/questions'] = 'api_v1_cbt/questions';
$route['api/v1/cbt/questions/save'] = 'api_v1_cbt/saveQuestion';
$route['api/v1/cbt/questions/delete'] = 'api_v1_cbt/deleteQuestion';
$route['api/v1/cbt/questions/import'] = 'api_v1_cbt/importQuestions';
$route['api/v1/cbt/questions/export'] = 'api_v1_cbt/exportQuestions';
$route['api/v1/cbt/media'] = 'api_v1_cbt/media';
$route['api/v1/cbt/schedules'] = 'api_v1_cbt/schedules';
$route['api/v1/cbt/schedules/save'] = 'api_v1_cbt/saveSchedule';
$route['api/v1/cbt/schedules/status'] = 'api_v1_cbt/setScheduleStatus';
$route['api/v1/cbt/schedules/delete'] = 'api_v1_cbt/deleteSchedule';
$route['api/v1/cbt/schedules/detail'] = 'api_v1_cbt/scheduleDetail';
$route['api/v1/cbt/packages/progress'] = 'api_v1_cbt/packageProgress';
$route['api/v1/cbt/packages/pre-generate'] = 'api_v1_cbt/preGenerate';
$route['api/v1/cbt/execution/status'] = 'api_v1_cbt_pelaksanaan/status';
$route['api/v1/cbt/execution/participant'] = 'api_v1_cbt_pelaksanaan/participantDetail';
$route['api/v1/cbt/proktor/action'] = 'api_v1_cbt_pelaksanaan/proktorAction';
$route['api/v1/cbt/correction/save'] = 'api_v1_cbt_pelaksanaan/correctEssay';
$route['api/v1/cbt/correction/ai-draft'] = 'api_v1_cbt_pelaksanaan/draftAiEssay';
$route['api/v1/cbt/results'] = 'api_v1_cbt_pelaksanaan/hasil';
$route['api/v1/cbt/results/export'] = 'api_v1_cbt_pelaksanaan/exportHasil';
$route['api/v1/cbt/analysis'] = 'api_v1_cbt_pelaksanaan/analysis';
$route['api/v1/cbt/rekap'] = 'api_v1_cbt_pelaksanaan/rekap';
$route['api/v1/cbt/rekap/generate'] = 'api_v1_cbt_pelaksanaan/generateRekap';
$route['api/v1/cbt/print'] = 'api_v1_cbt_pelaksanaan/printData';
// Modern Web REST API v1 — Batch 8: Complete Rapor, Wali Class, K-2013, RDM & Print
$route['api/v1/rapor/overview'] = 'api_v1_rapor/overview';
$route['api/v1/rapor/options'] = 'api_v1_rapor/options';
$route['api/v1/rapor/settings'] = 'api_v1_rapor/settings';
$route['api/v1/rapor/settings/save'] = 'api_v1_rapor/saveSettings';
$route['api/v1/rapor/lock'] = 'api_v1_rapor/lock';
$route['api/v1/rapor/unlock-requests'] = 'api_v1_rapor/unlockRequests';
$route['api/v1/rapor/unlock-requests/create'] = 'api_v1_rapor/createUnlockRequest';
$route['api/v1/rapor/unlock-requests/review'] = 'api_v1_rapor/reviewUnlockRequest';
$route['api/v1/rapor/kktp'] = 'api_v1_rapor/kktp';
$route['api/v1/rapor/atp-options'] = 'api_v1_rapor/atpOptions';
$route['api/v1/rapor/remedial'] = 'api_v1_rapor/remedialList';
$route['api/v1/rapor/remedial/save'] = 'api_v1_rapor/saveRemedial';
$route['api/v1/rapor/tp/save'] = 'api_v1_rapor/saveTp';
$route['api/v1/rapor/tp/delete'] = 'api_v1_rapor/deleteTp';
$route['api/v1/rapor/nilai/grid'] = 'api_v1_rapor/nilaiGrid';
$route['api/v1/rapor/nilai/save'] = 'api_v1_rapor/saveNilai';
$route['api/v1/rapor/matrikulasi/save'] = 'api_v1_rapor/saveMatrikulasi';
$route['api/v1/rapor/projek'] = 'api_v1_rapor/projek';
$route['api/v1/rapor/projek/save'] = 'api_v1_rapor/saveProject';
$route['api/v1/rapor/projek/delete'] = 'api_v1_rapor/deleteProject';
$route['api/v1/rapor/projek/grid'] = 'api_v1_rapor/p5Grid';
$route['api/v1/rapor/projek/nilai'] = 'api_v1_rapor/saveP5Nilai';
$route['api/v1/rapor/wali/grid'] = 'api_v1_rapor/waliGrid';
$route['api/v1/rapor/wali/save'] = 'api_v1_rapor/saveWali';
$route['api/v1/rapor/wali/kehadiran/sync'] = 'api_v1_rapor/syncAttendance';
$route['api/v1/rapor/k13/grid'] = 'api_v1_rapor/k13Grid';
$route['api/v1/rapor/k13/nilai'] = 'api_v1_rapor/saveK13Nilai';
$route['api/v1/rapor/k13/kikd'] = 'api_v1_rapor/saveKikd';
$route['api/v1/rapor/k13/kikd/delete'] = 'api_v1_rapor/deleteKikd';
$route['api/v1/rapor/print/report'] = 'api_v1_rapor_cetak/report';
$route['api/v1/rapor/print/report-class'] = 'api_v1_rapor_cetak/reportClass';
$route['api/v1/rapor/print/leger'] = 'api_v1_rapor_cetak/leger';
$route['api/v1/rapor/export/rdm'] = 'api_v1_rapor_cetak/exportRdm';

// Messenger API — MVP Tahap 2: Direct Message Wali Kelas ↔ Orang Tua
$route['api/v1/messenger/rooms'] = 'api_v1_messenger/rooms';
$route['api/v1/messenger/rooms/(:num)/messages/send'] = 'api_v1_messenger/sendRoomMessage/$1';
$route['api/v1/messenger/rooms/(:num)/messages'] = 'api_v1_messenger/roomMessages/$1';
$route['api/v1/messenger/rooms/(:num)/read'] = 'api_v1_messenger/readRoom/$1';
$route['api/v1/messenger/sync-rooms']['post'] = 'api_v1_messenger/syncRooms';
$route['api/v1/messenger/archive-year']['post'] = 'api_v1_messenger/archiveYear';
// Messenger API — Tahap 4: Preferensi Individual
$route['api/v1/messenger/preferences']['GET'] = 'Api_v1_messenger/getPreferences';
$route['api/v1/messenger/preferences']['POST'] = 'Api_v1_messenger/savePreferences';

// WF-06: Android App Factory — Tenant Branding & Package Generation
$route['api/v1/saasowner/tenants/(:any)/android-build/status'] = 'Api_v1_saasowner/androidBuildStatus/$1';
$route['api/v1/saasowner/tenants/(:any)/android-build/retry'] = 'Api_v1_saasowner/retryAndroidBuild/$1';
$route['api/v1/saasowner/tenants/(:any)/android-build/download'] = 'Api_v1_saasowner/androidBuildDownload/$1';
$route['api/v1/saasowner/tenants/(:any)/android-build'] = 'Api_v1_saasowner/triggerAndroidBuild/$1';
$route['api/v1/public/android/build-callback'] = 'Api_v1_public/androidBuildCallback';

// Messenger Tahap 5 — Owner CRM Panel
$route['api/v1/saasowner/crm/moments']['GET']       = 'Api_v1_saasowner/crmMoments';
$route['api/v1/saasowner/crm/actions']['POST']      = 'Api_v1_saasowner/crmActions';
$route['api/v1/saasowner/crm/history/(:num)']['GET'] = 'Api_v1_saasowner/crmHistory/$1';

// RYU AI Companion — Fondasi
$route['api/v1/ai/ryu/chat']['POST']                       = 'Api_v1_ai/ryuChat';
$route['api/v1/ai/ryu/quota']['GET']                       = 'Api_v1_ai/ryuQuota';
$route['api/v1/ai/ryu/greeting']                           = 'Api_v1_ai/ryuGreeting';
$route['api/v1/saasowner/ai/quota/topup']['POST']          = 'Api_v1_saasowner/aiQuotaTopup';
$route['api/v1/saasowner/ai/quota/(:num)']['GET']          = 'Api_v1_saasowner/aiQuotaByTenant/$1';

$route['404_override'] = 'auth';

$route['translate_uri_dashes'] = FALSE;
