<?php

declare(strict_types=1);

namespace Siftly\Core;

/**
 * Router: maps ?page=...&action=... to a controller method.
 *
 * Each controller lists its actions and the HTTP method each one accepts in an ACTIONS
 * constant, so a GET can never trigger a POST-only action, and every POST passes the
 * CSRF check here, in one place, before any controller code runs.
 */
final class Router
{
    /** @param array<string, array{0: class-string, 1: string}> $pages page => [controller, access] */
    public function __construct(private array $pages)
    {
    }

    public function dispatch(string $page, string $action): void
    {
        if (!isset($this->pages[$page])) {
            throw HttpException::notFound('page');
        }
        [$controllerClass, $access] = $this->pages[$page];

        // Access first: guests are sent to login, users to their dashboard.
        match ($access) {
            'guest' => Auth::check() ? redirect(url('dashboard')) : null,
            'auth' => Auth::requireLogin(),
            'admin' => Auth::requireAdmin(),
            default => null,
        };

        $actions = $controllerClass::ACTIONS;
        if (!isset($actions[$action])) {
            throw HttpException::notFound('page');
        }

        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $allowed = $actions[$action];
        if ($allowed === 'POST' && $method !== 'POST') {
            throw new HttpException(405, 'That button only works from a form. Head back and use it there.');
        }
        if ($allowed === 'GET' && $method !== 'GET') {
            throw new HttpException(405, "That page can't receive a form. Head back and try again.");
        }
        if ($method === 'POST') {
            Csrf::verify();
        }

        (new $controllerClass())->$action();
    }
}
