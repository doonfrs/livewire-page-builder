<?php

namespace Trinavo\LivewirePageBuilder\Support\Concerns;

/**
 * What the builder's panel and the storefront's live edit sheet both draw: tabs of
 * collapsible sections, every field drawn once, and the state the browser needs to fold
 * sections and show fields by their conditions on its own
 * (resources/views/livewire/builder/partials/property-sections.blade.php).
 *
 * The host supplies the schemas, the values, and a key that changes on each selection.
 */
trait DrawsPropertySections
{
    use OrganizesBlockProperties;

    /**
     * BlockProperty::toArray() schemas of the fields this host draws.
     */
    abstract protected function sectionSchemas(): array;

    /**
     * Current values, defaults merged in.
     */
    abstract protected function sectionValues(): array;

    /**
     * Unique per selection, for the fields' wire:keys.
     */
    abstract protected function fieldKeyPrefix(): string;

    /**
     * Every tab that has fields, each with all its sections and their fields. Which tab
     * and sections are open is the browser's business; `open` is only where a block type
     * starts the first time: in every tab the first section, plus any declared open.
     */
    protected function sectionTabs(): array
    {
        $tabs = [];

        foreach ($this->organizeIntoTabs($this->sectionSchemas()) as $tabKey => $tab) {
            $sections = [];
            $first = true;

            foreach ($tab['sections'] as $sectionKey => $section) {
                if ($section['properties'] === []) {
                    continue;
                }

                $properties = [];

                foreach (array_values($section['properties']) as $index => $property) {
                    $properties[] = $property + [
                        'fieldKey' => $this->fieldKeyPrefix().'-'.$property['name'],
                        'index' => $index,
                    ];
                }

                $sections[$sectionKey] = [
                    'id' => $tabKey.'.'.$sectionKey,
                    'label' => $section['label'],
                    'icon' => $section['icon'],
                    'collapsed' => $section['collapsed'],
                    'open' => $section['collapsed'] === false || ($first && $section['collapsed'] !== true),
                    'properties' => $properties,
                    'parts' => $this->sectionParts($properties, (int) $section['columns']),
                ];
                $first = false;
            }

            if ($sections !== []) {
                $tabs[$tabKey] = ['label' => $tab['label'], 'icon' => $tab['icon'], 'sections' => $sections];
            }
        }

        return $tabs;
    }

    /**
     * A section's fields split into its parts (BlockProperty::subsection()), in the order
     * each part's first field was declared. Fields of no part come in the section's own
     * grid, unlabelled.
     *
     * @return array<int, array{label: ?string, layout: string, properties: array}>
     */
    protected function sectionParts(array $properties, int $columns): array
    {
        $parts = [];

        foreach ($properties as $property) {
            $key = $property['subsection'] ?? '';

            $parts[$key] ??= [
                'label' => $key === '' ? null : ($property['subsectionLabel'] ?? null),
                'layout' => $this->sectionLayoutClass($key === '' ? $columns : (int) ($property['subsectionColumns'] ?? 1)),
                'properties' => [],
            ];
            $parts[$key]['properties'][] = $property;
        }

        return array_values($parts);
    }

    /**
     * What the browser needs to fold sections, hide fields and search them on its own:
     * the current values, and per section each field's conditions and the words it is
     * found by (its label, its part's and its section's).
     */
    protected function sectionState(array $tabs, string $class): array
    {
        $state = [
            'cls' => md5($class),
            'values' => (object) $this->sectionValues(),
            'tabs' => [],
            'open' => [],
            'fields' => [],
        ];

        foreach ($tabs as $tabKey => $tab) {
            foreach ($tab['sections'] as $section) {
                $state['tabs'][$tabKey][] = $section['id'];

                if ($section['open']) {
                    $state['open'][] = $section['id'];
                }

                foreach ($section['properties'] as $property) {
                    $words = implode(' ', array_filter([
                        $section['label'],
                        $property['subsectionLabel'] ?? null,
                        $property['label'] ?? null,
                    ]));

                    $state['fields'][$section['id']][] = [
                        'c' => $property['conditions'] ?? [],
                        'w' => mb_strtolower(strip_tags($words)),
                    ];
                }
            }
        }

        return $state;
    }
}
