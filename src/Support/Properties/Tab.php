<?php

namespace Trinavo\LivewirePageBuilder\Support\Properties;

/**
 * The tabs of the property panel.
 *
 * Content is what the block shows and does, Style is how it looks, Advanced is how it
 * sits on the page (size, spacing, visibility per device, position, transforms). A
 * property names its tab with BlockProperty::tab() or inherits it from its
 * PropertySection; one that names none is routed by OrganizesBlockProperties.
 */
final class Tab
{
    public const CONTENT = 'content';

    public const STYLE = 'style';

    public const ADVANCED = 'advanced';

    /**
     * Every tab, in the order the panel shows them.
     *
     * @return array<int, string>
     */
    public static function all(): array
    {
        return [self::CONTENT, self::STYLE, self::ADVANCED];
    }

    public static function label(string $tab): string
    {
        return match ($tab) {
            self::STYLE => __('Style'),
            self::ADVANCED => __('Advanced'),
            default => __('Content'),
        };
    }

    public static function icon(string $tab): string
    {
        return match ($tab) {
            self::STYLE => 'heroicon-o-paint-brush',
            self::ADVANCED => 'heroicon-o-cog-6-tooth',
            default => 'heroicon-o-pencil-square',
        };
    }

    /**
     * An unknown tab name falls back to Content rather than vanishing from the panel.
     */
    public static function normalize(?string $tab): ?string
    {
        if ($tab === null) {
            return null;
        }

        return in_array($tab, self::all(), true) ? $tab : self::CONTENT;
    }
}
