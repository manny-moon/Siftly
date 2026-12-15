<?php

// safe defaults for a stock xampp install (user root, empty password). nothing in here is a
// real secret. to change something on your machine, copy config.example.php to
// config.local.php, anything set there wins

$config = [
    'app' => [
        'name'  => 'Siftly',
        // 'local' logs a bit more detail. errors never reach the browser either way
        'env'   => 'local',
        // 'auto' follows the mysql server's clock so "2 hours ago" lines up.
        // or set a name like 'America/New_York'
        'timezone' => 'auto',
        // logs and the generated encryption key go here, php has to be able to write to it
        'storage_path' => dirname(__DIR__) . '/storage',
        // shows the demo panel in the top bar (level, mood, weather, animations, sample data).
        // it only touches the signed-in user's own data. false hides it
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
        // failed sign-ins per email + ip inside the window before people have to wait
        'login_max_attempts'   => 5,
        'login_window_minutes' => 15,
        // optional 64-character hex key for encrypting imap app passwords.
        // leave it empty and one gets generated into storage/app.key on first use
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
