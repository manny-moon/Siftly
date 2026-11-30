<?php
/**
 * Friendly error page. Standalone on purpose: it must work even when the database is down,
 * so it uses no shared layout data. @var int $status @var string $title @var string $message
 */
?>
<!doctype html>
<html lang="en" data-sky="dusk">
<head>
<?php $title = $title . ' (' . $status . ')'; require SIFTLY_ROOT . '/views/layout/head.php'; ?>
</head>
<body data-storm="0.5">
<?php require SIFTLY_ROOT . '/views/partials/icons.php'; ?>
<main class="error-page">
  <div>
    <p class="code" aria-hidden="true"><?= e($status) ?></p>
    <h1><?= e($title) ?></h1>
    <p><?= e($message) ?></p>
    <div class="btn-row" style="justify-content:center">
      <a class="btn btn--primary" href="<?= e(url('dashboard')) ?>"><?= icon('home') ?> Back to safe ground</a>
      <button class="btn" type="button" onclick="history.back()"><?= icon('arrow-left') ?> Go back</button>
    </div>
  </div>
</main>
</body>
</html>
