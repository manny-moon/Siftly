<?php

declare(strict_types=1);

namespace Siftly\Controllers;

use Siftly\Core\Auth;
use Siftly\Repositories\AuditRepository;

// post only (with csrf), so another site can't sign you out with a link or an image
final class LogoutController extends Controller
{
    public const ACTIONS = ['index' => 'POST'];

    public function index(): void
    {
        if (Auth::check()) {
            (new AuditRepository())->log(Auth::id(), 'auth.logout', 'Signed out.');
        }
        Auth::logout();
        flash('info', 'Signed out.');
        redirect(url('login'));
    }
}
