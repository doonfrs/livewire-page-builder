<?php

namespace Trinavo\LivewirePageBuilder\Tests\Unit\Http\Livewire;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;
use Trinavo\LivewirePageBuilder\Support\ColorPalette;
use Trinavo\LivewirePageBuilder\Tests\TestCase;

class ColorFieldTest extends TestCase
{
    private function field(string $value = '', string $themeAttributes = ''): string
    {
        return Blade::render(
            '<x-page-builder::color-field name="text_color" :value="$value" row-id="row-1" :block-id="null" :theme-attributes="$attributes" />',
            ['value' => $value, 'attributes' => $themeAttributes]
        );
    }

    private function popover(string $themeAttributes = ''): string
    {
        return Blade::render('<x-page-builder::color-popover :theme-attributes="$attributes" />', ['attributes' => $themeAttributes]);
    }

    #[Test]
    public function a_field_shows_its_current_value(): void
    {
        $this->assertStringContainsString('secondary', $this->field('secondary'));
    }

    /*
     * With the palette inside every field a products grid's Style tab was 2 MB, 14 KB a
     * colour. A field is now only its button; the host draws one palette for all of them.
     */
    #[Test]
    public function a_field_is_only_its_button(): void
    {
        $html = $this->field();

        $this->assertStringContainsString('data-pb-color-field="text_color"', $html);
        $this->assertStringContainsString('pb-color-open', $html);
        $this->assertStringNotContainsString('x-teleport', $html);
        $this->assertStringNotContainsString('wire:id', $html);
        $this->assertLessThan(2500, strlen($html));
    }

    /*
     * A pick calls the host's own updateBlockProperty(), with the row, block and name of
     * the field that opened the palette, and tells the host's script the new value.
     */
    #[Test]
    public function a_pick_goes_to_the_hosts_update_method_for_the_field_that_opened_it(): void
    {
        $field = $this->field();
        $popover = $this->popover();

        $this->assertStringContainsString('row-1', $field);
        $this->assertStringContainsString('$wire.updateBlockProperty(data.rowId, data.blockId, data.name, value)', $popover);
        $this->assertStringContainsString("'pb-value'", $popover);
        // Only for fields inside its own host.
        $this->assertStringContainsString('this.host()?.contains(field)', $popover);
    }

    /*
     * Both hosts clip an absolutely positioned popover - the builder sidebar is an
     * overflow-hidden aside, the live edit sheet a max-h-[40dvh] scroll container - so the
     * palette has to leave the panel and be positioned against the viewport instead.
     */
    #[Test]
    public function the_palette_is_teleported_and_positioned_against_the_viewport(): void
    {
        $html = $this->popover();

        $this->assertStringContainsString('x-teleport="body"', $html);
        $this->assertStringContainsString('positionPopover()', $html);
        $this->assertStringNotContainsString('absolute bottom-full', $html);
    }

    #[Test]
    public function it_repositions_the_palette_when_the_panel_scrolls_under_it(): void
    {
        $html = $this->popover();

        // Capture phase: scroll does not bubble, so a plain .window listener would miss the
        // properties panel's own scroll container.
        $this->assertStringContainsString('scroll.window.capture', $html);
        $this->assertStringContainsString('resize.window', $html);
    }

    #[Test]
    public function its_swatches_are_not_rendered_until_the_palette_is_opened(): void
    {
        $html = $this->popover();

        $this->assertStringContainsString('x-if="rendered"', $html);
        $this->assertStringContainsString('x-for="color in group.colors"', $html);
        // Keyed by position: labels are translated, and Arabic gives Base and Primary the
        // same word, so a label key made Alpine drop the Base group.
        $this->assertStringContainsString('x-for="(group, i) in palette.theme" :key="i"', $html);
        $this->assertStringContainsString("closest('[data-pb-palette]')", $html);
        $this->assertStringNotContainsString('bg-indigo-500', $html);
        $this->assertStringNotContainsString('primary-content', $html);
    }

    #[Test]
    public function the_palette_has_translated_group_labels_in_a_list(): void
    {
        $palette = ColorPalette::palette();

        $this->assertSame(['theme', 'tailwind'], array_keys($palette));
        $this->assertSame(['label' => __('Primary'), 'colors' => ['primary', 'primary-content']], $palette['theme'][1]);
        $this->assertContains('indigo-500', $palette['tailwind'][7]['colors']);
    }

    #[Test]
    public function the_swatches_show_the_hosts_theme(): void
    {
        $theme = 'data-pb-theme data-theme="bloom-sense"';

        // The current-value chip...
        $this->assertSame(1, substr_count($this->field('primary', $theme), $theme));
        // ...and the theme tab's grid template, which x-for stamps once per colour group.
        $this->assertSame(1, substr_count($this->popover($theme), $theme));
    }
}
