<?php
/**
 * Snoozed mail and reminders.
 * @var array $reminders
 * @var bool $showDone
 */
?>
<div class="page-head">
  <div>
    <h1>Snoozed</h1>
    <p>Mail you buried until later. Due ones are back in your inbox and on the dashboard.</p>
  </div>
  <div class="page-head__actions">
    <a class="btn btn--ghost" href="<?= e(url('reminders', $showDone ? [] : ['done' => 1])) ?>"><?= $showDone ? 'Hide finished' : 'Show finished too' ?></a>
  </div>
</div>

<?php if ($reminders === []): ?>
  <div class="panel empty">
    <?php require SIFTLY_ROOT . '/views/partials/empty-dune.php'; ?>
    <h3>Nothing snoozed</h3>
    <p>Open any email and use Snooze to hide it until tomorrow, the weekend, or whenever suits you.</p>
    <a class="btn" href="<?= e(url('inbox')) ?>"><?= icon('inbox') ?> Go to the inbox</a>
  </div>
<?php else: ?>
  <div class="table-wrap">
    <table class="table">
      <caption class="visually-hidden">Snoozed emails and when they come back</caption>
      <thead><tr><th scope="col">Email</th><th scope="col">Comes back</th><th scope="col">Note</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
      <tbody>
        <?php foreach ($reminders as $r): ?>
          <tr>
            <td>
              <a href="<?= e(url('inbox', ['action' => 'show', 'id' => $r['email_id']])) ?>"><?= e($r['subject']) ?></a>
              <div class="subtle"><?= e($r['sender_name'] ?: $r['sender_email']) ?></div>
            </td>
            <td>
              <?php if ((int) $r['is_done'] === 1): ?>
                <span class="tag">Finished</span>
              <?php elseif ((int) $r['is_due'] === 1): ?>
                <span class="tag tag--warn"><?= icon('bell') ?> Due <?= e(time_ago($r['remind_at'])) ?></span>
              <?php else: ?>
                <time datetime="<?= e(date('c', strtotime($r['remind_at']))) ?>"><?= e(date('D, M j · g:ia', strtotime($r['remind_at']))) ?></time>
                <div class="subtle"><?= e(time_until($r['remind_at'])) ?></div>
              <?php endif; ?>
            </td>
            <td><?= e($r['note'] ?? '') ?></td>
            <td>
              <div class="btn-row">
                <?php if ((int) $r['is_done'] === 0): ?>
                  <a class="btn btn--sm" href="<?= e(url('reminders', ['action' => 'edit', 'id' => $r['id']])) ?>"><?= icon('clock') ?> Change<span class="visually-hidden">: <?= e($r['subject']) ?></span></a>
                  <form method="post" action="<?= e(url('reminders', ['action' => 'done', 'id' => $r['id']])) ?>" class="inline">
                    <?= csrf_field() ?>
                    <button class="btn btn--sm" type="submit"><?= icon('check') ?> Done<span class="visually-hidden">: <?= e($r['subject']) ?></span></button>
                  </form>
                <?php endif; ?>
                <form method="post" action="<?= e(url('reminders', ['action' => 'delete', 'id' => $r['id']])) ?>" class="inline">
                  <?= csrf_field() ?>
                  <button class="btn btn--sm btn--ghost" type="submit"><?= icon('x') ?> <?= (int) $r['is_done'] === 1 ? 'Remove' : 'Unsnooze' ?><span class="visually-hidden">: <?= e($r['subject']) ?></span></button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
