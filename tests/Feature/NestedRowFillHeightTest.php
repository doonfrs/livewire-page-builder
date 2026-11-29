<?php

namespace Trinavo\LivewirePageBuilder\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Trinavo\LivewirePageBuilder\Http\Livewire\RowBlock;
use Trinavo\LivewirePageBuilder\Tests\TestCase;

/**
 * A nested row can fill the height of the cell it sits in; off (the default) it draws as
 * before, as tall as its blocks.
 */
class NestedRowFillHeightTest extends TestCase
{
    private function classes(array $properties, bool $nested = true): string
    {
        $row = new RowBlock;
        $row->isNested = $nested;
        $row->properties = $properties + ['selfCentered' => true];

        return $row->makeClasses();
    }

    #[Test]
    public function a_nested_row_set_to_fill_takes_the_cells_height(): void
    {
        $this->assertMatchesRegularExpression('/(^|\s)h-full(\s|$)/', $this->classes(['fillHeight' => true]));
    }

    #[Test]
    public function by_default_a_nested_row_draws_as_before(): void
    {
        $this->assertSame($this->classes([]), $this->classes(['fillHeight' => false]));
        $this->assertDoesNotMatchRegularExpression('/(^|\s)h-full(\s|$)/', $this->classes([]));
    }

    #[Test]
    public function a_top_level_row_ignores_it(): void
    {
        $this->assertDoesNotMatchRegularExpression('/(^|\s)h-full(\s|$)/', $this->classes(['fillHeight' => true], nested: false));
    }

    #[Test]
    public function the_builder_offers_it(): void
    {
        $names = array_map(fn ($property) => $property->name, (new RowBlock)->getPageBuilderProperties());

        $this->assertContains('fillHeight', $names);
    }
}
