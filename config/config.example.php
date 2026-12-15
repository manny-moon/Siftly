<?php

// copy this to config/config.local.php and change only what's different on your machine.
// config.local.php is git-ignored, so passwords in there never get committed

return [
    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'name'     => 'siftly',
        'user'     => 'root',
        'password' => '',
    ],
    'app' => [
        'timezone' => 'auto',
    ],
    'security' => [
        // 64 hex characters, e.g. php -r "echo bin2hex(random_bytes(32));"
        'app_key' => '',
    ],
];
