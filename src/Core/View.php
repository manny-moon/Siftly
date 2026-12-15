<?php

declare(strict_types=1);

namespace Siftly\Core;

// renders a template from /views inside a layout. templates get plain variables
// and escape everything with e()
final class View
{
    // stuff every template gets (current user, page name, points...)
    private static array $shared = [];

    public static function share(string $key, mixed $value): void
    {
        self::$shared[$key] = $value;
    }

    public static function render(string $template, array $data = [], string $layout = 'app'): void
    {
        $content = self::capture($template, $data);
        $flashes = Session::takeFlashes();

        if ($layout === '') {
            echo $content;
            return;
        }
        echo self::capture('layout/' . $layout, $data + [
            'content' => $content,
            'flashes' => $flashes,
        ]);
    }

    // also used for partials inside templates
    public static function capture(string $template, array $data = []): string
    {
        $file = SIFTLY_ROOT . '/views/' . $template . '.php';
        if (!preg_match('#^[a-z0-9/_-]+$#', $template) || !is_file($file)) {
            throw new \RuntimeException("View not found: $template");
        }
        extract(self::$shared + $data, EXTR_SKIP);
        ob_start();
        try {
            require $file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }

    public static function partial(string $template, array $data = []): string
    {
        return self::capture($template, $data);
    }
}
