<?php /** Login form. Errors and old input come from form_state(). */ ?>
<h1>Sign in</h1>

<form class="form" method="post" action="<?= e(url('login')) ?>" novalidate>
  <?= csrf_field() ?>
  <div class="field">
    <label for="email">Email</label>
    <input class="input" id="email" name="email" type="email" autocomplete="username" required maxlength="190"
           value="<?= e(old('email')) ?>"<?= invalid('email') ?>>
    <?= field_error('email') ?>
  </div>
  <div class="field">
    <label for="password">Password</label>
    <input class="input" id="password" name="password" type="password" autocomplete="current-password" required maxlength="200"<?= invalid('password') ?>>
    <?= field_error('password') ?>
  </div>
  <div class="btn-row">
    <button class="btn btn--primary" type="submit">Sign in</button>
    <a class="btn btn--ghost" href="<?= e(url('register')) ?>">Create account</a>
  </div>
</form>
