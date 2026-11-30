<?php

declare(strict_types=1);

namespace Siftly\Core;

use RuntimeException;

/**
 * An error we expect and can explain to the user (404, 403, 419...).
 * The message is written for humans and is safe to show on the error page.
 */
final class HttpException extends RuntimeException
{
    public function __construct(private int $status, string $message)
    {
        parent::__construct($message, $status);
    }

    public function status(): int
    {
        return $this->status;
    }

    public static function notFound(string $what = 'page'): self
    {
        return new self(404, "That $what doesn't exist.");
    }

    public static function forbidden(): self
    {
        return new self(403, "That belongs to another account.");
    }
}
