<?php /** Edit one category. @var array $category */ ?>
<div class="page-head">
  <div><h1>Edit "<?= e($category['name']) ?>"</h1></div>
  <div class="page-head__actions"><a class="btn btn--ghost" href="<?= e(url('categories')) ?>"><?= icon('arrow-left') ?> Categories</a></div>
</div>
<form class="form panel" method="post" action="<?= e(url('categories', ['action' => 'edit', 'id' => $category['id']])) ?>" novalidate>
  <?= csrf_field() ?>
  <div class="field">
    <label for="name">Name</label>
    <input class="input" id="name" name="name" required maxlength="40" value="<?= e(old('name', $category['name'])) ?>"<?= invalid('name') ?>>
    <?= field_error('name') ?>
  </div>
  <?php $selected = old('color', $category['color']); require SIFTLY_ROOT . '/views/categories/_color.php'; ?>
  <div class="btn-row"><button class="btn btn--primary" type="submit">Save</button></div>
</form>
