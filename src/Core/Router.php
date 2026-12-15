<?php

declare(strict_types=1);

namespace Siftly\Core;

// turns ?page=...&action=... into a controller call. each controller lists its actions and the
// http method each one takes (ACTIONS), so a GET can't trigger a POST-only action. the csrf
// check happens here, once, before any controller code runs
final class Router
{
    // page => [controller class, who can open it]
    public function __construct(private array $pages)
    {
    }

    public function dispatch(string $page, string $action): void
    {
        if (!isset($this->pages[$page])) {
            throw HttpException::notFound('page');
        }
        [$controllerClass, $access] = $this->pages[$page];

        // access first: guests go to sign in, signed-in users get bounced to their dashboard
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
            throw new HttpException(405, 'That action needs a form submission.');
        }
        if ($allowed === 'GET' && $method !== 'GET') {
            throw new HttpException(405, "That page doesn't accept form submissions.");
        }
        if ($method === 'POST') {
            Csrf::verify();
        }

        (new $controllerClass())->$action();
    }
}
