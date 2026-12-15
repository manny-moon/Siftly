<?php

declare(strict_types=1);

namespace Siftly\Core;

use PDO;

// one shared pdo connection per request. real prepared statements, and every error throws
final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $db = config('db');
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $db['host'],
                (int) $db['port'],
                $db['name'],
                $db['charset']
            );
            self::$pdo = new PDO($dsn, $db['user'], $db['password'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // off means mysql handles the parameters, not php string escaping
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            self::syncClocks(self::$pdo);
        }
        return self::$pdo;
    }

    // php's date() and mysql's NOW() have to agree or "3 hours ago" shows up as "8 hours ago".
    // in auto mode php follows mysql, otherwise mysql follows the configured zone
    private static function syncClocks(PDO $pdo): void
    {
        if (config('app.timezone') === 'auto') {
            $minutes = (int) $pdo->query('SELECT TIMESTAMPDIFF(MINUTE, UTC_TIMESTAMP(), NOW())')->fetchColumn();
            // round to the nearest 15 min so the query's own few ms don't matter
            $minutes = (int) (round($minutes / 15) * 15);
            if ($minutes % 60 === 0) {
                // yes the sign is backwards, Etc/GMT+5 really means UTC-5
                $hours = intdiv($minutes, 60);
                date_default_timezone_set($hours === 0 ? 'UTC' : 'Etc/GMT' . ($hours > 0 ? '-' : '+') . abs($hours));
                return;
            }
        }
        $offset = date('P'); // like +05:30
        if (preg_match('/^[+-]\d{2}:\d{2}$/', $offset)) {
            $pdo->prepare('SET time_zone = ?')->execute([$offset]);
        }
    }
}
