<?php
/**
 * Add or edit a deal.
 * @var array|null $deal
 */
$editing = $deal !== null;
$action = $editing ? url('deals', ['action' => 'edit', 'id' => $deal['id']]) : url('deals', ['action' => 'create']);
?>
<div class="page-head">
  <div>
    <h1><?= $editing ? 'Edit deal' : 'Add a deal' ?></h1>
  </div>
  <div class="page-head__actions"><a class="btn btn--ghost" href="<?= e(url('deals')) ?>"><?= icon('arrow-left') ?> Deals</a></div>
</div>

<form class="form form--wide panel" method="post" action="<?= e($action) ?>" novalidate>
  <?= csrf_field() ?>
  <div class="field-row">
    <div class="field">
      <label for="store">Store</label>
      <input class="input" id="store" name="store" required maxlength="120" value="<?= e(old('store', $deal['store'] ?? '')) ?>"<?= invalid('store') ?>>
      <?= field_error('store') ?>
    </div>
    <div class="field">
      <label for="title">What the deal is</label>
      <input class="input" id="title" name="title" required maxlength="190" placeholder="25% off sneakers" value="<?= e(old('title', $deal['title'] ?? '')) ?>"<?= invalid('title') ?>>
      <?= field_error('title') ?>
    </div>
  </div>
  <div class="field-row">
    <div class="field">
      <label for="promo_code">Promo code (optional)</label>
      <input class="input mono" id="promo_code" name="promo_code" maxlength="60" autocapitalize="characters" value="<?= e(old('promo_code', $deal['promo_code'] ?? '')) ?>"<?= invalid('promo_code') ?>>
      <?= field_error('promo_code') ?>
    </div>
    <div class="field">
      <label for="discount_label">Discount (optional)</label>
      <input class="input" id="discount_label" name="discount_label" maxlength="60" placeholder="25% off" value="<?= e(old('discount_label', $deal['discount_label'] ?? '')) ?>"<?= invalid('discount_label') ?>>
      <?= field_error('discount_label') ?>
    </div>
    <div class="field">
      <label for="expires_at">Ends (optional)</label>
      <input class="input" id="expires_at" name="expires_at" type="datetime-local" value="<?= e(old('expires_at', datetime_local($deal['expires_at'] ?? null))) ?>"<?= invalid('expires_at') ?>>
      <?= field_error('expires_at') ?>
    </div>
  </div>
  <?php if ($editing): ?>
    <div class="field" style="max-width: 16rem">
      <label for="status">Status</label>
      <select class="select" id="status" name="status"<?= invalid('status') ?>>
        <?php foreach (['new' => 'Live', 'saved' => 'Saved', 'used' => 'Used', 'dismissed' => 'Dismissed'] as $value => $label): ?>
          <option value="<?= e($value) ?>"<?= old('status', $deal['status']) === $value ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <?= field_error('status') ?>
    </div>
  <?php endif; ?>
  <div class="btn-row"><button class="btn btn--primary" type="submit"><?= $editing ? 'Save deal' : 'Add deal' ?></button></div>
</form>
