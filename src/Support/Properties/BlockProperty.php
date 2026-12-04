<?php

namespace Trinavo\LivewirePageBuilder\Support\Properties;

abstract class BlockProperty
{
    public string $name;

    public string $label;

    public $defaultValue = null;

    /**
     * The section this property is drawn in. "Group" is the historical name.
     */
    public ?string $group = null;

    public ?string $groupLabel = null;

    public ?string $groupIcon = null;

    public ?int $groupColumns = null;

    /**
     * Whether the section starts closed. Null lets the panel decide: the first section of
     * each tab opens, the rest wait to be asked for.
     */
    public ?bool $groupCollapsed = null;

    /**
     * A labelled part inside the section, with its own columns: the Border section holds
     * Width, Color and Corners parts. Null draws the field in the section's own grid.
     */
    public ?string $subsection = null;

    public ?string $subsectionLabel = null;

    public ?int $subsectionColumns = null;

    /**
     * Tab::CONTENT, Tab::STYLE or Tab::ADVANCED; null lets the panel route it.
     */
    public ?string $tab = null;

    /**
     * @var array<int, array{property: string, values: array, not: bool}>
     */
    public array $conditions = [];

    public function __construct(
        string $name,
        ?string $label = null,
        $defaultValue = null
    ) {
        $this->name = $name;
        $this->label = $label ?? $name;
        $this->defaultValue = $defaultValue;
    }

    /**
     * Set the property group information
     */
    public function setGroup(?string $group, ?string $groupLabel = null, ?int $columns = 1, ?string $groupIcon = null): static
    {
        $this->group = $group;
        $this->groupLabel = $groupLabel ?? ($group === null ? null : ucfirst($group));
        $this->groupColumns = $columns;
        $this->groupIcon = $groupIcon;

        return $this;
    }

    /**
     * Put this property in a section of its tab. The same thing as setGroup(), named for
     * what the panel draws.
     */
    public function section(string $key, ?string $label = null, ?string $icon = null, int $columns = 1): static
    {
        return $this->setGroup($key, $label, $columns, $icon);
    }

    /**
     * Draw this property in a labelled part of its section, laid out in its own columns.
     * Fields of one part should be declared together: a part is drawn where its first
     * field is.
     */
    public function subsection(string $key, ?string $label = null, int $columns = 1): static
    {
        $this->subsection = $key;
        $this->subsectionLabel = $label;
        $this->subsectionColumns = max(1, min(4, $columns));

        return $this;
    }

    /**
     * The panel tab this property lives on: Tab::CONTENT, Tab::STYLE or Tab::ADVANCED.
     */
    public function tab(string $tab): static
    {
        $this->tab = Tab::normalize($tab);

        return $this;
    }

    /**
     * Show this property only while another property of the same block holds one of
     * these values. Pass PropertyConditions::FILLED for "has any value". Several calls
     * must all pass.
     */
    public function visibleWhen(string $property, mixed $values): static
    {
        return $this->addCondition($property, $values, false);
    }

    /**
     * Hide this property while another property holds one of these values.
     */
    public function hiddenWhen(string $property, mixed $values): static
    {
        return $this->addCondition($property, $values, true);
    }

    /**
     * Used by PropertySection to pass its own conditions down.
     *
     * @param  array<int, array{property: string, values: array, not: bool}>  $conditions
     */
    public function prependConditions(array $conditions): static
    {
        $this->conditions = array_merge($conditions, $this->conditions);

        return $this;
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
     * Set the label for this property
     */
    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    /**
     * Set the default value for this property
     */
    public function default($value): static
    {
        $this->defaultValue = $value;

        return $this;
    }

    /**
     * Does this field need more than the live edit sheet's default height?
     *
     * The sheet is deliberately short so the page being edited stays visible behind it.
     * A widget that cannot work in that space - an editor carrying its own toolbar -
     * overrides this and the sheet opens tall instead. It changes nothing in the builder's
     * property panel, which has a full sidebar either way.
     */
    public function needsRoom(): bool
    {
        return false;
    }

    /**
     * The keys every property type shares. Subclasses merge their own on top, so a new
     * piece of panel metadata is added here once instead of to every type.
     */
    protected function baseArray(): array
    {
        return [
            'name' => $this->name,
            'label' => $this->label,
            'type' => $this->getType(),
            'defaultValue' => $this->defaultValue,
            'group' => $this->group,
            'groupLabel' => $this->groupLabel,
            'groupIcon' => $this->groupIcon,
            'groupColumns' => $this->groupColumns,
            'groupCollapsed' => $this->groupCollapsed,
            'subsection' => $this->subsection,
            'subsectionLabel' => $this->subsectionLabel,
            'subsectionColumns' => $this->subsectionColumns,
            'tab' => $this->tab,
            'conditions' => $this->conditions,
        ];
    }

    abstract public function getType(): string;

    abstract public function toArray(): array;
}
