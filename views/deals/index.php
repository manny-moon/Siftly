<?php
/**
 * Deals board. Codes are revealed with ScrambleText (page.js) and copied on click.
 * Deals about to expire are "dug up" by the monster; the rest sit buried in the sand.
 *
 * @var string $show, $q
 * @var array $tabs, $deals, $counts
 */
$countFor = ['active' => $counts['active'] ?? 0, 'saved' => $counts['saved'] ?? 0, 'expired' => $counts['expired'] ?? 0, 'all' => null];
?>
<div class="page-head">
  <div>
    <h1>Deals</h1>
    <p>
      <?php if (($counts['ending'] ?? 0) > 0): ?>
        <?= e(plural((int) $counts['ending'], 'deal')) ?> end in the next two days. <?= e($monster['name']) ?> has dug them up for you.
      <?php else: ?>
        Promo codes and offers the sieve caught. Save one for 8 points.
      <?php endif; ?>
    </p>
  </div>
  <div class="page-head__actions">
    <a class="btn btn--primary" href="<?= e(url('deals', ['action' => 'create'])) ?>"><?= icon('plus') ?> Add a deal</a>
  </div>
</div>

<form class="filters" method="get" action="<?= e(base_path() . '/index.php') ?>" role="search" aria-label="Filter deals">
  <input type="hidden" name="page" value="deals">
  <div class="filters__row">
    <fieldset class="chips">
      <legend class="visually-hidden">Show</legend>
      <?php foreach ($tabs as $key => $label): ?>
        <label class="chip">
          <input type="radio" name="show" value="<?= e($key) ?>"<?= $show === $key ? ' checked' : '' ?> data-autosubmit>
          <span><?= e($label) ?><?= $countFor[$key] !== null ? ' · ' . e((int) $countFor[$key]) : '' ?></span>
        </label>
      <?php endforeach; ?>
    </fieldset>
    <div class="field">
      <label for="dq" class="visually-hidden">Search deals</label>
      <input class="input" id="dq" name="q" type="search" maxlength="80" placeholder="Store, deal or code" value="<?= e($q) ?>">
    </div>
    <button class="btn" type="submit"><?= icon('search') ?> Search</button>
  </div>
</form>

<?php if ($deals === []): ?>
  <div class="panel empty">
    <?php require SIFTLY_ROOT . '/views/partials/empty-dune.php'; ?>
    <?php if ($q !== ''): ?>
      <h3>No deals match "<?= e($q) ?>"</h3>
      <p>Try a store name, or <a href="<?= e(url('deals', ['show' => $show])) ?>">clear the search</a>.</p>
    <?php elseif ($show === 'saved'): ?>
      <h3>Nothing saved yet</h3>
      <p>Save a live deal and it waits here until you use it.</p>
    <?php else: ?>
      <h3>No deals in the sand right now</h3>
      <p>When mail with a promo code arrives, the deal finder pins it here. You can also add one by hand.</p>
    <?php endif; ?>
  </div>
<?php else: ?>
  <ul class="deal-list" data-deal-list>
    <?php foreach ($deals as $d): ?>
      <?php
        $expires = $d['expires_at'] ? strtotime($d['expires_at']) : null;
        $expired = $expires !== null && $expires < time();
        $ending = !$expired && $expires !== null && $expires - time() < 48 * 3600 && in_array($d['status'], ['new', 'saved'], true);
        $done = in_array($d['status'], ['used', 'dismissed'], true);
      ?>
      <li class="deal<?= $expired || $done ? ' is-expired' : '' ?><?= $ending ? ' is-ending' : '' ?>" data-deal<?= $ending ? ' data-dig' : '' ?>>
        <div>
          <span class="deal__store"><?= e($d['store']) ?></span>
          <h2 class="deal__title"><?= e($d['title']) ?></h2>
          <div class="deal__meta">
            <?php if ($d['discount_label']): ?><span class="tag tag--deal"><?= e($d['discount_label']) ?></span><?php endif; ?>
            <?php if ($d['status'] === 'saved'): ?><span class="tag tag--ok"><?= icon('check') ?> Saved</span><?php endif; ?>
            <?php if ($done): ?><span class="tag"><?= e(ucfirst($d['status'])) ?></span><?php endif; ?>
            <?php if ($expires === null): ?>
              <span>No end date</span>
            <?php elseif ($expired): ?>
              <span class="tag tag--warn">Expired <?= e(time_ago($d['expires_at'])) ?></span>
            <?php else: ?>
              <span<?= $ending ? ' class="tag tag--warn"' : '' ?>><?= icon('clock') ?> Ends <?= e(time_until($d['expires_at'])) ?></span>
            <?php endif; ?>
            <?php if ($d['email_id']): ?>
              <a href="<?= e(url('inbox', ['action' => 'show', 'id' => $d['email_id']])) ?>">From this email</a>
            <?php endif; ?>
          </div>
        </div>
        <div class="deal__actions">
          <?php if ($d['promo_code']): ?>
            <button class="deal__code" type="button" data-copy="<?= e($d['promo_code']) ?>" data-scramble aria-label="Copy code <?= e($d['promo_code']) ?>">
              <?= icon('copy') ?> <span data-code-text><?= e($d['promo_code']) ?></span>
            </button>
          <?php endif; ?>
          <?php if (!$expired && $d['status'] === 'new'): ?>
            <form method="post" action="<?= e(url('deals', ['action' => 'save', 'id' => $d['id']])) ?>" data-xp-form>
              <?= csrf_field() ?>
              <button class="btn btn--primary btn--sm" type="submit"><?= icon('check') ?> Save (+8)<span class="visually-hidden">: <?= e($d['title']) ?></span></button>
            </form>
          <?php endif; ?>
          <?php if (!$done && $d['status'] === 'saved'): ?>
            <form method="post" action="<?= e(url('deals', ['action' => 'status', 'id' => $d['id']])) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="status" value="used">
              <button class="btn btn--sm" type="submit">Used it<span class="visually-hidden">: <?= e($d['title']) ?></span></button>
            </form>
          <?php endif; ?>
          <?php if (!$done): ?>
            <form method="post" action="<?= e(url('deals', ['action' => 'status', 'id' => $d['id']])) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="status" value="dismissed">
              <button class="btn btn--sm btn--ghost" type="submit">Dismiss<span class="visually-hidden">: <?= e($d['title']) ?></span></button>
            </form>
          <?php endif; ?>
          <a class="btn btn--sm btn--ghost" href="<?= e(url('deals', ['action' => 'edit', 'id' => $d['id']])) ?>"><?= icon('edit') ?><span class="visually-hidden">Edit <?= e($d['title']) ?></span></a>
          <form method="post" action="<?= e(url('deals', ['action' => 'delete', 'id' => $d['id']])) ?>" data-confirm="Delete this deal?">
            <?= csrf_field() ?>
            <input type="hidden" name="return" value="<?= e(url('deals', ['show' => $show])) ?>">
            <button class="btn btn--sm btn--ghost" type="submit"><?= icon('trash') ?><span class="visually-hidden">Delete <?= e($d['title']) ?></span></button>
          </form>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
