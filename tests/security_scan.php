<?php

// static security checks: php tests/security_scan.php
// 1. every <?= in a template goes through e() (or a helper that escapes), or prints a number
//    worked out in the template
// 2. every post form has csrf_field()
// 3. no sql string has request input ($_GET/$_POST/input()) glued into it

declare(strict_types=1);

$root = dirname(__DIR__);
$problems = [];

// helpers that escape their own output (see src/helpers.php), plus the layout's rendered page
$safe = '/^(e|csrf_field|icon|field_error|invalid|nav_current|\$checked|\$sel)\(|^\$content$/';
// numbers worked out in templates (svg coordinates, counters) that can't hold user text
$numeric = '/^(\$cx|\$a\[|\$hatY|\$scarfY|\$sw|\$side|\$scarfColor|max\(|round\()/';

$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/views'));
foreach ($it as $file) {
    if ($file->getExtension() !== 'php') {
        continue;
    }
    $code = file_get_contents($file->getPathname());
    $rel = substr(strtr($file->getPathname(), '\\', '/'), strlen($root) + 1);

    preg_match_all('/<\?=\s*(.+?)\s*\?>/s', $code, $m);
    foreach ($m[1] as $expr) {
        if (preg_match($safe, $expr) || preg_match($numeric, $expr)) {
            continue;
        }
        // "condition ? ' selected' : ''" only ever prints one of two fixed strings
        if (preg_match("/\?\s*'[^']*'\s*:\s*'[^']*'$/", $expr)) {
            continue;
        }
        // same for ternaries where both sides are string literals or e()/icon() calls
        $stripped = preg_replace(["/'(?:[^'\\\\]|\\\\.)*'/", '/"(?:[^"\\\\]|\\\\.)*"/', '/\b(e|icon|plural)\([^()]*(\([^()]*\))?[^()]*\)/'], ['S', 'S', 'S'], $expr);
        if (preg_match('/^[^?]+\?\s*S(\s*\.\s*S)*\s*:\s*S(\s*\.\s*S)*$/', $stripped)) {
            continue;
        }
        $problems[] = "$rel: unescaped output <?= $expr ?>";
    }

    $posts = preg_match_all('/<form[^>]*method="post"/i', $code);
    $tokens = substr_count($code, 'csrf_field()');
    if ($posts > $tokens) {
        $problems[] = "$rel: $posts POST forms but only $tokens csrf_field() calls";
    }
}

$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/src'));
foreach ($it as $file) {
    if ($file->getExtension() !== 'php') {
        continue;
    }
    foreach (file($file->getPathname()) as $n => $line) {
        if (preg_match('/(SELECT|INSERT|UPDATE|DELETE)\b/i', $line) && preg_match('/\$_(GET|POST|REQUEST)|input\(/', $line)) {
            $problems[] = basename($file->getPathname()) . ':' . ($n + 1) . ': SQL next to request input: ' . trim($line);
        }
    }
}

echo $problems === [] ? "Security scan: clean\n" : implode("\n", $problems) . "\n";
exit($problems === [] ? 0 : 1);
