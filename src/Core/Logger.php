<?php

declare(strict_types=1);

namespace Siftly\Core;

// one line per event in storage/logs/siftly.log. real error details go here, never to the browser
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
            // no newlines, so one event is one line and nobody can fake extra entries
            str_replace(["\r", "\n"], ' ', $message),
            $context ? ' ' . json_encode($context, JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR) : ''
        );
        // @ so a read-only log folder doesn't turn one error into two
        @file_put_contents($dir . '/siftly.log', $line, FILE_APPEND | LOCK_EX);
    }
}
