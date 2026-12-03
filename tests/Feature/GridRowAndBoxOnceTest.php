<?php

namespace Trinavo\LivewirePageBuilder\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Trinavo\LivewirePageBuilder\Http\Livewire\RowBlock;
use Trinavo\LivewirePageBuilder\Services\PageBuilderService;
use Trinavo\LivewirePageBuilder\Tests\TestCase;

/**
 * A grid row lays its blocks in equal columns per screen; a nested row that asks
 * (`boxOnce`) leaves its padding, margins, border and shadow to its wrapper.
 */
class GridRowAndBoxOnceTest extends TestCase
{
    private function rowClasses(array $properties): string
    {
        return app(PageBuilderService::class)->getRowCssClassesFromProperties($properties);
    }

    #[Test]
    public function a_grid_row_has_columns_per_screen_and_no_flex(): void
    {
        $classes = $this->rowClasses(['flex' => 'grid', 'gridColumnsMobile' => '2', 'gridColumnsTablet' => '3', 'gridColumnsDesktop' => '3', 'flexWrap' => 'wrap', 'justifyContent' => 'justify-between', 'alignItems' => 'items-center', 'mobileGap' => '4']);

        $this->assertMatchesRegularExpression('/(^|\s)grid grid-cols-2 @3xl:grid-cols-3(\s|$)/', $classes);
        $this->assertStringNotContainsString('@7xl:grid-cols', $classes, 'the same count as the tablet is not repeated');
        $this->assertStringContainsString('items-center', $classes);
        $this->assertStringContainsString('gap-4', $classes);
        $this->assertDoesNotMatchRegularExpression('/(^|\s)(flex|flex-wrap|justify-between|justify-center)(\s|$)/', $classes);
    }

    #[Test]
    public function a_column_count_it_does_not_offer_is_one_column(): void
    {
        $this->assertMatchesRegularExpression('/(^|\s)grid-cols-1(\s|$)/', $this->rowClasses(['flex' => 'grid', 'gridColumnsMobile' => '7', 'gridColumnsTablet' => '7', 'gridColumnsDesktop' => '7']));
    }

    #[Test]
    public function flex_rows_are_drawn_as_before(): void
    {
        $this->assertSame('flex flex-row justify-center w-full h-full', $this->rowClasses([]));
        $this->assertSame('flex flex-col flex-wrap justify-start items-center w-full gap-2 h-full', $this->rowClasses(['flex' => 'col', 'flexWrap' => 'wrap', 'justifyContent' => 'justify-start', 'alignItems' => 'items-center', 'mobileGap' => '2']));
    }

    private function nestedRow(array $properties, bool $unwrapped = false): RowBlock
    {
        $row = new RowBlock;
        $row->isNested = true;
        $row->unwrapped = $unwrapped;
        $row->properties = $properties + ['mobilePaddingTop' => 4, 'tabletPaddingTop' => 4, 'desktopPaddingTop' => 4, 'mobileMarginBottom' => 2, 'tabletMarginBottom' => 2, 'desktopMarginBottom' => 2, 'borderWidth' => 'border-2', 'boxShadow' => 'shadow-lg', 'borderRadius' => 'rounded-2xl', 'backgroundColor' => '#fde68a'];

        return $row;
    }

    #[Test]
    public function a_nested_row_that_asks_leaves_its_box_to_the_wrapper(): void
    {
        $row = $this->nestedRow(['boxOnce' => true]);

        $this->assertDoesNotMatchRegularExpression('/(^|\s)(pt-4|mb-2|border-2|shadow-lg)(\s|$)/', $row->makeClasses());
        $this->assertStringContainsString('#fde68a', $row->makeInlineStyles(), 'the background stays: drawn twice it looks the same');
        $this->assertStringContainsString('rounded-2xl', $row->makeClasses(), 'so do its corners, or its background would show square ones');
    }

