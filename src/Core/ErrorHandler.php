<?php

declare(strict_types=1);

namespace Siftly\Core;

use ErrorException;
use PDOException;
use Throwable;

/**
 * Global error handling: turns PHP warnings into exceptions, logs every unexpected
 * failure with full detail, and shows the user a friendly page with no internals.
 */
final class ErrorHandler
{
    public static function register(string $logDir): void
    {
        Logger::setDirectory($logDir);

        set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false; // silenced with @, respect that
            }
            throw new ErrorException($message, 0, $severity, $file, $line);
        });

        set_exception_handler([self::class, 'handle']);

        // Fatal errors skip the exception handler, so catch them on the way out.
        register_shutdown_function(function (): void {
            $error = error_get_last();
            if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                self::handle(new ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line']));
            }
        });
    }

    public static function handle(Throwable $e): void
    {
        if ($e instanceof HttpException) {
            $status = $e->status();
            $message = $e->getMessage();
            if ($status >= 500) {
                Logger::error($message);
            }
        } else {
            $status = 500;
            $message = $e instanceof PDOException
                ? "The sand database isn't answering. Check that MySQL is running and the siftly database was imported."
                : 'Something slipped through the sieve on our side. It has been logged, so try again in a moment.';
            Logger::error(get_class($e) . ': ' . $e->getMessage(), [
                'file' => $e->getFile() . ':' . $e->getLine(),
                'url'  => $_SERVER['REQUEST_URI'] ?? '',
                'trace' => config('app.env') === 'local' ? $e->getTraceAsString() : null,
            ]);
        }

        self::render($status, $message);
    }

    public static function render(int $status, string $message): void
    {
        // Throw away any half-rendered page so the error page isn't glued onto it.
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        if (!headers_sent()) {
            http_response_code($status);
        }

        if (function_exists('wants_json') && wants_json()) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode(['ok' => false, 'error' => $message]);
            return;
        }

        $title = match ($status) {
            403 => 'Not your sand',
            404 => 'Lost in the dunes',
            419 => 'That form went stale',
            429 => 'Easy, tiger',
            default => 'A grain in the gears',
        };
        require SIFTLY_ROOT . '/views/errors/error.php';
    }
}
