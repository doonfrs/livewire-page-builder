<?php

namespace Trinavo\LivewirePageBuilder\Tests\Unit\Http\Livewire;

use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Trinavo\LivewirePageBuilder\Http\Livewire\BlockProperties\ColorPicker;
use Trinavo\LivewirePageBuilder\Tests\TestCase;

class ColorPickerTest extends TestCase
{
    #[Test]
    public function it_renders(): void
    {
        Livewire::test(ColorPicker::class, [
            'propertyName' => 'text_color',
            'propertyLabel' => 'Text Color',
            'currentValue' => 'secondary',
        ])
            ->assertStatus(200)
            ->assertSee('secondary');
    }

    /*
     * Both hosts clip an absolutely positioned popover - the builder sidebar is an
     * overflow-hidden aside, the live edit sheet a max-h-[40dvh] scroll container - so the
     * palette has to leave the panel and be positioned against the viewport instead.
     */
    #[Test]
    public function its_palette_is_teleported_and_positioned_against_the_viewport(): void
    {
        $html = Livewire::test(ColorPicker::class, [
            'propertyName' => 'text_color',
            'propertyLabel' => 'Text Color',
            'currentValue' => '',
        ])->html();

        $this->assertStringContainsString('x-teleport="body"', $html);
        $this->assertStringContainsString('positionPopover()', $html);
        $this->assertStringNotContainsString('absolute bottom-full', $html);
    }

    #[Test]
    public function it_repositions_the_palette_when_the_panel_scrolls_under_it(): void
    {
        $html = Livewire::test(ColorPicker::class, [
            'propertyName' => 'text_color',
            'propertyLabel' => 'Text Color',
            'currentValue' => '',
        ])->html();

        // Capture phase: scroll does not bubble, so a plain .window listener would miss the
        // properties panel's own scroll container.
        $this->assertStringContainsString('scroll.window.capture', $html);
        $this->assertStringContainsString('resize.window', $html);
    }

    #[Test]
    public function it_selects_a_theme_color(): void
    {
        Livewire::test(ColorPicker::class, [
            'propertyName' => 'text_color',
            'propertyLabel' => 'Text Color',
            'currentValue' => '',
        ])
            ->call('selectColor', 'primary')
            ->assertSet('currentValue', 'primary');
    }

    /*
     * A products grid puts 119 pickers on one live edit sheet. With every palette rendered
     * as markup that sheet was 9 MB and took seconds to open on a phone, so the swatches are
     * shipped as data and only drawn in the browser once a palette is opened.
     */
    #[Test]
    public function its_swatches_are_not_rendered_until_the_palette_is_opened(): void
    {
        $html = Livewire::test(ColorPicker::class, [
            'propertyName' => 'text_color',
            'propertyLabel' => 'Text Color',
            'currentValue' => '',
        ])->html();

        $this->assertStringContainsString('x-if="rendered"', $html);
        $this->assertStringContainsString('x-for="color in group.colors"', $html);
        // Keyed by position: labels are translated, and Arabic gives Base and Primary the
        // same word, so a label key made Alpine drop the Base group.
        $this->assertStringContainsString('x-for="(group, i) in palette.theme" :key="i"', $html);
        $this->assertStringNotContainsString("selectColor('primary')", $html);
        $this->assertStringNotContainsString('bg-indigo-500', $html);
        $this->assertStringNotContainsString('color-selected', $html);
        $this->assertLessThan(20000, strlen($html));
    }

    #[Test]
    public function its_palette_reaches_the_browser_as_data_with_translated_group_labels(): void
    {
        $component = Livewire::test(ColorPicker::class, [
            'propertyName' => 'text_color',
            'propertyLabel' => 'Text Color',
            'currentValue' => '',
        ]);

        $palette = $component->instance()->palette();

        $this->assertSame(['theme', 'tailwind'], array_keys($palette));
        $this->assertSame(['label' => __('Primary'), 'colors' => ['primary', 'primary-content']], $palette['theme'][1]);
        $this->assertContains('indigo-500', $palette['tailwind'][7]['colors']);
        // @js() escapes the JSON for an attribute; the colour names survive it untouched.
        $this->assertStringContainsString('indigo-500', $component->html());
    }

    /*
     * Public arrays are serialised into the snapshot of every picker on the sheet and sent
     * back on every request; the palettes never change, so they stay off it.
     */
    #[Test]
    public function the_palettes_are_not_part_of_its_snapshot(): void
    {
        $component = Livewire::test(ColorPicker::class, [
            'propertyName' => 'text_color',
            'propertyLabel' => 'Text Color',
            'currentValue' => '',
        ]);

        $data = $component->snapshot['data'];

        $this->assertArrayNotHasKey('presetColors', $data);
        $this->assertArrayNotHasKey('themeColors', $data);
    }
}
