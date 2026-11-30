<?php

declare(strict_types=1);

namespace Siftly\Services;

/**
 * MonsterShapes: the sand monster's silhouettes and where its face and gear sit.
 *
 * One SVG path per species (dune, scarab, fennec) and form (mound, creature, guardian),
 * all on a 200x200 canvas with the ground at y=182. The same paths feed the static SVG
 * fallback (PHP) and the sand-grain renderer (JavaScript samples points inside them).
 */
final class MonsterShapes
{
    public const FORMS = ['mound', 'creature', 'guardian'];

    private const PATHS = [
        'dune' => [
            'mound' => 'M20 182 C26 156 52 116 100 108 C148 116 174 156 180 182 C150 186 128 180 100 184 C72 180 50 186 20 182 Z',
            'creature' => 'M48 182 C40 160 40 130 50 108 C56 92 70 72 100 70 C130 72 144 92 150 108 C160 130 160 160 152 182 C140 187 130 177 122 183 C112 189 88 189 78 183 C70 177 60 187 48 182 Z',
            'guardian' => 'M30 182 C26 150 34 120 54 104 C48 90 52 74 64 66 C72 50 86 36 100 30 C114 36 128 50 136 66 C148 74 152 90 146 104 C166 120 174 150 170 182 C150 188 134 176 120 184 C108 190 92 190 80 184 C66 176 50 188 30 182 Z',
        ],
        'scarab' => [
            'mound' => 'M22 182 C28 152 56 120 86 113 L90 100 L97 111 C99 110 101 110 103 111 L110 100 L114 113 C144 120 172 152 178 182 C150 186 128 180 100 184 C72 180 50 186 22 182 Z',
            'creature' => 'M44 182 C34 150 40 116 62 100 C70 94 80 90 90 88 L84 58 L100 80 L116 58 L110 88 C120 90 130 94 138 100 C160 116 166 150 156 182 C140 188 126 178 118 184 C108 190 92 190 82 184 C74 178 60 188 44 182 Z',
            'guardian' => 'M28 182 C20 146 32 112 58 96 C66 90 76 86 86 84 L78 38 L100 70 L122 38 L114 84 C124 86 134 90 142 96 C168 112 180 146 172 182 C152 190 136 176 122 184 C108 192 92 192 78 184 C64 176 48 190 28 182 Z',
        ],
        'fennec' => [
            'mound' => 'M24 182 C30 152 56 124 74 118 L70 86 L92 112 C97 111 103 111 108 112 L130 86 L126 118 C146 124 170 152 176 182 C150 186 128 180 100 184 C72 180 50 186 24 182 Z',
            'creature' => 'M52 182 C44 156 46 128 60 110 C54 90 50 64 52 40 C66 54 78 72 86 88 C95 86 105 86 114 88 C122 72 134 54 148 40 C150 64 146 90 140 110 C154 128 156 156 148 182 C136 188 124 178 116 184 C106 190 94 190 84 184 C76 178 64 188 52 182 Z',
            'guardian' => 'M40 182 C30 152 34 120 52 100 C44 74 40 44 44 16 C62 34 76 58 84 80 C94 78 106 78 116 80 C124 58 138 34 156 16 C160 44 156 74 148 100 C166 120 170 152 160 182 C144 190 130 176 118 184 C106 192 94 192 82 184 C70 176 56 190 40 182 Z',
        ],
    ];

    /** eyeY, eye spread, eye size, mouthY, hat [x, y], scarfY, body half-width at the scarf. */
    private const ANCHORS = [
        'mound' => ['eyeY' => 140, 'eyeDx' => 15, 'eyeR' => 5, 'mouthY' => 155, 'scarfY' => 164, 'scarfW' => 62],
        'creature' => ['eyeY' => 110, 'eyeDx' => 15, 'eyeR' => 6, 'mouthY' => 127, 'scarfY' => 142, 'scarfW' => 50],
        'guardian' => ['eyeY' => 92, 'eyeDx' => 15, 'eyeR' => 6, 'mouthY' => 108, 'scarfY' => 124, 'scarfW' => 54],
    ];

    /** Where a hat sits (top of the head, between ears/horns). */
    private const HAT_Y = [
        'dune' => ['mound' => 110, 'creature' => 72, 'guardian' => 34],
        'scarab' => ['mound' => 112, 'creature' => 89, 'guardian' => 85],
        'fennec' => ['mound' => 112, 'creature' => 88, 'guardian' => 80],
    ];

    /**
     * Grain colours for each tint, lightest to darkest. Hex because every canvas understands it.
     * Kept a step darker than real sand so the grains still read on the light page.
     */
    public const TINTS = [
        'sand' => ['#e9c47f', '#d6a058', '#b77d3d', '#8a5a2b'],
        'rose' => ['#ebb6a5', '#d8917e', '#bb6f5f', '#8e4c45'],
        'black' => ['#8c8177', '#5e5650', '#403a36', '#2c2826'],
        'gypsum' => ['#f3ecdc', '#ddd0b4', '#c1b08e', '#978564'],
        'glass' => ['#a3dbd0', '#6fc2b6', '#d9bf7c', '#3c958b'],
    ];

    public static function path(string $species, string $form): string
    {
        return self::PATHS[$species][$form] ?? self::PATHS['dune']['mound'];
    }

    public static function anchors(string $species, string $form): array
    {
        $a = self::ANCHORS[$form] ?? self::ANCHORS['mound'];
        $a['hatY'] = self::HAT_Y[$species][$form] ?? 110;
        return $a;
    }

    /** Everything the JavaScript needs to draw and morph this species. */
    public static function forScript(string $species): array
    {
        $out = [];
        foreach (self::FORMS as $form) {
            $out[$form] = ['path' => self::path($species, $form), 'anchors' => self::anchors($species, $form)];
        }
        return $out;
    }

    public static function tint(?string $style): array
    {
        return self::TINTS[$style ?? 'sand'] ?? self::TINTS['sand'];
    }
}
