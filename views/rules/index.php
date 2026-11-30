<?php
/** Rules list. @var array $rules */
use Siftly\Services\RuleEngine;
?>
<div class="page-head">
  <div>
    <h1>Rules</h1>
    <p>Teach the sieve. Rules run on every new email, lowest order number first.</p>
  </div>
  <div class="page-head__actions">
    <form method="post" action="<?= e(url('rules', ['action' => 'run'])) ?>" class="inline">
      <?= csrf_field() ?>
      <button class="btn" type="submit"><?= icon('refresh') ?> Run rules now</button>
    </form>
    <a class="btn btn--primary" href="<?= e(url('rules', ['action' => 'create'])) ?>"><?= icon('plus') ?> New rule</a>
  </div>
</div>

<?php if ($rules === []): ?>
  <div class="panel empty">
    <?php require SIFTLY_ROOT . '/views/partials/empty-dune.php'; ?>
    <h3>No rules yet</h3>
    <p>Try "if the sender ends with @campus.test, file it under School". Then never sort that mail again.</p>
    <a class="btn btn--primary" href="<?= e(url('rules', ['action' => 'create'])) ?>"><?= icon('plus') ?> Write your first rule</a>
  </div>
<?php else: ?>
  <div class="table-wrap">
    <table class="table">
      <caption class="visually-hidden">Your rules in the order they run</caption>
      <thead>
        <tr><th scope="col" class="num">Order</th><th scope="col">Rule</th><th scope="col">What it does</th><th scope="col" class="num">Used</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr>
      </thead>
      <tbody>
        <?php foreach ($rules as $r): ?>
          <?php $on = (int) $r['is_active'] === 1; ?>
          <tr>
            <td class="num"><?= e($r['priority']) ?></td>
            <td><strong><?= e($r['name']) ?></strong></td>
            <td><?= e(RuleEngine::describe($r)) ?></td>
            <td class="num"><?= e($r['times_applied']) ?>×</td>
            <td>
              <form method="post" action="<?= e(url('rules', ['action' => 'toggle', 'id' => $r['id']])) ?>" class="inline">
                <?= csrf_field() ?>
                <button class="btn btn--sm<?= $on ? '' : ' btn--ghost' ?>" type="submit" aria-pressed="<?= $on ? 'true' : 'false' ?>">
                  <?= $on ? icon('check') . ' On' : 'Paused' ?><span class="visually-hidden">: <?= e($r['name']) ?></span>
                </button>
              </form>
            </td>
            <td>
              <div class="btn-row">
                <a class="btn btn--sm" href="<?= e(url('rules', ['action' => 'edit', 'id' => $r['id']])) ?>"><?= icon('edit') ?> Edit<span class="visually-hidden"> <?= e($r['name']) ?></span></a>
                <form method="post" action="<?= e(url('rules', ['action' => 'delete', 'id' => $r['id']])) ?>" class="inline" data-confirm="Delete the rule &quot;<?= e($r['name']) ?>&quot;?">
                  <?= csrf_field() ?>
                  <button class="btn btn--sm btn--danger" type="submit"><?= icon('trash') ?> Delete<span class="visually-hidden"> <?= e($r['name']) ?></span></button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
