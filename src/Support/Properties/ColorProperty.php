<?php

namespace Trinavo\LivewirePageBuilder\Support\Properties;

class ColorProperty extends BlockProperty
{
    public function __construct(
        string $name,
        ?string $label = null,
        $defaultValue = null,
    ) {
        parent::__construct($name, $label, $defaultValue);
    }

    public function getType(): string
    {
        return 'color';
    }

    public function toArray(): array
    {
        return $this->baseArray();
    }

    /**
     * Create a new instance of this property
     */
    public static function make(string $name, ?string $label = null, $defaultValue = null): static
    {
        // @phpstan-ignore new.static
        return new static($name, $label, $defaultValue);
    }
}
