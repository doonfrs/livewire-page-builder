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
    private function classes(array $properties, bool $nested = true, bool $unwrapped = true): string
    {
        $row = new RowBlock;
        $row->isNested = $nested;
        $row->unwrapped = $unwrapped;
        $row->properties = $properties + ['selfCentered' => true];

        return $row->makeClasses();
    }

    #[Test]
    public function a_nested_row_set_to_fill_takes_the_cells_height(): void
    {
        $classes = $this->classes(['fillHeight' => true, 'blockWhenNested' => true]);

        // At least the cell's height (a height of 100% would stop a stretching row stretching
        // it), drawn as a column whose blocks then take that height.
        $this->assertMatchesRegularExpression('/(^|\s)min-h-full(\s|$)/', $classes);
        $this->assertMatchesRegularExpression('/(^|\s)flex flex-col(\s|$)/', $classes);
        $this->assertDoesNotMatchRegularExpression('/(^|\s)(h-full|block|inline-block)(\s|$)/', $classes);
    }

    #[Test]
    public function a_filling_row_with_a_smallest_height_of_its_own_keeps_it(): void
    {
        $classes = $this->classes(['fillHeight' => true, 'mobileMinHeight' => 320]);

        $this->assertStringContainsString('min-h-[320px]', $classes);
        $this->assertDoesNotMatchRegularExpression('/(^|\s)min-h-full(\s|$)/', $classes);
        $this->assertMatchesRegularExpression('/(^|\s)flex flex-col(\s|$)/', $classes);
    }

    #[Test]
    public function inside_the_editors_wrapper_it_fills_the_wrapper(): void
    {
        $classes = $this->classes(['fillHeight' => true], unwrapped: false);

        $this->assertMatchesRegularExpression('/(^|\s)h-full(\s|$)/', $classes);
        $this->assertDoesNotMatchRegularExpression('/(^|\s)min-h-full(\s|$)/', $classes);
    }

    #[Test]
    public function by_default_a_nested_row_draws_as_before(): void
    {
        $this->assertSame($this->classes([]), $this->classes(['fillHeight' => false]));
        $this->assertDoesNotMatchRegularExpression('/(^|\s)min-h-full(\s|$)/', $this->classes([]));
    }

    #[Test]
    public function a_top_level_row_ignores_it(): void
    {
        $this->assertDoesNotMatchRegularExpression('/(^|\s)min-h-full(\s|$)/', $this->classes(['fillHeight' => true], nested: false));
    }

    #[Test]
    public function the_builder_offers_it(): void
    {
        $names = array_map(fn ($property) => $property->name, (new RowBlock)->getPageBuilderProperties());

        $this->assertContains('fillHeight', $names);
    }
}
