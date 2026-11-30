<?php
/**
 * Streak hourglass. The top bulb holds what's left of today; page.js draws the glass with
 * DrawSVG, drains it in real time, and flips/refills it at midnight.
 */
$dayLeft = 1 - (time() - strtotime('today')) / 86400;
$fill = 46 * (1 - $dayLeft);
?>
<svg viewBox="0 0 84 120" aria-hidden="true" focusable="false" data-hourglass data-day-left="<?= e(round($dayLeft, 3)) ?>">
  <defs>
    <clipPath id="hg-top"><path d="M17 14 C17 40 38 50 42 60 C46 50 67 40 67 14 Z"/></clipPath>
    <clipPath id="hg-bottom"><path d="M42 60 C38 70 17 80 17 106 L67 106 C67 80 46 70 42 60 Z"/></clipPath>
  </defs>
  <g clip-path="url(#hg-top)"><rect data-sand-top x="10" y="<?= e(round(14 + $fill, 1)) ?>" width="64" height="50" fill="var(--sand-2)"/></g>
  <g clip-path="url(#hg-bottom)"><rect data-sand-bottom x="10" y="<?= e(round(106 - $fill, 1)) ?>" width="64" height="50" fill="var(--sand-3)"/></g>
  <line data-stream x1="42" y1="59" x2="42" y2="105" stroke="var(--sand-1)" stroke-width="1.3" stroke-dasharray="2 4"/>
  <path data-glass d="M17 14 C17 40 38 50 42 60 C46 50 67 40 67 14 M17 106 C17 80 38 70 42 60 C46 70 67 80 67 106" fill="none" stroke="var(--ink-2)" stroke-width="2" stroke-linecap="round"/>
  <path data-frame d="M10 11 H74 M10 109 H74" stroke="var(--sand-1)" stroke-width="4" stroke-linecap="round"/>
</svg>
