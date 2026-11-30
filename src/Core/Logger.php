<?php

declare(strict_types=1);

namespace Siftly\Core;

/**
 * Logger: appends one line per event to storage/logs/siftly.log.
 * The log is where real error details go, so the browser only ever sees a friendly message.
 */
final class Logger
{
    private static string $dir = '';

    public static function setDirectory(string $dir): void
    {
        self::$dir = $dir;
    }

    public static function error(string $message, array $context = []): void
    {
        self::write('ERROR', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::write('WARNING', $message, $context);
    }

    public static function info(string $message, array $context = []): void
    {
        self::write('INFO', $message, $context);
    }

    private static function write(string $level, string $message, array $context): void
    {
        $dir = self::$dir !== '' ? self::$dir : SIFTLY_ROOT . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $line = sprintf(
            "[%s] %s: %s%s\n",
            date('Y-m-d H:i:s'),
            $level,
            // Strip newlines so one event stays on one line and nobody can forge log entries.
            str_replace(["\r", "\n"], ' ', $message),
            $context ? ' ' . json_encode($context, JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR) : ''
        );
        // @ because a read-only folder must never turn a logged error into a second, visible one.
        @file_put_contents($dir . '/siftly.log', $line, FILE_APPEND | LOCK_EX);
    }
}
