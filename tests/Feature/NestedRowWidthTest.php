<?php

namespace Trinavo\LivewirePageBuilder\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Trinavo\LivewirePageBuilder\Http\Livewire\RowBlock;
use Trinavo\LivewirePageBuilder\Tests\TestCase;

/**
 * A row inside a nested row is drawn with no wrapper around it, so one that asks to keep
 * its width (`widthWhenNested`) draws it itself; every other row stays full width.
 */
class NestedRowWidthTest extends TestCase
{
    private function classes(array $properties, bool $unwrapped): string
    {
        $row = new RowBlock;
        $row->isNested = true;
        $row->unwrapped = $unwrapped;
        $row->properties = $properties + ['selfCentered' => true, 'mobileWidth' => 'w-3/5', 'tabletWidth' => 'w-3/4', 'desktopWidth' => 'w-3/5'];

        return $row->makeClasses();
    }

    #[Test]
    public function a_row_inside_a_nested_row_that_asks_keeps_its_width(): void
    {
        $classes = $this->classes(['widthWhenNested' => true], unwrapped: true);

        $this->assertMatchesRegularExpression('/(^|\s)w-3\/5(\s|$)/', $classes);
        $this->assertDoesNotMatchRegularExpression('/(^|\s)w-full(\s|$)/', $classes);
    }

    #[Test]
    public function other_nested_rows_stay_full_width_as_before(): void
    {
        $before = $this->classes([], unwrapped: false);

        $this->assertSame($before, $this->classes([], unwrapped: true));
        // Inside a page row its wrapper draws the width, so the row itself never does.
        $this->assertSame($before, $this->classes(['widthWhenNested' => true], unwrapped: false));
        $this->assertMatchesRegularExpression('/(^|\s)w-full(\s|$)/', $before);
    }

    #[Test]
    public function a_nested_row_that_asks_is_a_block_without_auto_margins(): void
    {
        $row = new RowBlock;
        $row->isNested = true;
        $row->properties = ['selfCentered' => false, 'blockWhenNested' => true];
        $classes = $row->makeClasses();

        $this->assertMatchesRegularExpression('/(^|\s)block(\s|$)/', $classes);
        $this->assertDoesNotMatchRegularExpression('/inline-block|mx-auto/', $classes);

        $row->properties = ['selfCentered' => false];
        $this->assertMatchesRegularExpression('/(^|\s)inline-block(\s|$)/', $row->makeClasses());
    }
}
