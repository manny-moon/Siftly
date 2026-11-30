<?php
/**
 * Create or edit a rule.
 * @var array|null $rule
 * @var array $categories
 */
$editing = $rule !== null;
$action = $editing ? url('rules', ['action' => 'edit', 'id' => $rule['id']]) : url('rules', ['action' => 'create']);
$active = is_post() ? isset($_POST['is_active']) : (int) ($rule['is_active'] ?? 1) === 1;
$sel = fn (string $field, string $value, string $default) => old($field, $rule[$field] ?? $default) === $value ? ' selected' : '';
$options = [
    'match_field' => ['sender' => 'sender', 'subject' => 'subject', 'body' => 'message text'],
    'match_operator' => ['contains' => 'contains', 'equals' => 'is exactly', 'starts_with' => 'starts with', 'ends_with' => 'ends with'],
    'action' => [
        'categorize' => 'file it under a category',
        'mark_read' => 'mark it read',
        'mark_newsletter' => 'tag it as a newsletter',
        'mark_receipt' => 'tag it as a receipt',
        'archive' => 'archive it (no points)',
    ],
];
$defaults = ['match_field' => 'sender', 'match_operator' => 'contains', 'action' => 'categorize'];
$labels = ['match_field' => 'If the…', 'match_operator' => '…', 'action' => 'Then…'];
?>
<div class="page-head">
  <div>
    <h1><?= $editing ? 'Edit rule' : 'New rule' ?></h1>
    <p>Read it like a sentence: if the sender contains some text, then do something with it.</p>
  </div>
  <div class="page-head__actions"><a class="btn btn--ghost" href="<?= e(url('rules')) ?>"><?= icon('arrow-left') ?> Rules</a></div>
</div>

<form class="form form--wide panel" method="post" action="<?= e($action) ?>" novalidate>
  <?= csrf_field() ?>
  <div class="field">
    <label for="name">Rule name</label>
    <input class="input" id="name" name="name" required maxlength="80" placeholder="Campus mail goes to School" value="<?= e(old('name', $rule['name'] ?? '')) ?>"<?= invalid('name') ?>>
    <?= field_error('name') ?>
  </div>
  <div class="field-row">
    <?php foreach (['match_field', 'match_operator'] as $field): ?>
      <div class="field">
        <label for="<?= e($field) ?>"><?= e($labels[$field]) ?></label>
        <select class="select" id="<?= e($field) ?>" name="<?= e($field) ?>"<?= invalid($field) ?>>
          <?php foreach ($options[$field] as $value => $label): ?>
            <option value="<?= e($value) ?>"<?= $sel($field, $value, $defaults[$field]) ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
        <?= field_error($field) ?>
      </div>
    <?php endforeach; ?>
    <div class="field">
      <label for="match_value">…this text</label>
      <input class="input" id="match_value" name="match_value" required maxlength="190" placeholder="@campus.test" value="<?= e(old('match_value', $rule['match_value'] ?? '')) ?>"<?= invalid('match_value') ?>>
      <?= field_error('match_value') ?>
    </div>
  </div>
  <div class="field-row">
    <div class="field">
      <label for="action"><?= e($labels['action']) ?></label>
      <select class="select" id="action" name="action"<?= invalid('action') ?>>
        <?php foreach ($options['action'] as $value => $label): ?>
          <option value="<?= e($value) ?>"<?= $sel('action', $value, $defaults['action']) ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <?= field_error('action') ?>
    </div>
    <div class="field">
      <label for="category_id">Category (for "file it")</label>
      <select class="select" id="category_id" name="category_id"<?= invalid('category_id') ?>>
        <option value="">Choose…</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= e($c['id']) ?>"<?= old('category_id', (string) ($rule['category_id'] ?? '')) === (string) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <?= field_error('category_id') ?>
      <?php if ($categories === []): ?><p class="hint">No categories yet. <a href="<?= e(url('categories')) ?>">Make one first</a>.</p><?php endif; ?>
    </div>
    <div class="field">
      <label for="priority">Order (1 runs first)</label>
      <input class="input" id="priority" name="priority" type="number" min="1" max="999" value="<?= e(old('priority', (string) ($rule['priority'] ?? 100))) ?>"<?= invalid('priority') ?>>
      <?= field_error('priority') ?>
    </div>
  </div>
  <label class="check"><input type="checkbox" name="is_active" value="1"<?= $active ? ' checked' : '' ?>> Rule is on</label>
  <div class="btn-row"><button class="btn btn--primary" type="submit"><?= $editing ? 'Save rule' : 'Create rule' ?></button></div>
</form>
