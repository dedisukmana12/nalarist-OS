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

$route['404_override'] = 'auth';

$route['translate_uri_dashes'] = FALSE;
