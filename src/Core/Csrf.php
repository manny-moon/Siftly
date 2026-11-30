<?php

declare(strict_types=1);

namespace Siftly\Core;

/**
 * CSRF protection: one random token per session, sent with every POST form
 * and checked before any state change. Another site can't read the token, so it can't forge posts.
 */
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

    /** Throws when the posted token is missing or wrong. Called by the front controller on every POST. */
    public static function verify(): void
    {
        $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!is_string($sent) || !hash_equals(self::token(), $sent)) {
            throw new HttpException(419, 'Your session expired or the form was stale. Go back, refresh, and try again.');
        }
    }
}
