<?php
/**
 * Scripts, in order: GSAP and the plugins we use (vendored, no CDN), then our motion modules.
 * Everything here is an enhancement: with JavaScript off the app still works through plain forms.
 */
$gsapFiles = ['gsap', 'ScrollTrigger', 'SplitText', 'Flip', 'Draggable', 'InertiaPlugin', 'Physics2DPlugin',
              'MorphSVGPlugin', 'CustomEase', 'DrawSVGPlugin', 'ScrambleTextPlugin'];
?>
<?php foreach ($gsapFiles as $file): ?>
<script src="<?= e(asset('vendor/gsap/' . $file . '.min.js')) ?>" defer></script>
<?php endforeach; ?>
<script src="<?= e(asset('js/motion/core.js')) ?>" defer></script>
<script src="<?= e(asset('js/motion/sand-field.js')) ?>" defer></script>
<script src="<?= e(asset('js/motion/monster.js')) ?>" defer></script>
<script src="<?= e(asset('js/motion/ambient.js')) ?>" defer></script>
<script src="<?= e(asset('js/motion/page.js')) ?>" defer></script>
<script src="<?= e(asset('js/motion/inbox.js')) ?>" defer></script>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
