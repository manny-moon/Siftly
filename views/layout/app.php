<?php
/**
 * Main layout for signed-in pages: top bar, ambient sand canvas, flash messages, page content.
 * @var string $content  the rendered page
 * @var array  $flashes
 * @var array  $me, $xp, $today, $health, $monster  (shared by Controller::render)
 * @var ?array $demo  Demo panel overrides, or null when demo tools are off
 */
$nav = [
    'dashboard' => ['Home', 'home'],
    'inbox' => ['Inbox', 'inbox'],
    'deals' => ['Deals', 'tag'],
    'monster' => ['Monster', 'paw'],
    'rules' => ['Rules', 'rules'],
    'reminders' => ['Snoozed', 'clock'],
    'connect' => ['Connect', 'plug'],
];
if (($me['role'] ?? '') === 'admin') {
    $nav['admin'] = ['Admin', 'shield'];
}
$firstName = explode(' ', $me['name'] ?? '')[0];
?>
<!doctype html>
<html lang="en" data-sky="<?= e(sky_phase()) ?>">
<head>
<?php require SIFTLY_ROOT . '/views/layout/head.php'; ?>
</head>
<body data-page="<?= e($currentPage) ?>" data-csrf="<?= e(\Siftly\Core\Csrf::token()) ?>" data-storm="<?= e($health['storm'] ?? 0) ?>">
<a class="skip-link" href="#main">Skip to content</a>
<?php require SIFTLY_ROOT . '/views/partials/icons.php'; ?>
<canvas class="ambient" data-ambient aria-hidden="true"></canvas>

<div class="shell">
  <header class="topbar">
    <div class="topbar__inner">
      <a class="wordmark" href="<?= e(url('dashboard')) ?>" aria-label="Siftly home">
        <?php require SIFTLY_ROOT . '/views/partials/logo.php'; ?>
        <span>Siftly</span>
      </a>

      <nav class="nav" aria-label="Main">
        <ul>
          <?php foreach ($nav as $page => [$label, $iconName]): ?>
            <li>
              <a href="<?= e(url($page)) ?>"<?= nav_current($page, $currentPage) ?>>
                <?= e($label) ?>
                <?php if ($page === 'inbox' && ($today['unread'] ?? 0) > 0): ?>
                  <span class="badge" aria-label="<?= e($today['unread']) ?> unread"><?= e($today['unread']) ?></span>
                <?php endif; ?>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </nav>

      <div class="topbar__me">
        <?php if ($demo !== null): ?>
          <?php require SIFTLY_ROOT . '/views/partials/demo-panel.php'; ?>
        <?php endif; ?>
        <a class="xp-chip" href="<?= e(url('monster')) ?>" data-xp-chip
           aria-label="Level <?= e($xp['level']) ?>, <?= e($xp['spendable']) ?> points to spend. Open your monster.">
          <span class="xp-chip__level">Lv <span data-xp-level><?= e($xp['level']) ?></span></span>
          <span class="xp-chip__points"><span data-xp-points><?= e($xp['spendable']) ?></span> pts</span>
          <span class="xp-chip__bar" style="--progress: <?= e($xp['progress']) ?>%"><span data-xp-bar></span></span>
        </a>
        <form method="post" action="<?= e(url('logout')) ?>" class="inline">
          <?= csrf_field() ?>
          <button class="btn btn--ghost btn--icon" type="submit" title="Log out <?= e($firstName) ?>">
            <?= icon('logout', 'Log out') ?>
          </button>
        </form>
      </div>
    </div>
  </header>

  <main id="main" class="page" tabindex="-1">
    <?php require SIFTLY_ROOT . '/views/partials/flashes.php'; ?>
    <?= $content ?>
  </main>

  <footer class="footer">
    <p>Signed in as <?= e($me['email'] ?? '') ?></p>
  </footer>
</div>

<div class="toast-region" data-toasts aria-live="polite"></div>
<?php require SIFTLY_ROOT . '/views/layout/scripts.php'; ?>
</body>
</html>
