<?php

declare(strict_types=1);

namespace Siftly\Core;

use Siftly\Repositories\UserRepository;

/**
 * Auth: logging in and out, who the current user is, and the access checks
 * controllers call (requireLogin, requireAdmin). Includes basic login throttling.
 */
final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    /**
     * Try to log in. Returns null on success or a message to show on failure.
     * The message is the same for "no such email" and "wrong password" so attackers
     * can't use the form to discover which emails have accounts.
     */
    public static function attempt(string $email, string $password): ?string
    {
        $users = new UserRepository();
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $email = strtolower(trim($email));

        $max = (int) config('security.login_max_attempts', 5);
        $window = (int) config('security.login_window_minutes', 15);
        if ($users->recentFailedLogins($email, $ip, $window) >= $max) {
            return "Too many tries. Take a $window-minute sand break, then try again.";
        }

        $user = $users->findByEmail($email);
        // password_verify on a dummy hash keeps timing similar when the email doesn't exist.
        $hash = $user['password_hash'] ?? '$2y$10$NImGNvQhGKHAkB5BBCAMsO980o914Eabyi7xoZeOPiG6.PwYT6x12';
        $valid = password_verify($password, $hash) && $user !== null;

        if (!$valid || (int) $user['is_active'] !== 1) {
            $users->recordLogin($email, $ip, false);
            return $valid
                ? 'This account is switched off. Ask an admin to turn it back on.'
                : "That email and password don't match. Check for typos and try again.";
        }

        $users->recordLogin($email, $ip, true);

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $users->updatePassword((int) $user['id'], $password);
        }

        self::login($user);
        return null;
    }

    /** Start an authenticated session for a user row. */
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

    /**
     * The logged-in user, loaded fresh from the database once per request,
     * so a deactivated or deleted account loses access on its next click.
     */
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
            // Only remember (and mention) deep links; a bare visit to the home page needs no nagging.
            if (isset($_GET['page']) && !is_post()) {
                flash('info', 'Log in first and we will take you straight there.');
                Session::set('_intended', $_SERVER['REQUEST_URI'] ?? url());
            }
            redirect(url('login'));
        }
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!self::isAdmin()) {
            throw new HttpException(403, 'Only admins can open that page. Your account is a regular user account.');
        }
    }
}
