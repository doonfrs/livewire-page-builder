<?php

namespace Trinavo\LivewirePageBuilder\Support;

use Illuminate\Support\Str;

/**
 * What a heavy field shows of its value before its editor is opened.
 *
 * The property panel draws rich text, images, videos and icons as a one-line summary
 * and mounts their editor (a Livewire component, Quill or an upload form) only when the
 * field is clicked, the way a colour field shows its value and builds its palette on
 * first open.
 */
final class PropertySummary
{
    /**
     * Field types drawn as a summary until clicked.
     */
    public const CLICK_TO_EDIT = ['richtext', 'simpletext', 'image', 'video', 'icon'];

    /**
     * @return array{text: string, image: ?string, icon: ?string}
     */
    public static function for(array $property, mixed $value): array
    {
        $summary = ['text' => '', 'image' => null, 'icon' => null];

        switch ($property['type'] ?? null) {
            case 'richtext':
            case 'simpletext':
                $summary['text'] = self::text($value);
                break;

            case 'image':
            case 'video':
                $url = is_string($value) ? trim($value) : '';
                $summary['text'] = $url === '' ? '' : basename((string) parse_url($url, PHP_URL_PATH));
                $summary['image'] = ($property['type'] === 'image' && $url !== '') ? $url : null;
                break;

            case 'icon':
                $summary['text'] = is_string($value) ? $value : '';
                $summary['icon'] = $summary['text'] !== '' ? $summary['text'] : null;
                break;
        }

        return $summary;
    }

    /**
     * Plain text of a text value: the current language first, else the first language
     * that has any.
     */
    private static function text(mixed $value): string
    {
        if (is_array($value)) {
            $texts = isset($value['values']) && is_array($value['values']) ? $value['values'] : $value;
            $value = $texts[app()->getLocale()] ?? null;

            if (self::plain($value) === '') {
                $value = collect($texts)->first(fn ($text) => self::plain($text) !== '');
            }
        }

        return Str::limit(self::plain($value), 90);
    }

    private static function plain(mixed $value): string
    {
        if (! is_scalar($value)) {
            return '';
        }

        $text = html_entity_decode(strip_tags(str_replace(['<br>', '</p>'], ' ', (string) $value)), ENT_QUOTES | ENT_HTML5);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
