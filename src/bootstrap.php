<?php

// config, autoloader, error handling, session. index.php loads this first on every request

declare(strict_types=1);

use Siftly\Core\ErrorHandler;
use Siftly\Core\Session;

define('SIFTLY_ROOT', dirname(__DIR__));

// tiny autoloader: Siftly\Core\Auth lives in src/Core/Auth.php.
// no composer, the zip has to run as-is on the instructor's machine
spl_autoload_register(function (string $class): void {
    $prefix = 'Siftly\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require __DIR__ . '/helpers.php';

$config = require SIFTLY_ROOT . '/config/config.php';
config_store($config);

// in auto mode Database::connection() syncs php's clock to mysql on first connect
if ($config['app']['timezone'] !== 'auto') {
    date_default_timezone_set($config['app']['timezone']);
}

// errors go to our log, never the page
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
ErrorHandler::register($config['app']['storage_path'] . '/logs');

// browser-side protection. the csp only allows our own scripts, styles, fonts and images,
// so even if something slipped past e(), an injected <script> wouldn't run
if (!headers_sent()) {
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; "
        . "img-src 'self' data:; font-src 'self'; connect-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
}

Session::start();
