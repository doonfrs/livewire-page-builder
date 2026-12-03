<?php

namespace Trinavo\LivewirePageBuilder\Support\Concerns;

/**
 * What the builder's panel and the storefront's live edit sheet both draw: tabs of
 * collapsible sections, every field drawn once, and the state the browser needs to fold
 * sections, show fields by their conditions and count changed settings on its own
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

                $sections[$sectionKey] = [
                    'id' => $tabKey.'.'.$sectionKey,
                    'label' => $section['label'],
                    'icon' => $section['icon'],
                    'layout' => $this->sectionLayoutClass($section['columns']),
                    'collapsed' => $section['collapsed'],
                    'open' => $section['collapsed'] === false || ($first && $section['collapsed'] !== true),
                    'properties' => array_map(fn (array $p) => $p + [
                        'fieldKey' => $this->fieldKeyPrefix().'-'.$p['name'],
                    ], $section['properties']),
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
     * What the browser needs to fold sections, hide fields and count changes on its own:
     * current values, defaults, and per section each field's conditions and the stored
     * names behind it (a spacing field is twelve).
     */
    protected function sectionState(array $tabs, string $class): array
    {
        $state = [
            'cls' => md5($class),
            'values' => (object) $this->sectionValues(),
            'defaults' => [],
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
                    $defaults = $this->defaultsOf($property);
                    $state['defaults'] += $defaults;
                    $state['fields'][$section['id']][] = ['c' => $property['conditions'] ?? [], 'p' => array_keys($defaults)];
                }
            }
        }

        $state['defaults'] = (object) $state['defaults'];

        return $state;
    }

    /**
     * The stored names and default values behind one field. A spacing field is twelve.
     *
     * @return array<string, mixed>
     */
    protected function defaultsOf(array $property): array
    {
        if (($property['type'] ?? null) === 'responsive-spacing') {
            $defaults = [];

            foreach ($property['fields'] ?? [] as $device => $directions) {
                foreach ($directions as $direction => $fieldName) {
                    $defaults[$fieldName] = $property['values'][$device][$direction] ?? null;
                }
            }

            return $defaults;
        }

        return [$property['name'] => $property['defaultValue'] ?? null];
    }
}
