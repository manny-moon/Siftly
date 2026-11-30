<?php
/**
 * Inbox list with filters. The list sits in a "sieve": archived mail falls through its mesh
 * into the monster dock. Every action is a real form, so it all works without JavaScript.
 *
 * @var array $filters, $views, $flags, $emails, $senders, $categories
 * @var int $total, $page, $pages
 * @var bool $filtered
 */
$view = $filters['view'];
$query = array_filter([
    'view' => $view !== 'inbox' ? $view : null,
    'q' => $filters['q'] ?: null,
    'sender' => $filters['sender'] ?: null,
    'from' => $filters['from'] ?: null,
    'to' => $filters['to'] ?: null,
    'category' => $filters['category'] ?: null,
] + array_map(fn ($on) => $on ? '1' : null, array_intersect_key($filters, $flags)));
$returnTo = url('inbox', $query + ($page > 1 ? ['p' => $page] : []));
?>
<div class="page-head">
  <div>
    <h1><?= e($views[$view]) ?></h1>
    <p>
      <?php if ($view === 'inbox'): ?>
        <?= e(plural($total, 'email')) ?> <?= $filtered ? 'match your filters' : 'still in the sieve' ?>. Archive one for 5 points, or drag it onto <?= e($monster['name']) ?>.
      <?php else: ?>
        <?= e(plural($total, 'email')) ?><?= $filtered ? ' match your filters' : '' ?>.
      <?php endif; ?>
    </p>
  </div>
  <div class="page-head__actions">
    <form method="post" action="<?= e(url('inbox', ['action' => 'sync'])) ?>" class="inline">
      <?= csrf_field() ?>
      <input type="hidden" name="return" value="<?= e($returnTo) ?>">
      <button class="btn" type="submit"><?= icon('refresh') ?> Check for mail</button>
    </form>
    <form method="post" action="<?= e(url('inbox', ['action' => 'rules'])) ?>" class="inline">
      <?= csrf_field() ?>
      <input type="hidden" name="return" value="<?= e($returnTo) ?>">
      <button class="btn" type="submit"><?= icon('rules') ?> Run my rules</button>
    </form>
    <a class="btn" href="<?= e(url('import')) ?>"><?= icon('upload') ?> Import</a>
    <a class="btn btn--primary" href="<?= e(url('inbox', ['action' => 'create'])) ?>"><?= icon('plus') ?> Add email</a>
  </div>
</div>

