<?php
/**
 * Dashboard.
 * @var string $firstName
 * @var array $week, $topSenders, $recommendations, $dueReminders, $endingDeals
 * @var array $today, $xp, $monster, $health (shared)
 */
$hour = (int) date('G');
$greeting = match (true) {
    $hour < 5 => 'Up late',
    $hour < 12 => 'Morning',
    $hour < 17 => 'Afternoon',
    default => 'Evening',
};
$maxDay = max(1, ...array_map(fn ($d) => max($d['received'], $d['archived']), $week));
$weekIn = array_sum(array_column($week, 'received'));
$weekOut = array_sum(array_column($week, 'archived'));
$maxSender = max(1, ...array_map(fn ($s) => (int) $s['n'], $topSenders ?: [['n' => 1]]));
$headline = match (true) {
    $today['received'] === 0 => "$greeting, $firstName. Not a single grain blew in today.",
    default => "$greeting, $firstName. " . plural($today['received'], 'new grain') . ' blew in today.',
};
?>
<section class="horizon" aria-labelledby="greeting">
  <div class="horizon__dunes"><?php require SIFTLY_ROOT . '/views/partials/dunes.php'; ?></div>
  <div class="horizon__greeting">
    <h1 id="greeting" data-split><?= e($headline) ?></h1>
    <p class="lede">
      <?php if ($today['unread'] === 0): ?>
        Clear skies. Nothing unread, so your monster is basking.
      <?php else: ?>
        <?= e(plural($today['unread'], 'unread email')) ?> waiting.
        Every archive is 5 points, and you're <?= e($xp['to_next']) ?> points from level <?= e($xp['level'] + 1) ?>.
      <?php endif; ?>
    </p>
    <ul class="today" aria-label="Today">
      <li><strong data-count="<?= e($today['received']) ?>"><?= e($today['received']) ?></strong> received</li>
      <li><strong data-count="<?= e($today['archived']) ?>"><?= e($today['archived']) ?></strong> archived</li>
      <li><strong data-count="<?= e($today['unread']) ?>"><?= e($today['unread']) ?></strong> unread</li>
      <li><strong data-count="<?= e($xp['today']) ?>"><?= e($xp['today']) ?></strong> points today</li>
    </ul>
    <div class="btn-row" style="margin-top: var(--s-5)">
      <a class="btn btn--primary" href="<?= e(url('inbox')) ?>"><?= icon('inbox') ?> Start sifting</a>
      <a class="btn" href="<?= e(url('deals')) ?>"><?= icon('tag') ?> See deals</a>
    </div>
  </div>
  <div class="horizon__monster">
    <?php require SIFTLY_ROOT . '/views/partials/monster.php'; ?>
  </div>
</section>

