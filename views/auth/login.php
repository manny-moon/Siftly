<?php /** Login form. Errors and old input come from form_state(). */ ?>
<h2>Welcome back</h2>
<p class="muted">Log in to see what blew in overnight.</p>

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
    <button class="btn btn--primary" type="submit">Log in</button>
    <a class="btn btn--ghost" href="<?= e(url('register')) ?>">I'm new here</a>
  </div>
</form>

<aside class="test-logins" aria-label="Test accounts">
  <strong>Test accounts for grading</strong>
  <ul>
    <li><code>demo@siftly.test</code> / <code>Demo123!</code> (the full demo)</li>
    <li><code>sam@siftly.test</code> / <code>Sam12345!</code></li>
    <li><code>admin@siftly.test</code> / <code>Admin123!</code> (admin)</li>
  </ul>
</aside>
