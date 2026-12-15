<?php

declare(strict_types=1);

namespace Siftly\Core;

use RuntimeException;

// an error we saw coming (404, 403, 419...). the message is written for people and safe to show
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
