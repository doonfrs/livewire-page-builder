<?php

namespace Trinavo\LivewirePageBuilder\Support\LayoutLab;

use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Support\Facades\Blade;
use Trinavo\LivewirePageBuilder\Http\Livewire\RowBlock;
use Trinavo\LivewirePageBuilder\Services\PageBuilderRender;
use Trinavo\LivewirePageBuilder\Services\PageBuilderService;

/**
 * The layout lab: sample pages (resources/layout-lab/*.json) that cover how rows lay out
 * their blocks, drawn the way the storefront and the editor draw them.
 *
 * Two checks use it:
 * - LayoutLabSkeletonTest (package suite, no browser): for each page and each mode, the
 *   classes and styles that decide layout on the way from the page down to every box.
 *   Any change to how rows are drawn shows up as a readable diff of the recorded files.
 * - The browser lab (resources/layout-lab/layout-lab.mjs, run in a host app after
 *   `page-builder:layout-lab`): measures every box in Chrome at phone, tablet and
 *   computer width, in both directions and both modes.
 *
 * In the sample pages, "lab-box" and "row" stand for the LabBox and RowBlock aliases.
 */
class LayoutLab
{
    public static function directory(): string
    {
        return dirname(__DIR__, 3).'/resources/layout-lab';
    }

    /**
     * @return array<string, array{about: string, rows: array, known: array<int, string>}>
     */
    public static function pages(): array
    {
        $pages = [];
        foreach (glob(self::directory().'/*.json') as $file) {
            $page = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
            $pages[basename($file, '.json')] = [
                'about' => $page['about'] ?? '',
                'rows' => self::resolveAliases($page['rows']),
                'known' => $page['known'] ?? [],
            ];
        }
        ksort($pages);

        return $pages;
    }

    private static function resolveAliases(array $rows): array
    {
        $service = app(PageBuilderService::class);
        $aliases = [
            'lab-box' => $service->getClassAlias(LabBox::class),
            'row' => $service->getClassAlias(RowBlock::class),
        ];
        $walk = function (array $blocks) use (&$walk, $aliases): array {
            foreach ($blocks as $id => $block) {
                $blocks[$id]['alias'] = $aliases[$block['alias']] ?? $block['alias'];
                $blocks[$id]['properties'] ??= [];
                if (isset($block['blocks'])) {
                    $blocks[$id]['blocks'] = $walk($block['blocks']);
                }
            }

            return $blocks;
        };
        foreach ($rows as $rowId => $row) {
            $rows[$rowId]['properties'] ??= [];
            $rows[$rowId]['blocks'] = $walk($row['blocks'] ?? []);
        }

        return $rows;
    }

    /**
     * The page as the storefront draws it (view-page.blade.php, without the host layout).
     */
    public static function renderView(array $rows): string
    {
        $rows = app(PageBuilderRender::class)->prepareRows($rows);

        return Blade::render(
            '<main data-lab-root class="mx-auto @container" style="font-size:0">@foreach ($rows as $row)<x-page-builder::row-view :row="$row" />@endforeach</main>',
            ['rows' => $rows],
        );
    }

    /**
     * The page as the editor's canvas draws it (page-editor.blade.php, previewCanvas).
     */
    public static function renderEdit(array $rows): string
    {
        return Blade::render(
            '<div data-lab-root class="mx-auto @container" style="font-size:0">@foreach ($rows as $rowId => $row)<livewire:row-block :edit-mode="true" :blocks="$row[\'blocks\']" :rowId="$rowId" :properties="$row[\'properties\'] ?? []" :key="$rowId" />@endforeach</div>',
            ['rows' => $rows],
        );
    }

    /** Classes that decide where a box goes and how big it is. */
    private const LAYOUT_CLASS = '/^(?:(?:@[\w-]+|max-@[\w-]+|rtl|ltr|sm|md|lg|xl|2xl):)*-?(?:block|inline-block|inline|flex|inline-flex|grid|inline-grid|hidden|contents|table|flex-.+|grid-.+|col-.+|row-.+|gap.*|space-[xy]-.+|justify-.+|items-.+|content-.+|self-.+|place-.+|order-.+|basis-.+|grow.*|shrink.*|w-.+|h-.+|min-w-.+|min-h-.+|max-w-.+|max-h-.+|size-.+|p[trblxyse]?-.+|m[trblxyse]?-.+|overflow.*|relative|absolute|fixed|sticky|static|inset.*|top-.+|left-.+|right-.+|bottom-.+|start-.+|end-.+|border(?:-[xytrblse])?(?:-\d+)?|box-.+|aspect-.+|@container.*|float-.+|text-(?:left|center|right|start|end|justify)|whitespace-.+|leading-.+|align-.+)$/';

    /** Inline style properties that decide layout. */
    private const LAYOUT_STYLE = '/^(?:display|width|height|min-width|min-height|max-width|max-height|padding.*|margin.*|gap|row-gap|column-gap|flex.*|grid.*|font-size|line-height|position|inset.*|top|left|right|bottom|box-sizing|aspect-ratio|overflow.*|justify-.*|align-.*|place-.*|order|text-align|white-space|direction|container.*)$/';

    /**
     * The outline of every element between the page and its boxes, with only the classes and
     * inline styles that decide layout. Each element is written once, indented under its
     * parent, so shared rows are not repeated per box.
     */
    public static function skeleton(string $html): string
    {
        $document = HTMLDocument::createFromString('<!doctype html><html><body>'.$html.'</body></html>', LIBXML_NOERROR);
        $root = $document->querySelector('[data-lab-root]');
        if (! $root) {
            return '';
        }

        // Marked on the elements themselves: PHP may hand out a new object for the same node.
        foreach ($root->querySelectorAll('[data-lab]') as $box) {
            for ($node = $box; $node && ! $node->isSameNode($root); $node = $node->parentElement) {
                $node->setAttribute('data-lab-path', '');
            }
        }

        $lines = [self::describe($root)];
        $walk = function (Element $element, int $depth) use (&$walk, &$lines): void {
            for ($child = $element->firstElementChild; $child; $child = $child->nextElementSibling) {
                if (! $child->hasAttribute('data-lab-path')) {
                    continue;
                }
                if ($child->hasAttribute('data-lab')) {
                    $lines[] = str_repeat('  ', $depth).'['.$child->getAttribute('data-lab').']';

                    continue;
                }
                $lines[] = str_repeat('  ', $depth).self::describe($child);
                $walk($child, $depth + 1);
            }
        };
        $walk($root, 1);

        return implode("\n", $lines)."\n";
    }

    private static function describe(Element $element): string
    {
        $classes = preg_split('/\s+/', trim((string) $element->getAttribute('class')), -1, PREG_SPLIT_NO_EMPTY);
        $classes = array_values(array_filter($classes, fn ($class) => preg_match(self::LAYOUT_CLASS, $class)));

        $styles = [];
        foreach (explode(';', (string) $element->getAttribute('style')) as $declaration) {
            [$property, $value] = array_pad(array_map('trim', explode(':', $declaration, 2)), 2, '');
            if ($property !== '' && $value !== '' && preg_match(self::LAYOUT_STYLE, strtolower($property))) {
                $styles[] = strtolower($property).':'.$value;
            }
        }

        $line = strtolower($element->localName);
        if ($classes !== []) {
            $line .= ' .'.implode(' .', $classes);
        }
        if ($styles !== []) {
            $line .= ' {'.implode('; ', $styles).'}';
        }

        return $line;
    }
}
