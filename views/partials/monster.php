<?php
/**
 * The sand monster. Works in three layers:
 *   1. .monster-svg  a static vector body: the fallback if canvas or JavaScript is unavailable
 *   2. <canvas>      monster.js redraws the same silhouette as thousands of sand grains
 *   3. .monster-face crisp vector eyes, mouth and gear on top, so personality reads clearly
 * The status line under it states mood and level in words; the drawing is decoration.
 *
 * @var array $monster  name, species, form, level, mood, gear
 * @var array $xp       summary from XpService
 * @var string $size    'large' | 'dock' (optional)
 */
use Siftly\Services\MonsterShapes;
use Siftly\Services\StatsService;

$species = $monster['species'];
$form = $monster['form'];
$a = MonsterShapes::anchors($species, $form);
$gear = $monster['gear'] ?? [];
$tint = MonsterShapes::tint($gear['tint'] ?? null);
$config = [
    'species' => $species,
    'form' => $form,
    'mood' => $monster['mood'],
    'level' => $monster['level'],
    'tint' => $tint,
    'shapes' => MonsterShapes::forScript($species),
    'gear' => $gear,
];
$cx = 100;
$hatY = $a['hatY'];
$scarfY = $a['scarfY'];
$sw = $a['scarfW'];
$unread = $today['unread'] ?? 0;
$statusId = 'monster-status-' . ($size ?? 'large');
?>
<div class="monster-stage" data-monster="<?= e(json_encode($config, JSON_UNESCAPED_SLASHES)) ?>">
  <svg class="monster-svg" viewBox="0 0 200 200" aria-hidden="true" focusable="false">
    <defs>
      <linearGradient id="sand-fill" x1="0" y1="0" x2="0" y2="1">
        <stop offset="0" stop-color="<?= e($tint[0]) ?>"/>
        <stop offset="0.55" stop-color="<?= e($tint[1]) ?>"/>
        <stop offset="1" stop-color="<?= e($tint[3]) ?>"/>
      </linearGradient>
    </defs>
    <ellipse class="monster-shadow" cx="100" cy="185" rx="74" ry="6"/>
    <path class="monster-body" data-body d="<?= e(MonsterShapes::path($species, $form)) ?>"/>
  </svg>
  <canvas aria-hidden="true"></canvas>
  <svg class="monster-face" viewBox="0 0 200 200" aria-hidden="true" focusable="false">
    <g data-face>
      <g data-eyes>
        <?php foreach ([-1, 1] as $side): ?>
          <g class="eye" data-eye transform="translate(<?= $cx + $side * $a['eyeDx'] ?> <?= $a['eyeY'] ?>)">
            <ellipse rx="<?= $a['eyeR'] ?>" ry="<?= $a['eyeR'] * 1.25 ?>" fill="#2a1d14"/>
            <circle data-pupil cx="1.4" cy="-1.6" r="<?= max(1.4, $a['eyeR'] * 0.36) ?>" fill="#fff6e4"/>
          </g>
        <?php endforeach; ?>
      </g>
      <path data-mouth d="M<?= $cx - 6 ?> <?= $a['mouthY'] ?> Q<?= $cx ?> <?= $a['mouthY'] + ($monster['mood'] === 'worried' ? -4 : 5) ?> <?= $cx + 6 ?> <?= $a['mouthY'] ?>"
            fill="none" stroke="#2a1d14" stroke-width="2.4" stroke-linecap="round"/>
    </g>
    <g data-gear>
      <?php if (($gear['scarf'] ?? null) !== null): ?>
        <?php $scarfColor = $gear['scarf'] === 'ember' ? '#d9673f' : '#5fd0c4'; ?>
        <g data-scarf>
          <path d="M<?= $cx - $sw ?> <?= $scarfY - 3 ?> Q<?= $cx ?> <?= $scarfY + 7 ?> <?= $cx + $sw ?> <?= $scarfY - 3 ?> L<?= $cx + $sw - 2 ?> <?= $scarfY + 5 ?> Q<?= $cx ?> <?= $scarfY + 15 ?> <?= $cx - $sw + 2 ?> <?= $scarfY + 5 ?> Z" fill="<?= $scarfColor ?>"/>
          <path data-scarf-tail d="M<?= $cx + $sw * 0.45 ?> <?= $scarfY + 6 ?> l10 20 l-9 1 z" fill="<?= $scarfColor ?>"/>
        </g>
      <?php endif; ?>
      <?php if (($gear['hat'] ?? null) === 'straw'): ?>
        <g data-hat transform="translate(<?= $cx ?> <?= $hatY ?>)">
          <ellipse cx="0" cy="0" rx="34" ry="7" fill="#e9c77d" stroke="#9c6b34" stroke-width="1.5"/>
          <path d="M-17 -1 C-16 -18 16 -18 17 -1 Z" fill="#f1d592" stroke="#9c6b34" stroke-width="1.5"/>
          <path d="M-16 -5 Q0 -2 16 -5" stroke="#d9673f" stroke-width="3" fill="none"/>
        </g>
      <?php elseif (($gear['hat'] ?? null) === 'palm'): ?>
        <g data-hat transform="translate(<?= $cx ?> <?= $hatY ?>)" fill="#7fa65a" stroke="#4d6b34" stroke-width="1.2">
          <path d="M0 0 C-6 -14 -20 -20 -30 -16 C-20 -12 -10 -8 0 0 Z"/>
          <path d="M0 0 C6 -14 20 -20 30 -16 C20 -12 10 -8 0 0 Z"/>
          <path d="M0 0 C-4 -16 -2 -26 4 -30 C4 -20 4 -10 0 0 Z"/>
          <rect x="-16" y="-3" width="32" height="5" rx="2.5" fill="#c79a52" stroke="#8a6331"/>
        </g>
      <?php elseif (($gear['hat'] ?? null) === 'star'): ?>
        <g data-hat transform="translate(<?= $cx ?> <?= $hatY ?>)">
          <path d="M-18 0 Q0 -6 18 0" stroke="#f2dfb2" stroke-width="3" fill="none"/>
          <path d="M0 -20 l3.5 7 7.7 1.1 -5.6 5.4 1.3 7.6 L0 -2.5 l-6.9 3.6 1.3-7.6 -5.6-5.4 7.7-1.1z" fill="#ffe08a" stroke="#c99a3d" stroke-width="1"/>
        </g>
      <?php endif; ?>
      <?php if (($gear['charm'] ?? null) === 'scarab'): ?>
        <g data-charm transform="translate(<?= $cx + 52 ?> 176)">
          <ellipse rx="7" ry="5.5" fill="#2f8f86" stroke="#164c47" stroke-width="1.2"/>
          <path d="M0 -5.5 V5.5 M-7 -1 h-3 M7 -1 h3 M-6 3 l-3 2 M6 3 l3 2" stroke="#164c47" stroke-width="1.2"/>
          <circle cy="-7" r="2.6" fill="#164c47"/>
        </g>
      <?php endif; ?>
    </g>
  </svg>
</div>
<div class="monster-caption">
  <strong><?= e($monster['name']) ?></strong>
  <p id="<?= e($statusId) ?>" role="status" data-monster-status>
    <span class="mood" data-mood="<?= e($monster['mood']) ?>">Level <?= e($monster['level']) ?> <?= e($species) ?> <?= e($form) ?>.</span>
    <?= e(StatsService::moodLine($monster['mood'], $monster['name'], (int) $unread)) ?>
  </p>
</div>
