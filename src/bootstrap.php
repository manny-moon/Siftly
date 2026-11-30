<?php

/**
 * Bootstrap: loads config, registers the class autoloader, starts the error handler
 * and the session. Every request goes through index.php, which requires this file first.
 */

declare(strict_types=1);

use Siftly\Core\ErrorHandler;
use Siftly\Core\Session;

define('SIFTLY_ROOT', dirname(__DIR__));

// A tiny PSR-4 style autoloader: Siftly\Core\Auth lives in src/Core/Auth.php.
// We don't use Composer because the instructor's machine must run the ZIP as-is.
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

// With 'auto', Database::connection() lines PHP's clock up with MySQL's on first connect.
if ($config['app']['timezone'] !== 'auto') {
    date_default_timezone_set($config['app']['timezone']);
}

// Errors go to our log file, never to the page.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
ErrorHandler::register($config['app']['storage_path'] . '/logs');

Session::start();
