<?php

declare(strict_types=1);

namespace Siftly\Core;

// one random token per session, checked on every post. other sites can't read it,
// so they can't fake a form submission
final class Csrf
{
    public static function token(): string
    {
        $token = Session::get('_csrf');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            Session::set('_csrf', $token);
        }
        return $token;
    }

    // the router calls this on every post
    public static function verify(): void
    {
        $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!is_string($sent) || !hash_equals(self::token(), $sent)) {
            throw new HttpException(419, 'This form expired. Refresh the page and try again.');
        }
    }
}
