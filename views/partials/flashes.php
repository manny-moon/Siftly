<?php
/** One-time messages from the last action. @var array $flashes */
$flashIcons = ['success' => 'check', 'error' => 'alert', 'info' => 'info'];
?>
<?php if (!empty($flashes)): ?>
  <div class="flashes" role="status">
    <?php foreach ($flashes as $flash): ?>
      <div class="flash flash--<?= e($flash['type']) ?>">
        <?= icon($flashIcons[$flash['type']] ?? 'info') ?>
        <p><?= e($flash['message']) ?></p>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
