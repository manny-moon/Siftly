<?php

declare(strict_types=1);

namespace Siftly\Controllers;

use Siftly\Core\Auth;
use Siftly\Core\Session;
use Siftly\Core\Validator;
use Siftly\Repositories\AuditRepository;

/**
 * Login page. GET shows the form; POST checks the password with password_verify
 * (inside Auth::attempt), which also handles throttling and session_regenerate_id.
 */
final class AuthController extends Controller
{
    public const ACTIONS = ['index' => 'ANY'];

    public function index(): void
    {
        if (!is_post()) {
            $this->render('auth/login', [], 'auth');
            return;
        }

        $v = new Validator($_POST);
        $v->required('email', 'Email')->email('email')->maxLength('email', 190, 'Email')
          ->required('password', 'Password')->maxLength('password', 200, 'Password');

        if ($v->fails()) {
            form_state(['email' => $v->value('email')], $v->errors());
            http_response_code(422);
            $this->render('auth/login', [], 'auth');
            return;
        }

        $error = Auth::attempt($v->value('email'), (string) $_POST['password']);
        if ($error !== null) {
            form_state(['email' => $v->value('email')], ['password' => $error]);
            http_response_code(422);
            $this->render('auth/login', [], 'auth');
            return;
        }

        (new AuditRepository())->log(Auth::id(), 'auth.login', 'Signed in.');
        $user = Auth::user();
        flash('success', 'Welcome back, ' . explode(' ', $user['name'])[0] . '. The dunes missed you.');

        $intended = Session::get('_intended');
        Session::forget('_intended');
        redirect(safe_return(is_string($intended) ? $intended : null, url('dashboard')));
    }
}
