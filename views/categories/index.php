<?php /** Categories list + add form. @var array $categories */ ?>
<div class="page-head">
  <div>
    <h1>Categories</h1>
    <p>Your own piles. File mail by hand or let a rule do it.</p>
  </div>
  <div class="page-head__actions"><a class="btn btn--ghost" href="<?= e(url('inbox')) ?>"><?= icon('arrow-left') ?> Inbox</a></div>
</div>

<div class="dash-grid">
  <section class="span-7" aria-labelledby="cat-list">
    <h2 id="cat-list" class="visually-hidden">Your categories</h2>
    <?php if ($categories === []): ?>
      <div class="panel empty">
        <?php require SIFTLY_ROOT . '/views/partials/empty-dune.php'; ?>
        <h3>No categories yet</h3>
        <p>Make one on the right. "School" and "Shopping" are popular starters.</p>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <caption class="visually-hidden">Categories and how many inbox emails each has</caption>
          <thead><tr><th scope="col">Name</th><th scope="col" class="num">In inbox</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
          <tbody>
            <?php foreach ($categories as $c): ?>
              <tr>
                <td><a class="tag tag--cat swatch-<?= e($c['color']) ?>" href="<?= e(url('inbox', ['category' => $c['id']])) ?>"><?= e($c['name']) ?></a></td>
                <td class="num"><?= e($c['email_count']) ?></td>
                <td>
                  <div class="btn-row">
                    <a class="btn btn--sm" href="<?= e(url('categories', ['action' => 'edit', 'id' => $c['id']])) ?>"><?= icon('edit') ?> Edit<span class="visually-hidden"> <?= e($c['name']) ?></span></a>
                    <form method="post" action="<?= e(url('categories', ['action' => 'delete', 'id' => $c['id']])) ?>" class="inline" data-confirm="Delete the &quot;<?= e($c['name']) ?>&quot; category? Its emails stay, uncategorised.">
                      <?= csrf_field() ?>
                      <button class="btn btn--sm btn--danger" type="submit"><?= icon('trash') ?> Delete<span class="visually-hidden"> <?= e($c['name']) ?></span></button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="panel span-5" aria-labelledby="cat-new">
    <div class="panel-title"><h2 id="cat-new">New category</h2></div>
    <form class="form" method="post" action="<?= e(url('categories', ['action' => 'create'])) ?>" novalidate>
      <?= csrf_field() ?>
      <div class="field">
        <label for="name">Name</label>
        <input class="input" id="name" name="name" required maxlength="40" value="<?= e(old('name')) ?>"<?= invalid('name') ?>>
        <?= field_error('name') ?>
      </div>
      <?php $selected = old('color', 'dune'); require SIFTLY_ROOT . '/views/categories/_color.php'; ?>
      <button class="btn btn--primary" type="submit"><?= icon('plus') ?> Add category</button>
    </form>
  </section>
</div>
