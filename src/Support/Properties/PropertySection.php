<?php

namespace Trinavo\LivewirePageBuilder\Support\Properties;

/**
 * A titled, collapsible section of the property panel, declared once for all its fields.
 *
 *     PropertySection::make('bentoCard', __('Bento card'))
 *         ->tab(Tab::STYLE)
 *         ->icon('heroicon-o-squares-2x2')
 *         ->columns(2)
 *         ->visibleWhen('cardStyle', 'bento')
 *         ->schema([
 *             ColorProperty::make('bentoCardColor', __('Card')),
 *             ColorProperty::make('bentoButtonColor', __('Button')),
 *         ]);
 *
 * A section inside a section is a labelled part of it, with its own columns, the way
 * the Border section holds Width, Color and Corners:
 *
 *     PropertySection::make('border', __('Border'))->schema([
 *         PropertySection::make('width', __('Width'))->columns(4)->schema([...]),
 *         PropertySection::make('color', __('Color'))->columns(4)->schema([...]),
 *     ]);
 *
 * getPageBuilderProperties() may return sections and plain properties side by side.
 * A section is only a way of writing: Block::flattenProperties() stamps its tab, section
 * and conditions onto each field and hands back a flat list, so everything that reads
 * properties by name (saving, defaults, live edit, validation) never sees it. A field's
 * own setGroup()/tab() wins over the section's; conditions add up.
 */
class PropertySection
{
    public string $key;

    public string $label;

    public ?string $icon = null;

    public int $columns = 1;

    public ?bool $collapsed = null;

    public ?string $tab = null;

    /**
     * @var array<int, array{property: string, values: array, not: bool}>
     */
    public array $conditions = [];

    /**
     * @var array<int, BlockProperty|PropertySection>
     */
    public array $schema = [];

    public function __construct(string $key, ?string $label = null)
    {
        $this->key = $key;
        $this->label = $label ?? ucfirst($key);
    }

    public static function make(string $key, ?string $label = null): static
    {
        // @phpstan-ignore new.static
        return new static($key, $label);
    }

    /**
     * @param  array<int, BlockProperty|PropertySection|null>  $schema  nulls are skipped, so a field can be added conditionally
     */
    public function schema(array $schema): static
    {
        $this->schema = array_values(array_filter($schema));

        return $this;
    }

    public function tab(string $tab): static
    {
        $this->tab = Tab::normalize($tab);

        return $this;
    }

    public function icon(?string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function columns(int $columns): static
    {
        $this->columns = max(1, min(4, $columns));

        return $this;
    }

    /**
     * Start closed (true) or open (false). Unset, the first section of a tab opens.
     */
    public function collapsed(bool $collapsed = true): static
    {
        $this->collapsed = $collapsed;

        return $this;
    }

    public function visibleWhen(string $property, mixed $values): static
    {
        return $this->addCondition($property, $values, false);
    }

    public function hiddenWhen(string $property, mixed $values): static
    {
        return $this->addCondition($property, $values, true);
    }

    protected function addCondition(string $property, mixed $values, bool $not): static
    {
        $this->conditions[] = [
            'property' => $property,
            'values' => is_array($values) ? array_values($values) : [$values],
            'not' => $not,
        ];

        return $this;
    }

    /**
     * The section's fields with its tab, section and conditions stamped on.
     *
     * A section inside this one becomes a part of it (BlockProperty::subsection()); only
     * the outermost section is a section of the panel. A field's own setGroup() or
     * subsection() wins over what a section would stamp.
     *
     * @return array<int, BlockProperty>
     */
    public function properties(): array
    {
        return $this->stamp(nested: false);
    }

    /**
     * @return array<int, BlockProperty>
     */
    protected function stamp(bool $nested): array
    {
        $flat = [];

        foreach ($this->schema as $item) {
            $children = $item instanceof self ? $item->stamp(nested: true) : [$item];

            foreach ($children as $property) {
                if (! $property instanceof BlockProperty) {
                    continue;
                }

                if ($nested) {
                    if ($property->subsection === null && $property->group === null) {
                        $property->subsection($this->key, $this->label, $this->columns);
                    }
                } elseif ($property->group === null) {
                    $property->setGroup($this->key, $this->label, $this->columns, $this->icon);
                    $property->groupCollapsed = $this->collapsed;
                }

                if ($property->tab === null && $this->tab !== null) {
                    $property->tab = $this->tab;
                }

                if ($this->conditions !== []) {
                    $property->prependConditions($this->conditions);
                }

                $flat[] = $property;
            }
        }

        return $flat;
    }
}
