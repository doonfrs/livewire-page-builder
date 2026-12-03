<?php

namespace Trinavo\LivewirePageBuilder\Support;

/**
 * The swatches the colour field offers: the host's daisyUI theme colours and a short
 * Tailwind range. Fixed, so they are shipped once per property panel as data and drawn
 * in the browser only when a palette is first opened.
 */
final class ColorPalette
{
    public const PRESET_COLORS = [
        'gray' => [
            'gray-50', 'gray-100', 'gray-200', 'gray-300', 'gray-400',
            'gray-500', 'gray-600', 'gray-700', 'gray-800', 'gray-900',
        ],
        'red' => ['red-300', 'red-400', 'red-500', 'red-600', 'red-700'],
        'blue' => ['blue-300', 'blue-400', 'blue-500', 'blue-600', 'blue-700'],
        'green' => ['green-300', 'green-400', 'green-500', 'green-600', 'green-700'],
        'yellow' => ['yellow-300', 'yellow-400', 'yellow-500', 'yellow-600', 'yellow-700'],
        'pink' => ['pink-300', 'pink-400', 'pink-500', 'pink-600', 'pink-700'],
        'purple' => ['purple-300', 'purple-400', 'purple-500', 'purple-600', 'purple-700'],
        'indigo' => ['indigo-300', 'indigo-400', 'indigo-500', 'indigo-600', 'indigo-700'],
    ];

    public const THEME_COLORS = [
        'base' => ['base-100', 'base-200', 'base-300', 'base-content'],
        'primary' => ['primary', 'primary-content'],
        'secondary' => ['secondary', 'secondary-content'],
        'accent' => ['accent', 'accent-content'],
        'neutral' => ['neutral', 'neutral-content'],
        'info' => ['info', 'info-content'],
        'success' => ['success', 'success-content'],
        'warning' => ['warning', 'warning-content'],
        'error' => ['error', 'error-content'],
    ];

    /**
     * Both palettes as [tab => [['label' => ..., 'colors' => [...]], ...]].
     *
     * A list, not keyed by label: labels are translated, and Arabic gives Base and Primary
     * the same word, so a label key made the browser drop a group.
     */
    public static function palette(): array
    {
        $groups = fn (array $palette) => array_map(
            fn (string $group, array $colors) => ['label' => __(ucfirst($group)), 'colors' => $colors],
            array_keys($palette),
            $palette,
        );

        return [
            'theme' => $groups(self::THEME_COLORS),
            'tailwind' => $groups(self::PRESET_COLORS),
        ];
    }
}
