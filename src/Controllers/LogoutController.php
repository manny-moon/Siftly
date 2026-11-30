<?php

declare(strict_types=1);

namespace Siftly\Controllers;

use Siftly\Core\Auth;
use Siftly\Repositories\AuditRepository;

/**
 * Logout. POST only (with CSRF), so another site can't log you out with a link or image.
 */
final class LogoutController extends Controller
{
    public const ACTIONS = ['index' => 'POST'];

    public function index(): void
    {
        if (Auth::check()) {
            (new AuditRepository())->log(Auth::id(), 'auth.logout', 'Signed out.');
        }
        Auth::logout();
        flash('info', 'Signed out. Your monster will guard the inbox.');
        redirect(url('login'));
    }
}