<div class="dash-grid">
  <section class="panel span-8" aria-labelledby="week-title" data-reveal>
    <div class="panel-title">
      <h2 id="week-title">This week</h2>
      <span class="subtle"><?= e($weekIn) ?> in, <?= e($weekOut) ?> sifted out</span>
    </div>
    <ul class="week-chart" data-week-chart>
      <?php foreach ($week as $day): ?>
        <li>
          <div class="bars">
            <span class="bar bar--in" style="--h: <?= e(round($day['received'] / $maxDay * 100)) ?>%" title="<?= e($day['received']) ?> received"></span>
            <span class="bar bar--out" style="--h: <?= e(round($day['archived'] / $maxDay * 100)) ?>%" title="<?= e($day['archived']) ?> archived"></span>
          </div>
          <span class="day"<?= $day['is_today'] ? ' data-today' : '' ?>>
            <?= e($day['label']) ?>
            <span class="visually-hidden">: <?= e($day['received']) ?> received, <?= e($day['archived']) ?> archived</span>
          </span>
        </li>
      <?php endforeach; ?>
    </ul>
    <ul class="legend" aria-hidden="true">
      <li><i style="background: var(--sand-3)"></i> Received</li>
      <li><i style="background: var(--accent)"></i> Archived</li>
    </ul>
  </section>

  <section class="panel span-4" aria-labelledby="streak-title" data-reveal>
    <div class="panel-title"><h2 id="streak-title">Streak</h2></div>
    <div class="streak">
      <?php require SIFTLY_ROOT . '/views/partials/hourglass.php'; ?>
      <div>
        <strong><?= e(plural($xp['streak'], 'day')) ?></strong>
        <p class="muted" style="margin:0">
          <?php if ($xp['today'] > 0): ?>
            Today counts. The hourglass refills at midnight.
          <?php elseif ($xp['streak'] > 0): ?>
            Sift one thing before midnight to keep it going. The sand is running.
          <?php else: ?>
            Archive anything today to start a streak.
          <?php endif; ?>
        </p>
      </div>
    </div>
  </section>

  <section class="panel span-7" aria-labelledby="recs-title" data-reveal>
    <div class="panel-title"><h2 id="recs-title">Worth doing next</h2></div>
    <ul class="list-plain">
      <?php foreach ($recommendations as $rec): ?>
        <li class="rec">
          <?= icon('spark') ?>
          <p><?= e($rec['text']) ?> <a href="<?= e($rec['link']) ?>"><?= e($rec['cta']) ?></a></p>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <section class="panel span-5" aria-labelledby="senders-title" data-reveal>
    <div class="panel-title">
      <h2 id="senders-title">Loudest senders</h2>
      <a href="<?= e(url('inbox')) ?>">Inbox</a>
    </div>
    <?php if ($topSenders === []): ?>
      <p class="muted">Your inbox is empty. Nobody is shouting.</p>
    <?php else: ?>
      <ul class="list-plain top-senders">
        <?php foreach ($topSenders as $s): ?>
          <li>
            <a href="<?= e(url('inbox', ['sender' => $s['sender_email']])) ?>"><?= e($s['sender_name'] ?: $s['sender_email']) ?></a>
            <span class="subtle"><?= e($s['n']) ?></span>
            <span class="meter" aria-hidden="true"><span style="--w: <?= e(round($s['n'] / $maxSender * 100)) ?>%"></span></span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="panel span-6" aria-labelledby="due-title" data-reveal>
    <div class="panel-title">
      <h2 id="due-title">Back from the dunes</h2>
      <a href="<?= e(url('reminders')) ?>">All snoozed</a>
    </div>
    <?php if ($dueReminders === []): ?>
      <p class="muted">No snoozed mail is due. Everything buried is staying buried for now.</p>
    <?php else: ?>
      <ul class="list-plain">
        <?php foreach ($dueReminders as $r): ?>
          <li>
            <a href="<?= e(url('inbox', ['action' => 'show', 'id' => $r['email_id']])) ?>"><?= e($r['subject']) ?></a>
            <p class="subtle" style="margin:0"><?= e($r['sender_name']) ?> · due <?= e(time_ago($r['remind_at'])) ?><?= $r['note'] ? ' · ' . e($r['note']) : '' ?></p>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="panel span-6" aria-labelledby="ending-title" data-reveal>
    <div class="panel-title">
      <h2 id="ending-title">Ending soon</h2>
      <a href="<?= e(url('deals')) ?>">All deals</a>
    </div>
    <?php if ($endingDeals === []): ?>
      <p class="muted">No deals end in the next three days. Your wallet can relax.</p>
    <?php else: ?>
      <ul class="list-plain">
        <?php foreach ($endingDeals as $d): ?>
          <li>
            <strong><?= e($d['store']) ?></strong> · <?= e($d['discount_label'] ?: $d['title']) ?>
            <p class="subtle" style="margin:0">Ends <?= e(time_until($d['expires_at'])) ?><?= $d['promo_code'] ? ' · code ' . e($d['promo_code']) : '' ?></p>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</div>
