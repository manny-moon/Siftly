<?php
/**
 * Layout for the login and sign-up pages: the form centred on the page, with the ambient
 * sand drifting behind it across the whole screen.
 * @var string $content
 * @var array  $flashes
 */
?>
<!doctype html>
<html lang="en" data-sky="<?= e(sky_phase()) ?>">
<head>
<?php require SIFTLY_ROOT . '/views/layout/head.php'; ?>
</head>
<body data-page="<?= e($currentPage) ?>" data-storm="0.15">
<a class="skip-link" href="#main">Skip to content</a>
<?php require SIFTLY_ROOT . '/views/partials/icons.php'; ?>
<canvas class="ambient" data-ambient aria-hidden="true"></canvas>

<div class="auth">
  <a class="wordmark" href="<?= e(url('login')) ?>">
    <?php require SIFTLY_ROOT . '/views/partials/logo.php'; ?>
    <span>Siftly</span>
  </a>
  <main id="main" class="auth__card" tabindex="-1">
    <?php require SIFTLY_ROOT . '/views/partials/flashes.php'; ?>
    <?= $content ?>
  </main>
</div>
<?php require SIFTLY_ROOT . '/views/layout/scripts.php'; ?>
</body>
</html>
