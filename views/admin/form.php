<?php
/**
 * Create or edit a user (admin).
 * @var array|null $user  null when creating
 */
$editing = $user !== null;
$action = $editing ? url('admin', ['action' => 'edit', 'id' => $user['id']]) : url('admin', ['action' => 'create']);
$active = old('is_active', $editing ? (string) $user['is_active'] : '1');
if (is_post()) {
    $active = isset($_POST['is_active']) ? '1' : '0';
}
?>
<div class="page-head">
  <div>
    <h1><?= $editing ? 'Edit ' . e($user['name']) : 'New user' ?></h1>
    <p><?= $editing ? 'Change details, role or status. Leave the password blank to keep it.' : 'They can change their own details later. Pick a temporary password.' ?></p>
  </div>
  <div class="page-head__actions"><a class="btn btn--ghost" href="<?= e(url('admin')) ?>"><?= icon('arrow-left') ?> Back to users</a></div>
</div>

<form class="form panel" method="post" action="<?= e($action) ?>" novalidate>
  <?= csrf_field() ?>
  <div class="field-row">
    <div class="field">
      <label for="name">Name</label>
      <input class="input" id="name" name="name" required maxlength="80" value="<?= e(old('name', $user['name'] ?? '')) ?>"<?= invalid('name') ?>>
      <?= field_error('name') ?>
    </div>
    <div class="field">
      <label for="email">Email</label>
      <input class="input" id="email" name="email" type="email" required maxlength="190" value="<?= e(old('email', $user['email'] ?? '')) ?>"<?= invalid('email') ?>>
      <?= field_error('email') ?>
    </div>
  </div>
  <div class="field-row">
    <div class="field">
      <label for="role">Role</label>
      <select class="select" id="role" name="role"<?= invalid('role') ?>>
        <?php foreach (['user' => 'User', 'admin' => 'Admin'] as $value => $label): ?>
          <option value="<?= e($value) ?>"<?= old('role', $user['role'] ?? 'user') === $value ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <?= field_error('role') ?>
    </div>
    <div class="field">
      <label for="password"><?= $editing ? 'New password (optional)' : 'Password' ?></label>
      <input class="input" id="password" name="password" type="password" autocomplete="new-password" maxlength="72" aria-describedby="pw-hint"<?= invalid('password') ?>>
      <p class="hint" id="pw-hint">8+ characters with a letter and a number.</p>
      <?= field_error('password') ?>
    </div>
  </div>
  <label class="check"><input type="checkbox" name="is_active" value="1"<?= $active === '1' ? ' checked' : '' ?>> Account is active (can log in)</label>
  <div class="btn-row">
    <button class="btn btn--primary" type="submit"><?= $editing ? 'Save changes' : 'Create user' ?></button>
    <a class="btn btn--ghost" href="<?= e(url('admin')) ?>">Cancel</a>
  </div>
</form>
