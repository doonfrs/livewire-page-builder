<?php

namespace Trinavo\LivewirePageBuilder\Support\Properties;

class IconProperty extends BlockProperty
{
    public array $styles = [];

    public array $sets = [];

    public function __construct(
        string $name,
        ?string $label = null,
        ?array $styles = null,
        ?array $sets = null,
        $defaultValue = null,
    ) {
        $this->sets = $sets ?? ['heroicons', 'bootstrap'];
        $this->styles = $styles ?? ['outline', 'solid', 'mini', 'regular', 'fill'];

        parent::__construct($name, $label, $defaultValue);
    }

    public function getType(): string
    {
        return 'icon';
    }

    public function toArray(): array
    {
        return array_merge($this->baseArray(), [
            'styles' => $this->styles,
            'sets' => $this->sets,
        ]);
    }

    /**
     * Set the icon styles
     */
    public function styles(array $styles): static
    {
        $this->styles = $styles;

        return $this;
    }

    /**
     * Set the icon sets
     */
    public function sets(array $sets): static
    {
        $this->sets = $sets;

        return $this;
    }

    /**
     * Create a new instance of this property
     */
    public static function make(
        string $name,
        ?string $label = null,
        ?array $styles = null,
        ?array $sets = null,
        $defaultValue = null
    ): static {
        // @phpstan-ignore new.static
        return new static(
            name: $name,
            label: $label,
            styles: $styles,
            sets: $sets,
            defaultValue: $defaultValue
        );
    }
}
