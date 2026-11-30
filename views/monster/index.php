<?php
/**
 * The monster's lair: the creature, its level, its badges and the shop.
 * @var array $items, $badges, $history
 * @var array $monster, $xp (shared)
 */
use Siftly\Services\MonsterShapes;

$formNames = ['mound' => 'a mound', 'creature' => 'a creature', 'guardian' => 'a guardian'];
$nextForm = match ($monster['form']) {
    'mound' => 'At level 5 it becomes a creature.',
    'creature' => 'At level 10 it becomes a guardian.',
    default => 'Fully grown. A guardian of the dunes.',
};
$kindWords = ['archive' => 'Archived', 'save_deal' => 'Saved a deal', 'unsubscribe' => 'Unsubscribed'];
$earned = count(array_filter($badges, fn ($b) => $b['earned_at'] !== null));
?>
<div class="lair">
  <section aria-labelledby="monster-title">
    <h1 id="monster-title" class="visually-hidden">Your monster</h1>
    <?php require SIFTLY_ROOT . '/views/partials/monster.php'; ?>
    <div class="panel" style="margin-top: var(--s-5)">
      <div class="panel-title">
        <h2>Level <span data-xp-level><?= e($xp['level']) ?></span></h2>
        <span class="subtle"><?= e($xp['into_level']) ?> / 100 XP</span>
      </div>
      <div class="level-meter" role="progressbar" aria-label="Progress to the next level" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= e($xp['progress']) ?>">
        <span style="--progress: <?= e($xp['progress']) ?>%" data-level-bar></span>
      </div>
      <p class="muted" style="margin-top: var(--s-3)">
        <?= e($monster['name']) ?> is <?= e($formNames[$monster['form']]) ?>. <?= e($nextForm) ?>
        You've earned <?= e($xp['total']) ?> points in total and have <strong><?= e($xp['spendable']) ?></strong> to spend.
      </p>
    </div>

    <form class="form panel" method="post" action="<?= e(url('monster', ['action' => 'rename'])) ?>" style="margin-top: var(--s-5)">
      <?= csrf_field() ?>
      <div class="panel-title"><h2>Name and species</h2></div>
      <div class="field-row">
        <div class="field">
          <label for="m-name">Name</label>
          <input class="input" id="m-name" name="name" required maxlength="40" value="<?= e($monster['name']) ?>">
        </div>
        <div class="field">
          <label for="m-species">Species</label>
          <select class="select" id="m-species" name="species">
            <?php foreach (['dune' => 'Dune (smooth and round)', 'scarab' => 'Scarab (horned)', 'fennec' => 'Fennec (big ears)'] as $value => $label): ?>
              <option value="<?= e($value) ?>"<?= $monster['species'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="btn-row"><button class="btn" type="submit">Save</button></div>
    </form>
  </section>

  <div class="stack">
    <section aria-labelledby="shop-title">
      <div class="panel-title">
        <h2 id="shop-title">Shop</h2>
        <span class="subtle"><strong class="price" data-xp-points><?= e($xp['spendable']) ?></strong> points to spend</span>
      </div>
      <ul class="shop">
        <?php foreach ($items as $item): ?>
          <?php
            $owned = (int) $item['owned'] === 1;
            $on = (int) $item['equipped'] === 1;
            $affordable = $xp['spendable'] >= (int) $item['price'];
          ?>
          <li class="shop-item<?= $on ? ' is-equipped' : '' ?>">
            <h3>
              <span>
                <?php if ($item['slot'] === 'tint'): ?>
                  <span class="swatch-dot" style="background: <?= e(MonsterShapes::tint($item['style'])[1]) ?>" aria-hidden="true"></span>
                <?php endif; ?>
                <?= e($item['name']) ?>
              </span>
              <span class="price"><?= e($item['price']) ?></span>
            </h3>
            <p><?= e($item['description']) ?></p>
            <div class="btn-row">
              <?php if ($owned): ?>
                <form method="post" action="<?= e(url('monster', ['action' => 'equip', 'id' => $item['id']])) ?>">
                  <?= csrf_field() ?>
                  <button class="btn btn--sm<?= $on ? ' btn--primary' : '' ?>" type="submit" aria-pressed="<?= $on ? 'true' : 'false' ?>">
                    <?= $on ? icon('check') . ' Wearing' : 'Wear it' ?><span class="visually-hidden">: <?= e($item['name']) ?></span>
                  </button>
                </form>
              <?php else: ?>
                <form method="post" action="<?= e(url('monster', ['action' => 'buy', 'id' => $item['id']])) ?>">
                  <?= csrf_field() ?>
                  <button class="btn btn--sm" type="submit"<?= $affordable ? '' : ' aria-disabled="true"' ?>>
                    Buy<span class="visually-hidden"> <?= e($item['name']) ?></span><?= $affordable ? '' : ' (need ' . e((int) $item['price'] - $xp['spendable']) . ' more)' ?>
                  </button>
                </form>
              <?php endif; ?>
              <span class="subtle"><?= e(ucfirst($item['slot'])) ?></span>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>

    <section aria-labelledby="badges-title">
      <div class="panel-title"><h2 id="badges-title">Badges</h2><span class="subtle"><?= e($earned) ?> of <?= e(count($badges)) ?></span></div>
      <ul class="badges">
        <?php foreach ($badges as $b): ?>
          <li class="badge-card<?= $b['earned_at'] ? '' : ' is-locked' ?>">
            <svg viewBox="0 0 40 40" aria-hidden="true" focusable="false">
              <path d="M20 3 L35 12 V28 L20 37 L5 28 V12 Z" fill="<?= $b['earned_at'] ? 'var(--sand-2)' : 'var(--dusk-3)' ?>" stroke="var(--sand-1)" stroke-width="1.5"/>
              <text x="20" y="25" text-anchor="middle" font-family="Gloock, serif" font-size="13" fill="var(--accent-ink)"><?= e($b['sort_order']) ?></text>
            </svg>
            <div>
              <strong><?= e($b['name']) ?></strong>
              <span><?= e($b['description']) ?><?= $b['earned_at'] ? ' Earned ' . e(time_ago($b['earned_at'])) . '.' : '' ?></span>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>

    <section class="panel" aria-labelledby="history-title">
      <div class="panel-title"><h2 id="history-title">Recent points</h2></div>
      <?php if ($history === []): ?>
        <p class="muted">No points yet. Archive an email to feed <?= e($monster['name']) ?> its first grain.</p>
      <?php else: ?>
        <ul class="list-plain">
          <?php foreach ($history as $h): ?>
            <li>
              <strong class="price">+<?= e($h['points']) ?></strong>
              <?= e($kindWords[$h['kind']]) ?>: <?= e($h['subject'] ?? $h['store'] ?? 'a deleted email') ?>
              <span class="subtle"> · <?= e(time_ago($h['created_at'])) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </div>
</div>
