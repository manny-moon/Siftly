<?php /** Move a reminder. @var array $reminder */ ?>
<div class="page-head">
  <div>
    <h1>Change reminder</h1>
    <p>For "<?= e($reminder['subject']) ?>"</p>
  </div>
  <div class="page-head__actions"><a class="btn btn--ghost" href="<?= e(url('reminders')) ?>"><?= icon('arrow-left') ?> Snoozed</a></div>
</div>
<form class="form panel" method="post" action="<?= e(url('reminders', ['action' => 'edit', 'id' => $reminder['id']])) ?>" novalidate>
  <?= csrf_field() ?>
  <div class="field">
    <label for="remind_at">Bring it back on</label>
    <input class="input" id="remind_at" name="remind_at" type="datetime-local" required min="<?= e(date('Y-m-d\TH:i')) ?>"
           value="<?= e(old('remind_at', datetime_local($reminder['remind_at']))) ?>"<?= invalid('remind_at') ?>>
    <?= field_error('remind_at') ?>
  </div>
  <div class="field">
    <label for="note">Note (optional)</label>
    <input class="input" id="note" name="note" maxlength="190" value="<?= e(old('note', $reminder['note'] ?? '')) ?>"<?= invalid('note') ?>>
    <?= field_error('note') ?>
  </div>
  <div class="btn-row"><button class="btn btn--primary" type="submit">Save</button></div>
</form>
