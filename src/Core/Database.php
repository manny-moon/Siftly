<?php

declare(strict_types=1);

namespace Siftly\Core;

use PDO;

/**
 * Database: creates one shared PDO connection per request.
 * Real prepared statements (emulation off) and exceptions on every error.
 */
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
                // Off means the database server does the escaping, not PHP string tricks.
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            self::syncClocks(self::$pdo);
        }
        return self::$pdo;
    }

    /**
     * PHP's date() and MySQL's NOW() must agree, or "3 hours ago" turns into "8 hours ago".
     * In 'auto' mode PHP follows the MySQL server; otherwise MySQL follows the configured zone.
     */
    private static function syncClocks(PDO $pdo): void
    {
        if (config('app.timezone') === 'auto') {
            $minutes = (int) $pdo->query('SELECT TIMESTAMPDIFF(MINUTE, UTC_TIMESTAMP(), NOW())')->fetchColumn();
            // Round to the nearest quarter hour to absorb the second the query took.
            $minutes = (int) (round($minutes / 15) * 15);
            if ($minutes % 60 === 0) {
                // Etc/GMT names have the sign flipped on purpose: Etc/GMT+5 means UTC-5.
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
