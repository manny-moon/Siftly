<?php
/**
 * Add or edit an email by hand.
 * @var array|null $email  null when adding
 * @var array $categories
 */
$editing = $email !== null;
$action = $editing ? url('inbox', ['action' => 'edit', 'id' => $email['id']]) : url('inbox', ['action' => 'create']);
/** Checkbox state: the posted form if re-showing after an error, else the saved email. */
$checked = function (string $field) use ($email): string {
    $on = is_post() ? isset($_POST[$field]) : (int) ($email[$field] ?? 0) === 1;
    return $on ? ' checked' : '';
};
?>
<div class="page-head">
  <div>
    <h1><?= $editing ? 'Edit email' : 'Add an email' ?></h1>
    <p><?= $editing ? 'Fix a sender, re-file it, or correct what it is.' : 'Paste in something you got elsewhere. Your rules and the deal finder run on it as soon as you save.' ?></p>
  </div>
  <div class="page-head__actions">
    <a class="btn btn--ghost" href="<?= e($editing ? url('inbox', ['action' => 'show', 'id' => $email['id']]) : url('inbox')) ?>"><?= icon('arrow-left') ?> Cancel</a>
  </div>
</div>

<form class="form form--wide panel" method="post" action="<?= e($action) ?>" novalidate>
  <?= csrf_field() ?>
  <div class="field-row">
    <div class="field">
      <label for="sender_name">Sender name</label>
      <input class="input" id="sender_name" name="sender_name" maxlength="120" value="<?= e(old('sender_name', $email['sender_name'] ?? '')) ?>"<?= invalid('sender_name') ?>>
      <?= field_error('sender_name') ?>
    </div>
    <div class="field">
      <label for="sender_email">Sender email</label>
      <input class="input" id="sender_email" name="sender_email" type="email" required maxlength="190" value="<?= e(old('sender_email', $email['sender_email'] ?? '')) ?>"<?= invalid('sender_email') ?>>
      <?= field_error('sender_email') ?>
    </div>
  </div>
  <div class="field">
    <label for="subject">Subject</label>
    <input class="input" id="subject" name="subject" required maxlength="255" value="<?= e(old('subject', $email['subject'] ?? '')) ?>"<?= invalid('subject') ?>>
    <?= field_error('subject') ?>
  </div>
  <div class="field">
    <label for="body_text">Message (plain text)</label>
    <textarea class="textarea" id="body_text" name="body_text" required maxlength="60000"<?= invalid('body_text') ?>><?= e(old('body_text', $email['body_text'] ?? '')) ?></textarea>
    <?= field_error('body_text') ?>
  </div>
  <div class="field-row">
    <div class="field">
      <label for="category_id">Category</label>
      <select class="select" id="category_id" name="category_id"<?= invalid('category_id') ?>>
        <option value="">None</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= e($c['id']) ?>"<?= old('category_id', (string) ($email['category_id'] ?? '')) === (string) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <?= field_error('category_id') ?>
    </div>
    <fieldset class="field">
      <legend>It is…</legend>
      <div class="btn-row">
        <label class="check"><input type="checkbox" name="is_newsletter" value="1"<?= $checked('is_newsletter') ?>> a newsletter</label>
        <label class="check"><input type="checkbox" name="is_receipt" value="1"<?= $checked('is_receipt') ?>> a receipt</label>
        <label class="check"><input type="checkbox" name="has_attachment" value="1"<?= $checked('has_attachment') ?>> with an attachment</label>
        <?php if ($editing): ?>
          <label class="check"><input type="checkbox" name="is_read" value="1"<?= $checked('is_read') ?>> read</label>
        <?php endif; ?>
      </div>
    </fieldset>
  </div>
  <div class="btn-row">
    <button class="btn btn--primary" type="submit"><?= $editing ? 'Save changes' : 'Add to inbox' ?></button>
  </div>
</form>