<div class="inbox-layout">
  <div>
    <form class="filters" method="get" action="<?= e(base_path() . '/index.php') ?>" role="search" aria-label="Filter mail" data-filters>
      <input type="hidden" name="page" value="inbox">
      <div class="filters__row">
        <div class="field">
          <label for="f-view">Show</label>
          <select class="select" id="f-view" name="view">
            <?php foreach ($views as $key => $label): ?>
              <option value="<?= e($key) ?>"<?= $view === $key ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field" style="flex-grow: 2">
          <label for="f-q">Search</label>
          <input class="input" id="f-q" name="q" type="search" maxlength="100" placeholder="Subject, sender or words inside" value="<?= e($filters['q']) ?>">
        </div>
      </div>
      <details class="filters__more"<?= ($filters['sender'] || $filters['from'] || $filters['to'] || $filters['category']) ? ' open' : '' ?>>
        <summary>More filters: sender, dates, category</summary>
        <div class="filters__row">
          <div class="field">
            <label for="f-sender">Sender</label>
            <select class="select" id="f-sender" name="sender">
              <option value="">Anyone</option>
              <?php foreach ($senders as $s): ?>
                <option value="<?= e($s['sender_email']) ?>"<?= $filters['sender'] === $s['sender_email'] ? ' selected' : '' ?>><?= e(($s['sender_name'] ?: $s['sender_email']) . ' (' . $s['n'] . ')') ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="f-from">From date</label>
            <input class="input" id="f-from" name="from" type="date" value="<?= e($filters['from']) ?>">
          </div>
          <div class="field">
            <label for="f-to">To date</label>
            <input class="input" id="f-to" name="to" type="date" value="<?= e($filters['to']) ?>">
          </div>
          <div class="field">
            <label for="f-cat">Category</label>
            <select class="select" id="f-cat" name="category">
              <option value="">Any</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= e($c['id']) ?>"<?= $filters['category'] === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </details>
      <fieldset class="chips">
        <legend class="visually-hidden">Only show</legend>
        <?php foreach ($flags as $key => $label): ?>
          <label class="chip">
            <input type="checkbox" name="<?= e($key) ?>" value="1"<?= $filters[$key] ? ' checked' : '' ?>>
            <span><?= e($label) ?></span>
          </label>
        <?php endforeach; ?>
        <button class="btn btn--sm btn--primary" type="submit"><?= icon('search') ?> Filter</button>
        <?php if ($filtered || $view !== 'inbox'): ?>
          <a class="btn btn--sm btn--ghost" href="<?= e(url('inbox')) ?>">Clear</a>
        <?php endif; ?>
      </fieldset>
    </form>

    <section class="sieve" aria-labelledby="list-title" data-sieve>
      <div class="sieve__head">
        <h2 id="list-title" class="visually-hidden">Messages</h2>
        <span><?= $total === 0 ? 'Nothing here' : e('Showing ' . (($page - 1) * 25 + 1) . '–' . min($total, $page * 25) . ' of ' . $total) ?></span>
        <a href="<?= e(url('categories')) ?>"><?= icon('folder') ?> Categories</a>
      </div>

      <?php if ($emails === []): ?>
        <div class="empty">
          <?php require SIFTLY_ROOT . '/views/partials/empty-dune.php'; ?>
          <?php if ($filtered): ?>
            <h3>Nothing matches</h3>
            <p>No grains fit those filters. Loosen one, or <a href="<?= e(url('inbox')) ?>">clear them all</a>.</p>
          <?php elseif ($view === 'inbox'): ?>
            <h3>Inbox zero. Clear skies.</h3>
            <p><?= e($monster['name']) ?> has nothing to eat, and is pretending not to mind. Check for new mail or import some.</p>
          <?php elseif ($view === 'snoozed'): ?>
            <h3>Nothing buried</h3>
            <p>Snooze an email from its page and it hides here until it's due.</p>
          <?php else: ?>
            <h3>Nothing here yet</h3>
            <p>Archived mail lands here so you can always find it again.</p>
          <?php endif; ?>
        </div>
      <?php else: ?>
        <ul class="mail-list" data-mail-list>
          <?php foreach ($emails as $m): ?>
            <?php $unread = (int) $m['is_read'] === 0; ?>
            <li class="mail<?= $unread ? ' is-unread' : '' ?>" data-mail data-id="<?= e($m['id']) ?>" data-flip-id="mail-<?= e($m['id']) ?>">
              <span class="mail__dot" aria-hidden="true"></span>
              <div class="mail__main">
                <div class="mail__top">
                  <span class="mail__from"><?= e($m['sender_name'] ?: $m['sender_email']) ?></span>
                  <time class="mail__time" datetime="<?= e(date('c', strtotime($m['received_at']))) ?>"><?= e(time_ago($m['received_at'])) ?></time>
                </div>
                <a class="mail__subject" href="<?= e(url('inbox', ['action' => 'show', 'id' => $m['id']])) ?>">
                  <?php if ($unread): ?><span class="visually-hidden">Unread: </span><?php endif; ?><?= e($m['subject']) ?>
                </a>
                <p class="mail__snippet"><?= e(preg_replace('/\s+/', ' ', $m['snippet'])) ?></p>
                <?php require SIFTLY_ROOT . '/views/inbox/_tags.php'; ?>
              </div>
              <div class="mail__actions">
                <?php if ((int) $m['is_archived'] === 0): ?>
                  <form method="post" action="<?= e(url('inbox', ['action' => 'archive', 'id' => $m['id']])) ?>" data-archive-form>
                    <?= csrf_field() ?>
                    <input type="hidden" name="return" value="<?= e($returnTo) ?>">
                    <button class="btn btn--sm" type="submit"><?= icon('archive') ?> Archive<span class="visually-hidden">: <?= e($m['subject']) ?></span></button>
                  </form>
                <?php else: ?>
                  <form method="post" action="<?= e(url('inbox', ['action' => 'unarchive', 'id' => $m['id']])) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="return" value="<?= e($returnTo) ?>">
                    <button class="btn btn--sm btn--ghost" type="submit"><?= icon('undo') ?> Unarchive<span class="visually-hidden">: <?= e($m['subject']) ?></span></button>
                  </form>
                <?php endif; ?>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
        <?php if ($pages > 1): ?>
          <nav class="pagination" aria-label="Pages">
            <?php if ($page > 1): ?>
              <a class="btn btn--sm" href="<?= e(url('inbox', $query + ['p' => $page - 1])) ?>" rel="prev"><?= icon('arrow-left') ?> Newer</a>
            <?php else: ?><span></span><?php endif; ?>
            <span>Page <?= e($page) ?> of <?= e($pages) ?></span>
            <?php if ($page < $pages): ?>
              <a class="btn btn--sm" href="<?= e(url('inbox', $query + ['p' => $page + 1])) ?>" rel="next">Older</a>
            <?php else: ?><span></span><?php endif; ?>
          </nav>
        <?php endif; ?>
      <?php endif; ?>
    </section>
  </div>

  <aside class="dock" aria-label="Your monster" data-dock>
    <div class="dock__sieve" aria-hidden="true" data-sieve-mesh></div>
    <?php $size = 'dock'; require SIFTLY_ROOT . '/views/partials/monster.php'; ?>
    <p class="dock__hint">Archived mail falls through the sieve. Drag a message here to feed <?= e($monster['name']) ?>.</p>
  </aside>
</div>