    #[Test]
    public function other_nested_rows_and_rows_without_a_wrapper_keep_their_box(): void
    {
        foreach ([$this->nestedRow([]), $this->nestedRow(['boxOnce' => true], unwrapped: true)] as $row) {
            $this->assertMatchesRegularExpression('/(^|\s)pt-4(\s|$)/', $row->makeClasses());
            $this->assertMatchesRegularExpression('/(^|\s)mb-2(\s|$)/', $row->makeClasses());
        }
    }

    #[Test]
    public function a_row_can_space_its_lines_apart_from_its_gap(): void
    {
        $classes = $this->rowClasses(['flexWrap' => 'wrap', 'mobileGap' => '10', 'mobileRowGap' => '4.5', 'desktopRowGap' => '6']);

        $this->assertStringContainsString('gap-10 gap-y-4.5 @7xl:gap-y-6', $classes);
        $this->assertStringNotContainsString('gap-y', $this->rowClasses(['mobileGap' => '4']), 'no space between lines: the gap does both, as before');
        $this->assertStringNotContainsString('gap-y', $this->rowClasses(['mobileRowGap' => '4; color: red']));
    }

    #[Test]
    public function a_block_placed_freely_takes_offsets_that_swap_in_right_to_left(): void
    {
        $service = app(PageBuilderService::class);
        $styles = $service->getInlineStylesFromProperties(['position' => 'absolute', 'insetTop' => '-80', 'insetEnd' => '-60', 'insetBottom' => '', 'insetStart' => 'left']);

        $this->assertStringContainsString('top: -80px', $styles);
        $this->assertStringContainsString('inset-inline-end: -60px', $styles);
        $this->assertStringNotContainsString('bottom', $styles);
        $this->assertStringNotContainsString('inset-inline-start', $styles, 'not a number: no offset');
        $this->assertSame('', (string) $service->getInlineStylesFromProperties([]));

        $shares = $service->getInlineStylesFromProperties(['position' => 'absolute', 'insetTop' => '26%', 'insetEnd' => '2.5%', 'insetStart' => '10%; color: red']);
        $this->assertStringContainsString('top: 26%', $shares);
        $this->assertStringContainsString('inset-inline-end: 2.5%', $shares);
        $this->assertStringNotContainsString('color', $shares);
    }

    #[Test]
    public function a_block_can_hide_what_spills_out_and_take_corners_in_px(): void
    {
        $service = app(PageBuilderService::class);

        $this->assertStringContainsString('overflow-hidden', $service->getCssClassesFromProperties(['clipContent' => true]));
        $this->assertStringNotContainsString('overflow-hidden', $service->getCssClassesFromProperties([]));
        $this->assertArrayHasKey('rounded-[28px]', (new RowBlock)->getBorderRadiusList());
    }

    /** Tiles that grow to share each line stop at a size: flex: 1 1 150px; max-width: 220px. */
    #[Test]
    public function a_block_can_stop_growing_at_a_size(): void
    {
        $service = app(PageBuilderService::class);

        $this->assertStringContainsString('max-width: 220px', $service->getInlineStylesFromProperties(['flexSize' => 'grow', 'maxWidthPx' => '220']));
        foreach (['', '0', 'wide', '-5'] as $value) {
            $this->assertStringNotContainsString('max-width', (string) $service->getInlineStylesFromProperties(['maxWidthPx' => $value]), "'{$value}'");
        }
    }

    /** Cards of a strip: grow to share a wide screen, never shrink (it scrolls instead). */
    #[Test]
    public function a_block_can_grow_without_ever_shrinking(): void
    {
        $classes = app(PageBuilderService::class)->getCssClassesFromProperties(['flexSize' => 'grow-keep']);

        $this->assertStringContainsString('grow', $classes);
        $this->assertStringContainsString('shrink-0', $classes);
        $this->assertStringNotContainsString('min-w-0', $classes);
    }
}
