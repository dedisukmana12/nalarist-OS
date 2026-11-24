<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------------
| Hooks
| -------------------------------------------------------------------------
| This file lets you define "hooks" to extend CI without hacking the core
| files.  Please see the user guide for info:
|
|	https://codeigniter.com/user_guide/general/hooks.html
|
*/
// Hook logQueries dinonaktifkan untuk performa produksi.
// Aktifkan kembali hanya saat debugging di lokal.
// $hook['post_controller'] = array(
//     'class'    => 'Db_log',
//     'function' => 'logQueries',
//     'filename' => 'Db_log.php',
//     'filepath' => 'hooks'
// );