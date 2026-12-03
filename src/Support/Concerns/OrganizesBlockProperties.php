<?php

namespace Trinavo\LivewirePageBuilder\Support\Concerns;

use Trinavo\LivewirePageBuilder\Support\Properties\PropertyConditions;
use Trinavo\LivewirePageBuilder\Support\Properties\Tab;

/**
 * Turns a flat list of BlockProperty::toArray() schemas into the structures the property
 * views render: tabs of sections for the builder's panel, a flat list of groups for the
 * live edit sheet.
 */
trait OrganizesBlockProperties
{
    /**
     * Group properties for the live edit sheet: one flat list of sections.
     *
     * Ungrouped properties collect into a leading "general" group so a block's own
     * settings always appear first.
     *
     * @param  array  $blockProperties  BlockProperty::toArray() entries
     * @return array group name => ['label', 'columns', 'icon', 'properties']
     */
    protected function organizeProperties(array $blockProperties): array
    {
        $groups = [];
        $defaultProperties = [];

        foreach ($blockProperties as $property) {
            if (! empty($property['group'])) {
                $groupName = $property['group'];
                if (! isset($groups[$groupName])) {
                    $groups[$groupName] = [
                        'label' => $property['groupLabel'] ?? ucfirst($groupName),
                        'columns' => $property['groupColumns'] ?? 1,
                        'icon' => $property['groupIcon'] ?? $this->getDefaultGroupIcon($groupName),
                        'properties' => [],
                    ];
                }
                $groups[$groupName]['properties'][] = $property;
            } else {
                $defaultProperties[] = $property;
            }
        }

        if (! empty($defaultProperties)) {
            $groups['general'] = [
                'label' => __('Block Settings'),
                'columns' => 1,
                'icon' => 'heroicon-o-cog-6-tooth',
                'properties' => $defaultProperties,
            ];

            // Move general group to the beginning
            $groups = array_merge(
                ['general' => $groups['general']],
                array_diff_key($groups, ['general' => null])
            );
        }

        return $groups;
    }

    /**
     * Group properties for the builder's panel: tab => sections => properties.
     *
     * A property names its tab, or is routed: an ungrouped colour of the block's own goes
     * to Style, anything else of its own to Content. Ungrouped properties collect into a
     * leading "general" section of their tab. Tabs come in Tab::all() order, sections in
     * the order their first property was declared.
     *
     * @param  array  $blockProperties  BlockProperty::toArray() entries
     * @return array<string, array{label: string, icon: string, sections: array<string, array{label: string, icon: string, columns: int, collapsed: ?bool, properties: array}>}>
     */
    protected function organizeIntoTabs(array $blockProperties): array
    {
        $tabs = [];

        foreach (Tab::all() as $tab) {
            $tabs[$tab] = [
                'label' => Tab::label($tab),
                'icon' => Tab::icon($tab),
                'sections' => [],
            ];
        }

        foreach ($blockProperties as $property) {
            $tab = $this->resolvePropertyTab($property);
            $section = ! empty($property['group']) ? $property['group'] : 'general';
            $sections = &$tabs[$tab]['sections'];

            if (! isset($sections[$section])) {
                $sections[$section] = $section === 'general'
                    ? $this->generalSection($tab)
                    : [
                        'label' => $property['groupLabel'] ?? ucfirst($section),
                        'icon' => $property['groupIcon'] ?? $this->getDefaultGroupIcon($section),
                        'columns' => max(1, min(4, (int) ($property['groupColumns'] ?? 1))),
                        'collapsed' => null,
                        'properties' => [],
                    ];
            }

            // The first property that says anything about it decides.
            if ($sections[$section]['collapsed'] === null && isset($property['groupCollapsed'])) {
                $sections[$section]['collapsed'] = (bool) $property['groupCollapsed'];
            }

            $sections[$section]['properties'][] = $property;
            unset($sections);
        }

        foreach ($tabs as $tab => $definition) {
            if (isset($definition['sections']['general'])) {
                $tabs[$tab]['sections'] = ['general' => $definition['sections']['general']]
                    + $definition['sections'];
            }
        }

        return $tabs;
    }

    /**
     * Which tab a property lands on when it names none.
     */
    protected function resolvePropertyTab(array $property): string
    {
        $tab = Tab::normalize($property['tab'] ?? null);

        if ($tab !== null) {
            return $tab;
        }

        return ($property['type'] ?? null) === 'color' ? Tab::STYLE : Tab::CONTENT;
    }

    /**
     * Drop the properties whose visibleWhen/hiddenWhen conditions fail for these values.
     */
    protected function visibleProperties(array $properties, array $values): array
    {
        return array_values(array_filter(
            $properties,
            fn (array $property) => PropertyConditions::passes($property['conditions'] ?? [], $values)
        ));
    }

    /**
     * The classes that lay a section's fields out in its columns.
     *
     * Whole class names, never assembled from pieces: the host's Tailwind finds classes
     * by scanning this file, and `grid-cols-{n}` built at runtime silently never exists.
     */
    protected function sectionLayoutClass(int $columns): string
    {
        return match ($columns) {
            2 => 'grid grid-cols-2 gap-2',
            3 => 'grid grid-cols-3 gap-2',
            4 => 'grid grid-cols-4 gap-2',
            default => 'space-y-3',
        };
    }

    /**
     * The section a tab's ungrouped properties fall into.
     */
    protected function generalSection(string $tab): array
    {
        return [
            'label' => match ($tab) {
                Tab::STYLE => __('Colors'),
                default => __('Settings'),
            },
            'icon' => match ($tab) {
                Tab::STYLE => 'heroicon-o-swatch',
                default => 'heroicon-o-adjustments-horizontal',
            },
            'columns' => 1,
            'collapsed' => null,
            'properties' => [],
        ];
    }

    /**
     * Get default icon for a group based on its name
     */
    protected function getDefaultGroupIcon(string $groupName): string
    {
        return match ($groupName) {
            'responsive' => 'heroicon-o-device-phone-mobile',
            'visibility' => 'heroicon-o-eye',
            'appearance' => 'heroicon-o-swatch',
            'content' => 'heroicon-o-document-text',
            'layout' => 'heroicon-o-rectangle-group',
            'animation' => 'heroicon-o-arrow-path',
            default => 'heroicon-o-tag',
        };
    }
}
