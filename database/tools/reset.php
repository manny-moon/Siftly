<?php

// resets the db to a fresh install: php database/tools/reset.php
// re-imports database/siftly.sql using the settings in config/

declare(strict_types=1);

define('SIFTLY_ROOT', dirname(__DIR__, 2));
$config = require SIFTLY_ROOT . '/config/config.php';
if (is_file(SIFTLY_ROOT . '/config/config.local.php')) {
    $config = array_replace_recursive($config, require SIFTLY_ROOT . '/config/config.local.php');
}
$db = $config['db'];

// connect without a db name, siftly.sql creates the database itself
$pdo = new PDO(sprintf('mysql:host=%s;port=%d;charset=%s', $db['host'], (int) $db['port'], $db['charset']), $db['user'], $db['password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES => true, // lets exec() run the whole SQL file at once
]);
$pdo->exec((string) file_get_contents(SIFTLY_ROOT . '/database/siftly.sql'));
echo "Database reset.\n";
