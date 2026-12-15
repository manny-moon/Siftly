<?php
// standalone on purpose: it has to work with the database down, so no shared layout data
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
      <a class="btn btn--primary" href="<?= e(url('dashboard')) ?>"><?= icon('home') ?> Home</a>
    </div>
  </div>
</main>
</body>
</html>
