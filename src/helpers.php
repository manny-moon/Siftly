<?php

// plain functions because templates call these constantly (e(), url(), asset())

declare(strict_types=1);

use Siftly\Core\Csrf;
use Siftly\Core\Session;

// loaded config lives here so any class can read it
function config_store(?array $set = null): array
{
    static $config = [];
    if ($set !== null) {
        $config = $set;
    }
    return $config;
}

// dot notation, e.g. config('db.host')
function config(string $key, mixed $default = null): mixed
{
    $value = config_store();
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

// the folder the app runs from, like "/siftly", or "" at the web root.
// worked out from the script path so any folder works
function base_path(): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $dir = rtrim($dir, '/');
    return $dir === '.' ? '' : $dir;
}

// url('inbox', ['id' => 4]) => /siftly/index.php?page=inbox&id=4
function url(string $page = 'dashboard', array $params = []): string
{
    $query = http_build_query(['page' => $page] + $params);
    return base_path() . '/index.php?' . $query;
}

// adds a version stamp so browsers pick up changes
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = SIFTLY_ROOT . '/assets/' . $path;
    $version = is_file($file) ? (string) filemtime($file) : '1';
    return base_path() . '/assets/' . $path . '?v=' . $version;
}

// escape anything printed into html. every dynamic value goes through this
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $location): never
{
    header('Location: ' . $location);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

// our fetch() calls ask for json
function wants_json(): bool
{
    return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_THROW_ON_ERROR);
    exit;
}

function input(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

// 0 when it's missing or not a number
function input_id(string $key = 'id'): int
{
    $value = $_POST[$key] ?? $_GET[$key] ?? '';
    return (is_string($value) && ctype_digit($value)) ? (int) $value : 0;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

// shows once on the next page. types: success, error, info
function flash(string $type, string $message): void
{
    Session::flash($type, $message);
}

// re-showing a form after validation fails: controllers call form_state($_POST, $errors) and
// render the same view, templates read it back with old() and field_error()
function form_state(?array $old = null, ?array $errors = null): array
{
    static $state = ['old' => [], 'errors' => []];
    if ($old !== null) {
        $state['old'] = $old;
    }
    if ($errors !== null) {
        $state['errors'] = $errors;
    }
    return $state;
}

// the posted value if the form's being re-shown, otherwise the default (usually the saved record)
function old(string $key, mixed $default = ''): string
{
    $old = form_state()['old'];
    $value = array_key_exists($key, $old) ? $old[$key] : $default;
    return is_scalar($value) || $value === null ? (string) $value : '';
}

// error text for one field, tied to its input with aria-describedby
function field_error(string $field): string
{
    $message = form_state()['errors'][$field] ?? null;
    if ($message === null) {
        return '';
    }
    return '<p class="field-error" id="' . e($field) . '-error">' . e($message) . '</p>';
}

function invalid(string $field): string
{
    return isset(form_state()['errors'][$field])
        ? ' aria-invalid="true" aria-describedby="' . e($field) . '-error"'
        : '';
}

// svg from the sprite in views/partials/icons.php
function icon(string $name, string $label = ''): string
{
    $a11y = $label === '' ? ' aria-hidden="true"' : ' role="img" aria-label="' . e($label) . '"';
    return '<svg class="icon"' . $a11y . '><use href="#i-' . e($name) . '"></use></svg>';
}

// rough time of day for the sky color. js fixes it up with the visitor's own clock
function sky_phase(?int $hour = null): string
{
    $hour ??= (int) date('G');
    return match (true) {
        $hour >= 5 && $hour < 8 => 'dawn',
        $hour >= 8 && $hour < 16 => 'day',
        $hour >= 16 && $hour < 19 => 'golden',
        $hour >= 19 && $hour < 21 => 'dusk',
        default => 'night',
    };
}

// only paths on this site, never another domain
function safe_return(?string $target, string $fallback): string
{
    if (is_string($target) && str_starts_with($target, '/') && !str_starts_with($target, '//') && !str_contains($target, '\\')) {
        return $target;
    }
    return $fallback;
}

// "3h ago", "yesterday", "Nov 12"
function time_ago(?string $datetime): string
{
    if ($datetime === null || $datetime === '') {
        return '';
    }
    $time = strtotime($datetime);
    if ($time === false) {
        return '';
    }
    $diff = time() - $time;
    if ($diff < 0) {
        return time_until($datetime);
    }
    return match (true) {
        $diff < 60 => 'just now',
        $diff < 3600 => intdiv($diff, 60) . 'm ago',
        $diff < 86400 => intdiv($diff, 3600) . 'h ago',
        $diff < 172800 => 'yesterday',
        $diff < 604800 => intdiv($diff, 86400) . 'd ago',
        default => date('M j', $time),
    };
}

// "in 3h", "tomorrow", "in 2 days", for things like deal expiry
function time_until(?string $datetime): string
{
    if ($datetime === null || $datetime === '') {
        return '';
    }
    $time = strtotime($datetime);
    if ($time === false) {
        return '';
    }
    $diff = $time - time();
    if ($diff <= 0) {
        return 'expired';
    }
    return match (true) {
        $diff < 3600 => 'in ' . max(1, intdiv($diff, 60)) . 'm',
        $diff < 86400 => 'in ' . intdiv($diff, 3600) . 'h',
        $diff < 172800 => 'tomorrow',
        $diff < 604800 => 'in ' . intdiv($diff, 86400) . ' days',
        default => date('M j', $time),
    };
}

// mysql datetime to what a datetime-local input wants
function datetime_local(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $time = strtotime($datetime);
    return $time ? date('Y-m-d\TH:i', $time) : '';
}

function plural(int $count, string $singular, ?string $plural = null): string
{
    return $count . ' ' . ($count === 1 ? $singular : ($plural ?? $singular . 's'));
}

function nav_current(string $page, string $current): string
{
    return $page === $current ? ' aria-current="page"' : '';
}
