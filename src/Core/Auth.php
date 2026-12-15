<?php

declare(strict_types=1);

namespace Siftly\Core;

use Siftly\Repositories\UserRepository;

// sign in/out, who's signed in, and the access checks controllers use.
// also slows down repeated failed sign-ins.
final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    // same message for "no such email" and "wrong password", so nobody can use the
    // form to find out who has an account. returns null when it works
    public static function attempt(string $email, string $password): ?string
    {
        $users = new UserRepository();
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $email = strtolower(trim($email));

        $max = (int) config('security.login_max_attempts', 5);
        $window = (int) config('security.login_window_minutes', 15);
        if ($users->recentFailedLogins($email, $ip, $window) >= $max) {
            return "Too many tries. Try again in $window minutes.";
        }

        $user = $users->findByEmail($email);
        // check a dummy hash anyway so a missing email takes as long as a wrong password
        $hash = $user['password_hash'] ?? '$2y$10$NImGNvQhGKHAkB5BBCAMsO980o914Eabyi7xoZeOPiG6.PwYT6x12';
        $valid = password_verify($password, $hash) && $user !== null;

        if (!$valid || (int) $user['is_active'] !== 1) {
            $users->recordLogin($email, $ip, false);
            return $valid
                ? 'This account is switched off.'
                : "That email and password don't match.";
        }

        $users->recordLogin($email, $ip, true);

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $users->updatePassword((int) $user['id'], $password);
        }

        self::login($user);
        return null;
    }

    public static function login(array $user): void
    {
        Session::regenerate();
        Session::set('user_id', (int) $user['id']);
        Session::set('_csrf', bin2hex(random_bytes(32)));
        (new UserRepository())->touchLastLogin((int) $user['id']);
        self::$loaded = false;
    }

    public static function logout(): void
    {
        Session::destroy();
        Session::start();
        Session::regenerate();
        self::$user = null;
        self::$loaded = true;
    }

    // reloaded from the db on every request, so switching someone off kicks them out on their next click
    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = Session::get('user_id');
            self::$user = null;
            if (is_int($id)) {
                $user = (new UserRepository())->find($id);
                if ($user !== null && (int) $user['is_active'] === 1) {
                    self::$user = $user;
                } else {
                    Session::forget('user_id');
                }
            }
        }
        return self::$user;
    }

    public static function id(): int
    {
        return (int) (self::user()['id'] ?? 0);
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? '') === 'admin';
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            // only remember deep links. landing on the home page doesn't need a "sign in" nag
            if (isset($_GET['page']) && !is_post()) {
                flash('info', 'Sign in to continue.');
                Session::set('_intended', $_SERVER['REQUEST_URI'] ?? url());
            }
            redirect(url('login'));
        }
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!self::isAdmin()) {
            throw new HttpException(403, 'Only admins can open that page.');
        }
    }
}
