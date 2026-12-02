<?php

/**
 * Siftly configuration.
 *
 * These are safe local defaults for a stock XAMPP install (user "root", empty password).
 * Nothing in here is a real secret. To change a value on your machine without editing
 * this file, copy config.example.php to config.local.php: any key set there wins.
 */

$config = [
    'app' => [
        'name'  => 'Siftly',
        // 'local' shows a little more detail in the log; errors never reach the browser either way.
        'env'   => 'local',
        // 'auto' follows the MySQL server's clock so seeded "2 hours ago" dates line up.
        // Or set a name such as 'America/New_York'.
        'timezone' => 'auto',
        // Where logs and the generated encryption key live. Must be writable by PHP.
        'storage_path' => dirname(__DIR__) . '/storage',
        // Shows the Demo panel in the top bar (set level, mood, weather; replay animations).
        // It only ever changes the signed-in user's own data. Set to false to hide it.
        'demo_tools' => true,
    ],
    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'name'     => 'siftly',
        'user'     => 'root',
        'password' => '',
        'charset'  => 'utf8mb4',
    ],
    'security' => [
        // Failed logins allowed per email + IP inside the window before we make people wait.
        'login_max_attempts'   => 5,
        'login_window_minutes' => 15,
        // Optional: a 64-character hex key for encrypting IMAP app passwords.
        // Leave empty and Siftly generates one into storage/app.key on first use.
        'app_key' => '',
    ],
    'uploads' => [
        'max_bytes' => 2 * 1024 * 1024, // 2 MB is plenty for a CSV or a single .eml
    ],
    'imap' => [
        'fetch_limit' => 100,
    ],
];

$localFile = __DIR__ . '/config.local.php';
if (is_file($localFile)) {
    $local = require $localFile;
    if (is_array($local)) {
        $config = array_replace_recursive($config, $local);
    }
}

return $config;
