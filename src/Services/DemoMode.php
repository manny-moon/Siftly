<?php

declare(strict_types=1);

namespace Siftly\Services;

/**
 * Demo mode: overrides for showing the app off live, set from the Demo panel in the top bar.
 *
 * The mood and weather overrides live in the session only (nothing is saved), so logging out
 * or choosing "Automatic" puts things back. Level changes are real: DemoController writes an
 * 'adjust' row to the points ledger through XpService::adjustTo().
 *
 * Turn the whole thing off with 'demo_tools' => false in config.
 */
final class DemoMode
{
    public const MOODS = ['auto', 'calm', 'thrilled', 'worried'];
    public const WEATHER = ['auto' => null, 'clear' => 0.0, 'breezy' => 0.4, 'storm' => 1.0];

    public static function enabled(): bool
    {
        return (bool) config('app.demo_tools', false);
    }

    /** The current overrides: ['mood' => 'auto'|..., 'weather' => 'auto'|...]. */
    public static function overrides(): array
    {
        $saved = $_SESSION['demo'] ?? [];
        return [
            'mood' => in_array($saved['mood'] ?? '', self::MOODS, true) ? $saved['mood'] : 'auto',
            'weather' => array_key_exists($saved['weather'] ?? '', self::WEATHER) ? $saved['weather'] : 'auto',
        ];
    }

    public static function set(string $mood, string $weather): void
    {
        $_SESSION['demo'] = ['mood' => $mood, 'weather' => $weather];
    }

    /** Apply the overrides to StatsService::health() output. Marks the result so the mood line can say so. */
    public static function apply(array $health): array
    {
        if (!self::enabled()) {
            return $health;
        }
        $o = self::overrides();
        if ($o['mood'] !== 'auto') {
            $health['mood'] = $o['mood'];
            $health['demo'] = true;
        }
        if ($o['weather'] !== 'auto') {
            $health['storm'] = self::WEATHER[$o['weather']];
        }
        return $health;
    }
}
