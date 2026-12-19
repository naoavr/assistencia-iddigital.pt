<?php
declare(strict_types=1);

define('APP', true);
require __DIR__ . '/config.php';

date_default_timezone_set(TZ);
ini_set('display_errors', '0');
error_reporting(E_ALL);

foreach ([DIR_DADOS, DIR_DADOS . '/sessoes'] as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0700, true);
    }
}

ini_set('session.gc_probability', '1');
ini_set('session.gc_divisor', '100');
ini_set('session.gc_maxlifetime', '28800');
ini_set('session.use_strict_mode', '1');

session_name('iddsup');
session_save_path(DIR_DADOS . '/sessoes');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => true,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

require __DIR__ . '/db.php';
require __DIR__ . '/funcoes.php';
require __DIR__ . '/meshctrl.php';
require __DIR__ . '/layout.php';
