<?php
/**
 * Layout for the login and sign-up pages: a dune scene on one side, the form on the other.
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
<a class="skip-link" href="#main">Skip to the form</a>
<?php require SIFTLY_ROOT . '/views/partials/icons.php'; ?>
<canvas class="ambient" data-ambient aria-hidden="true"></canvas>

<div class="auth">
  <section class="auth__scene" aria-labelledby="scene-title">
    <a class="wordmark" href="<?= e(url('login')) ?>">
      <?php require SIFTLY_ROOT . '/views/partials/logo.php'; ?>
      <span>Siftly</span>
    </a>
    <div>
      <h1 id="scene-title" data-split>Let the junk fall through.</h1>
      <p>Siftly sifts your inbox like sand. Newsletters and noise slip through the sieve, deals and real mail stay, and a little sand monster grows every time you clean up.</p>
    </div>
    <?php require SIFTLY_ROOT . '/views/partials/dunes.php'; ?>
  </section>

  <main id="main" class="auth__form" tabindex="-1">
    <?php require SIFTLY_ROOT . '/views/partials/flashes.php'; ?>
    <?= $content ?>
  </main>
</div>
<?php require SIFTLY_ROOT . '/views/layout/scripts.php'; ?>
</body>
</html>
