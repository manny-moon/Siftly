<?php

declare(strict_types=1);

namespace Siftly\Controllers;

use Siftly\Core\Auth;
use Siftly\Core\Validator;
use Siftly\Repositories\AuditRepository;
use Siftly\Repositories\UserRepository;

/**
 * Sign-up page. New accounts are always regular users; only an admin can make an admin.
 */
final class RegisterController extends Controller
{
    public const ACTIONS = ['index' => 'ANY'];

    public function index(): void
    {
        if (!is_post()) {
            $this->render('auth/register', [], 'auth');
            return;
        }

        $users = new UserRepository();
        $v = new Validator($_POST);
        $v->required('name', 'Name')->maxLength('name', 80, 'Name')
          ->required('email', 'Email')->email('email')->maxLength('email', 190, 'Email')
          ->required('password', 'Password')->password('password')
          ->required('password_confirm', 'Password confirmation')->matches('password_confirm', 'password', 'Password confirmation');
        if (!$v->fails() && $users->emailTaken($v->value('email'))) {
            $v->addError('email', 'That email already has an account. Try logging in instead.');
        }

        if ($v->fails()) {
            form_state(['name' => $v->value('name'), 'email' => $v->value('email')], $v->errors());
            http_response_code(422);
            $this->render('auth/register', [], 'auth');
            return;
        }

        $id = $users->create($v->value('name'), $v->value('email'), (string) $_POST['password']);
        (new AuditRepository())->log($id, 'auth.register', 'New account created.');
        Auth::login($users->find($id));
        flash('success', 'Your sand monster just hatched. Archive something to feed it.');
        redirect(url('dashboard'));
    }
}
