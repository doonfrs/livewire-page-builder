<?php

namespace Trinavo\LivewirePageBuilder\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Quill 2 keeps every list as `<ol>`, telling the kinds apart per item with `data-list`
 * ("bullet", "ordered", "checked", "unchecked"), and puts an empty `<span class="ql-ui">`
 * in each item for its own marker. Saved as it is, a bullet list shows as numbers on the
 * storefront. This writes the lists back as plain `<ul>` and `<ol>`.
 */
class QuillLists
{
    public static function toSemantic(string $html): string
    {
        if (! str_contains($html, 'data-list')) {
            return $html;
        }

        $document = new DOMDocument;
        $loaded = $document->loadHTML(
            '<?xml encoding="UTF-8"><!doctype html><html><body>'.$html.'</body></html>',
            LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET
        );
        $body = $loaded ? $document->getElementsByTagName('body')->item(0) : null;
        if ($body === null) {
            return $html;
        }

        $xpath = new DOMXPath($document);
        foreach (iterator_to_array($xpath->query('//li/span[contains(concat(" ", normalize-space(@class), " "), " ql-ui ")]')) as $marker) {
            $marker->parentNode->removeChild($marker);
        }

        foreach (iterator_to_array($xpath->query('//ol[li[@data-list]]')) as $list) {
            /** @var DOMElement $list */
            // Runs of items of one kind, each becoming its own list.
            $runs = [];
            foreach (iterator_to_array($list->childNodes) as $child) {
                $kind = $runs === [] ? 'ol' : $runs[array_key_last($runs)][0];
                if ($child instanceof DOMElement && $child->tagName === 'li') {
                    $kind = $child->getAttribute('data-list') === 'ordered' || ! $child->hasAttribute('data-list') ? 'ol' : 'ul';
                    $child->removeAttribute('data-list');
                }
                if ($runs === [] || $runs[array_key_last($runs)][0] !== $kind) {
                    $runs[] = [$kind, []];
                }
                $runs[array_key_last($runs)][1][] = $child;
            }

            foreach ($runs as [$kind, $children]) {
                $replacement = $document->createElement($kind);
                foreach ($list->attributes as $attribute) {
                    $replacement->setAttribute($attribute->name, $attribute->value);
                }
                foreach ($children as $child) {
                    $replacement->appendChild($child);
                }
                $list->parentNode->insertBefore($replacement, $list);
            }
            $list->parentNode->removeChild($list);
        }

        $out = '';
        foreach ($body->childNodes as $node) {
            $out .= $document->saveHTML($node);
        }

        return $out;
    }
}
