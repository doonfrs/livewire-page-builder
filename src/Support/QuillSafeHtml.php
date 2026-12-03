<?php

namespace Trinavo\LivewirePageBuilder\Support;

use DOMDocument;
use DOMElement;

/**
 * Whether the rich-text editor (Quill 2) can open a piece of HTML without losing any of it.
 *
 * Quill keeps only the formats it knows. Anything else is dropped as the editor loads the
 * HTML: a layout written with divs and inline styles, a picture laid out with CSS, an inline
 * SVG, a heading sized with `font-size`. The editor then shows little or nothing, and the
 * next keystroke saves that back. The editor opens such HTML in its code view instead.
 *
 * The same rules guard shipped themes, so this is the one definition. The editor's Alpine
 * component gets them through rules() and applies the same walk in the browser.
 */
class QuillSafeHtml
{
    /** Tags Quill keeps as they are, or maps one-to-one (b to strong, i to em). */
    public const TAGS = ['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'strong', 'b', 'em', 'i', 'u', 's', 'a', 'br', 'span', 'ul', 'ol', 'li'];

    /** The only inline styles Quill keeps: its colour and background formats. */
    public const STYLES = ['color', 'background', 'background-color'];

    /** Quill writes alignment and its size menu (small, large, huge) as classes. */
    public const CLASS_PREFIXES = ['ql-align-', 'ql-size-'];

    /**
     * Attributes allowed on one tag besides `style` and `class`. Quill 2 writes lists as
     * `<ol><li data-list="bullet">` with a `<span class="ql-ui" contenteditable="false">`.
     */
    public const TAG_ATTRIBUTES = [
        'a' => ['href', 'target', 'rel'],
        'li' => ['data-list'],
        'span' => ['contenteditable'],
    ];

    /** Pictures inserted with the editor's own image button, which only keeps these. */
    public const IMAGE_ATTRIBUTES = ['src', 'alt', 'width', 'height'];

    /**
     * @param  bool  $allowImages  the editor accepts its own pictures; shipped themes do not
     */
    public static function check(?string $html, bool $allowImages = false): bool
    {
        $html = (string) $html;
        if (trim($html) === '' || ! str_contains($html, '<')) {
            return true;
        }

        $document = new DOMDocument;
        $loaded = $document->loadHTML(
            '<?xml encoding="UTF-8"><!doctype html><html><body>'.$html.'</body></html>',
            LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET
        );
        $body = $loaded ? $document->getElementsByTagName('body')->item(0) : null;
        if ($body === null) {
            return false;
        }

        foreach ($body->getElementsByTagName('*') as $element) {
            if (! self::elementIsSafe($element, $allowImages)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The rules as plain data for the editor's browser-side check.
     *
     * @return array<string, mixed>
     */
    public static function rules(bool $allowImages = true): array
    {
        return [
            'tags' => self::TAGS,
            'styles' => self::STYLES,
            'classPrefixes' => self::CLASS_PREFIXES,
            'tagAttributes' => self::TAG_ATTRIBUTES,
            'imageAttributes' => $allowImages ? self::IMAGE_ATTRIBUTES : null,
        ];
    }

    private static function elementIsSafe(DOMElement $element, bool $allowImages): bool
    {
        $tag = strtolower((string) $element->localName);

        if ($tag === 'img') {
            if (! $allowImages) {
                return false;
            }
            foreach ($element->attributes as $attribute) {
                if (! in_array(strtolower($attribute->name), self::IMAGE_ATTRIBUTES, true)) {
                    return false;
                }
            }

            return true;
        }

        if (! in_array($tag, self::TAGS, true)) {
            return false;
        }

        foreach ($element->attributes as $attribute) {
            $name = strtolower($attribute->name);

            $safe = match (true) {
                $name === 'style' => self::styleIsSafe($attribute->value),
                $name === 'class' => self::classIsSafe($attribute->value, $tag),
                default => in_array($name, self::TAG_ATTRIBUTES[$tag] ?? [], true),
            };

            if (! $safe) {
                return false;
            }
        }

        return true;
    }

    private static function styleIsSafe(string $style): bool
    {
        foreach (explode(';', $style) as $declaration) {
            [$property, $value] = array_pad(explode(':', $declaration, 2), 2, null);
            $property = strtolower(trim((string) $property));

            if ($property === '' && trim((string) $value) === '') {
                continue;
            }
            if (! in_array($property, self::STYLES, true)) {
                return false;
            }
        }

        return true;
    }

    private static function classIsSafe(string $classes, string $tag): bool
    {
        foreach (preg_split('/\s+/', trim($classes), -1, PREG_SPLIT_NO_EMPTY) as $class) {
            if ($tag === 'span' && $class === 'ql-ui') {
                continue;
            }
            $known = false;
            foreach (self::CLASS_PREFIXES as $prefix) {
                $known = $known || str_starts_with($class, $prefix);
            }
            if (! $known) {
                return false;
            }
        }

        return true;
    }
}
