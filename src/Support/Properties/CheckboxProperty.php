<?php

namespace Trinavo\LivewirePageBuilder\Support\Properties;

class CheckboxProperty extends BlockProperty
{
    public function getType(): string
    {
        return 'checkbox';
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
