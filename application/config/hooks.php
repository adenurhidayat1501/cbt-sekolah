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
$hook['post_controller_constructor'] = array(
    'class'    => 'Security_guard',
    'function' => 'inspect',
    'filename' => 'Security_guard.php',
    'filepath' => 'hooks'
);

/* Dinonaktifkan agar tidak membebani I/O saat ujian massal:
$hook['post_controller'] = array(
    'class'    => 'Db_log',
    'function' => 'logQueries',
    'filename' => 'Db_log.php',
    'filepath' => 'hooks'
);
*/