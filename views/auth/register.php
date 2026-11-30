<?php /** Sign-up form. */ ?>
<h2>Hatch a monster</h2>
<p class="muted">Make an account. Your sand monster comes free and is mostly harmless.</p>

<form class="form" method="post" action="<?= e(url('register')) ?>" novalidate>
  <?= csrf_field() ?>
  <div class="field">
    <label for="name">Your name</label>
    <input class="input" id="name" name="name" autocomplete="name" required maxlength="80" value="<?= e(old('name')) ?>"<?= invalid('name') ?>>
    <?= field_error('name') ?>
  </div>
  <div class="field">
    <label for="email">Email</label>
    <input class="input" id="email" name="email" type="email" autocomplete="email" required maxlength="190" value="<?= e(old('email')) ?>"<?= invalid('email') ?>>
    <?= field_error('email') ?>
  </div>
  <div class="field">
    <label for="password">Password</label>
    <input class="input" id="password" name="password" type="password" autocomplete="new-password" required minlength="8" maxlength="72" aria-describedby="password-hint"<?= invalid('password') ?>>
    <p class="hint" id="password-hint">8 or more characters, with at least one letter and one number.</p>
    <?= field_error('password') ?>
  </div>
  <div class="field">
    <label for="password_confirm">Same password again</label>
    <input class="input" id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" required maxlength="72"<?= invalid('password_confirm') ?>>
    <?= field_error('password_confirm') ?>
  </div>
  <div class="btn-row">
    <button class="btn btn--primary" type="submit">Create account</button>
    <a class="btn btn--ghost" href="<?= e(url('login')) ?>">I already have one</a>
  </div>
</form>
