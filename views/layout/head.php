<?php
/** Shared <head> for both layouts. $title is optional. */
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<meta name="theme-color" content="#f4ead9">
<meta name="description" content="Siftly sifts your inbox: junk falls through, deals and real mail stay, and a sand monster grows every time you clean up.">
<title><?= e(isset($title) && $title !== '' ? $title . ' · Siftly' : 'Siftly') ?></title>
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="preload" href="<?= e(base_path() . '/assets/fonts/gloock-latin-400-normal.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<script src="<?= e(asset('js/boot.js')) ?>"></script>
