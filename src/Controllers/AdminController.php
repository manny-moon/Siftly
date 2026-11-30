<?php

declare(strict_types=1);

namespace Siftly\Controllers;

use Siftly\Core\HttpException;
use Siftly\Core\Validator;
use Siftly\Repositories\AuditRepository;
use Siftly\Repositories\UserRepository;

/**
 * Admin page (admins only; the router checks the role before any of this runs):
 * full CRUD on user accounts plus the recent audit log.
 */
final class AdminController extends Controller
{
    public const ACTIONS = ['index' => 'GET', 'create' => 'ANY', 'edit' => 'ANY', 'delete' => 'POST'];

    private UserRepository $users;
    private AuditRepository $audit;

    public function __construct()
    {
        $this->users = new UserRepository();
        $this->audit = new AuditRepository();
    }

    public function index(): void
    {
        $this->render('admin/index', [
            'title' => 'Admin',
            'users' => $this->users->allWithStats(),
            'events' => $this->audit->recent(20),
        ]);
    }

    public function create(): void
    {
        $data = ['title' => 'New user', 'user' => null];
        if (!is_post()) {
            $this->render('admin/form', $data);
            return;
        }

        $v = $this->validate(null);
        if ($v->fails()) {
            $this->renderWithErrors('admin/form', $data, $v->errors());
            return;
        }

        $id = $this->users->create($v->value('name'), $v->value('email'), (string) $_POST['password'], $v->value('role'), isset($_POST['is_active']));
        $this->audit->log($this->userId(), 'admin.user_created', "Created {$v->value('email')} (#$id) as {$v->value('role')}.");
        flash('success', "Account for {$v->value('name')} created. Their monster is already hatched.");
        redirect(url('admin'));
    }

    public function edit(): void
    {
        $user = $this->users->find(input_id()) ?? throw HttpException::notFound('user');
        $data = ['title' => 'Edit ' . $user['name'], 'user' => $user];
        if (!is_post()) {
            $this->render('admin/form', $data);
            return;
        }

        $v = $this->validate($user);
        $active = isset($_POST['is_active']);
        $isSelf = (int) $user['id'] === $this->userId();
        $losingAdmin = $user['role'] === 'admin' && ($v->value('role') !== 'admin' || !$active);
        if ($isSelf && $losingAdmin) {
            $v->addError('role', "You can't remove your own admin access or switch yourself off. Ask another admin.");
        } elseif ($losingAdmin && $this->users->countActiveAdmins() <= 1) {
            $v->addError('role', 'This is the last active admin. Make someone else an admin first.');
        }
        if ($v->fails()) {
            $this->renderWithErrors('admin/form', $data, $v->errors());
            return;
        }

        $this->users->update((int) $user['id'], $v->value('name'), $v->value('email'), $v->value('role'), $active);
        $changes = "Updated {$v->value('email')} (#{$user['id']}): role {$v->value('role')}, " . ($active ? 'active' : 'switched off');
        if ((string) ($_POST['password'] ?? '') !== '') {
            $this->users->updatePassword((int) $user['id'], (string) $_POST['password']);
            $changes .= ', password reset';
        }
        $this->audit->log($this->userId(), 'admin.user_updated', $changes . '.');
        flash('success', "Saved changes to {$v->value('name')}.");
        redirect(url('admin'));
    }

    public function delete(): void
    {
        $user = $this->users->find(input_id()) ?? throw HttpException::notFound('user');
        if ((int) $user['id'] === $this->userId()) {
            flash('error', "You can't delete your own account from here. That would be a very short admin career.");
            redirect(url('admin'));
        }
        if ($user['role'] === 'admin' && (int) $user['is_active'] === 1 && $this->users->countActiveAdmins() <= 1) {
            flash('error', "That's the last active admin, so it stays.");
            redirect(url('admin'));
        }
        $this->users->delete((int) $user['id']);
        $this->audit->log($this->userId(), 'admin.user_deleted', "Deleted {$user['email']} (#{$user['id']}) and all of their mail.");
        flash('success', "{$user['name']}'s account and all of their sand are gone.");
        redirect(url('admin'));
    }

    /** Same rules for create and edit; on edit the password is optional (blank = keep). */
    private function validate(?array $existing): Validator
    {
        $v = new Validator($_POST);
        $v->required('name', 'Name')->maxLength('name', 80, 'Name')
          ->required('email', 'Email')->email('email')->maxLength('email', 190, 'Email')
          ->required('role', 'Role')->in('role', ['user', 'admin'], 'role')
          ->password('password');
        if ($existing === null) {
            $v->required('password', 'Password');
        }
        if (!$v->fails() && $this->users->emailTaken($v->value('email'), (int) ($existing['id'] ?? 0))) {
            $v->addError('email', 'Another account already uses that email.');
        }
        return $v;
    }
}
