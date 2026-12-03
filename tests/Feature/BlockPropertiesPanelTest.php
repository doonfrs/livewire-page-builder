<?php

namespace Trinavo\LivewirePageBuilder\Tests\Feature;

use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Trinavo\LivewirePageBuilder\Blocks\RichText;
use Trinavo\LivewirePageBuilder\Http\Livewire\BlockProperties;
use Trinavo\LivewirePageBuilder\Http\Livewire\RowBlock;
use Trinavo\LivewirePageBuilder\Services\PageBuilderUIService;
use Trinavo\LivewirePageBuilder\Tests\Fixtures\PlainBlock;
use Trinavo\LivewirePageBuilder\Tests\Fixtures\TabbedBlock;
use Trinavo\LivewirePageBuilder\Tests\TestCase;

class BlockPropertiesPanelTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('page-builder.blocks', [TabbedBlock::class, PlainBlock::class]);
    }

    private function select(string $class = TabbedBlock::class, array $properties = [], string $blockId = 'block-1'): Testable
    {
        return Livewire::test(BlockProperties::class)
            ->dispatch('block-selected', blockId: $blockId, properties: $properties, blockClass: md5($class), blockAlias: 'tabbed');
    }

    /*
     * Folding a section or switching tabs was a request that re-rendered the whole panel,
     * and felt slower than opening the builder. Everything is drawn with the selection;
     * the browser shows and hides it.
     */
    #[Test]
    public function every_tab_and_section_is_drawn_with_the_selection(): void
    {
        $this->select()
            ->assertStatus(200)
            ->assertSeeHtml('data-pb-tab="content"')
            ->assertSeeHtml('data-pb-tab="style"')
            ->assertSeeHtml('data-pb-tab="advanced"')
            ->assertSee('Heading')
            ->assertSee('Show badge')
            ->assertSee('Footnote')
            ->assertSee('Panel color')
            ->assertSeeHtml('data-pb-section-toggle="advanced.width"');
    }

    #[Test]
    public function tabs_and_sections_open_in_the_browser_without_a_request(): void
    {
        $html = $this->select()->html();

        $this->assertStringContainsString('x-on:click="setTab(', $html);
        $this->assertStringContainsString('x-on:click="toggle(', $html);
        $this->assertStringContainsString('x-on:click="expandAll()"', $html);
        $this->assertStringNotContainsString('wire:click="setTab', $html);
        $this->assertStringNotContainsString('wire:click="toggleSection', $html);
        $this->assertStringNotContainsString('wire:click="expandAll', $html);
    }

    #[Test]
    public function a_block_type_starts_with_the_first_section_of_each_tab_open_unless_declared_closed(): void
    {
        $state = $this->select()->viewData('state');

        $this->assertContains('content.general', $state['open']);
        $this->assertNotContains('content.look', $state['open']);
        $this->assertNotContains('content.extras', $state['open']);
        $this->assertContains('style.general', $state['open']);
        $this->assertSame(md5(TabbedBlock::class), $state['cls']);
    }

    /*
     * The browser re-checks conditions on every change; the server only hands it each
     * field's conditions and the values to check them against.
     */
    #[Test]
    public function fields_carry_their_conditions_to_the_browser(): void
    {
        $component = $this->select();
        $state = $component->viewData('state');

        $component->assertSeeHtml('x-show="passes(');
        $fancyNote = collect($state['fields']['content.look'])->firstWhere('p', ['fancyNote']);
        $this->assertSame([['property' => 'mode', 'values' => ['fancy'], 'not' => false]], $fancyNote['c']);
        $this->assertSame('plain', $state['values']->mode);

        // A section's own condition is on each of its fields, so it hides with them.
        $cardColor = $state['fields']['style.fancyStyle'][0];
        $this->assertSame('mode', $cardColor['c'][0]['property']);
    }

    #[Test]
    public function a_change_is_kept_without_drawing_the_panel_again(): void
    {
        $component = $this->select()
            ->dispatch('updateBlockProperty', null, 'block-1', 'mode', 'fancy')
            ->assertSet('properties.mode', 'fancy')
            ->assertSet('selection', 1);

        $this->assertArrayNotHasKey('html', $component->effects);
    }

    #[Test]
    public function changes_to_another_block_are_ignored(): void
    {
        $this->select()
            ->dispatch('updateBlockProperty', null, 'block-2', 'mode', 'fancy')
            ->assertSet('properties.mode', 'plain');
    }

    #[Test]
    public function an_ungrouped_colour_is_routed_to_the_style_tab(): void
    {
        $component = $this->select()
            ->assertSeeHtml('data-pb-section-toggle="style.general"')
            ->assertSeeHtml('data-pb-color-field="panelColor"');

        $names = array_column($component->viewData('tabs')['style']['sections']['general']['properties'], 'name');
        $this->assertContains('panelColor', $names);
    }

    #[Test]
    public function the_shared_properties_sit_on_style_and_advanced(): void
    {
        $this->select()
            ->assertSeeHtml('data-pb-section-toggle="advanced.width"')
            ->assertSeeHtml('data-pb-section-toggle="advanced.hide"')
            ->assertSeeHtml('data-pb-section-toggle="style.color"')
            ->assertSeeHtml('data-pb-section-toggle="style.dark_mode"');
    }

    /*
     * Selects were a Livewire component each, carrying their options in their own
     * snapshots; colours carried a whole palette each, 14 KB a field.
     */
    #[Test]
    public function selects_and_colours_are_plain_markup_with_one_shared_palette(): void
    {
        $html = $this->select()->html();

        $this->assertStringContainsString('<select', $html);
        $this->assertStringNotContainsString('select-property', $html);
        $this->assertStringContainsString('data-pb-color-field="panelColor"', $html);
        $this->assertStringNotContainsString('color-picker-'.'block', $html);
        $this->assertSame(1, substr_count($html, 'data-pb-palette='));
        $this->assertSame(1, substr_count($html, 'x-teleport="body"'));
    }

    /*
     * The schemas (every select's options, every size list) are rebuilt from the block
     * class on the server; shipping them to the browser and back was most of the panel's
     * weight.
     */
    #[Test]
    public function the_schemas_are_not_part_of_the_snapshot(): void
    {
        $data = $this->select()->snapshot['data'];

        $this->assertArrayNotHasKey('blockProperties', $data);
        $this->assertArrayNotHasKey('propertyGroups', $data);
        $this->assertStringNotContainsString('Fancy note', json_encode($data));
    }

    /*
     * The body is keyed by the selection, so the next block's fields (and the browser's
     * state for them) are drawn afresh instead of morphed out of the last block's.
     */
    #[Test]
    public function each_selection_draws_a_fresh_body(): void
    {
        $component = $this->select()->assertSeeHtml('wire:key="pb-body-1"');

        $component->dispatch('block-selected', blockId: 'block-2', properties: [], blockClass: md5(PlainBlock::class), blockAlias: 'plain')
            ->assertSet('selection', 2)
            ->assertSeeHtml('wire:key="pb-body-2"');
    }

    #[Test]
    public function the_browser_gets_what_it_needs_to_count_changed_settings(): void
    {
        $state = $this->select(properties: ['heading' => 'Changed'])->viewData('state');

        $this->assertSame('Changed', $state['values']->heading);
        $this->assertSame('Hello', $state['defaults']->heading);
        $this->assertSame([['c' => [], 'p' => ['heading']]], $state['fields']['content.general']);
    }

    /*
     * A spacing field is twelve stored values; it counts as changed when any of them is.
     */
    #[Test]
    public function a_spacing_field_lists_every_value_behind_it(): void
    {
        $state = $this->select()->viewData('state');

        $padding = $state['fields']['advanced.padding'][0]['p'];
        $this->assertGreaterThan(1, count($padding));
        foreach ($padding as $name) {
            $this->assertTrue(property_exists($state['defaults'], $name), $name);
        }
    }

    #[Test]
    public function resetting_a_section_puts_its_defaults_back_and_tells_the_canvas(): void
    {
        $this->select(properties: ['heading' => 'Changed', 'footnote' => 'Changed'])
            ->call('resetSection', 'content.general')
            ->assertSet('properties.heading', 'Hello')
            ->assertSet('properties.footnote', 'Changed')
            ->assertSet('selection', 2)
            ->assertDispatched('updateBlockProperty', null, 'block-1', 'heading', 'Hello');
    }

    #[Test]
    public function an_inline_field_change_reaches_the_canvas(): void
    {
        $this->select()
            ->call('updateBlockProperty', '', 'block-1', 'heading', 'New')
            ->assertSet('properties.heading', 'New')
            ->assertDispatched('updateBlockProperty', '', 'block-1', 'heading', 'New');
    }

    /*
     * Rich text (Quill, its variables), images, videos and icons are Livewire components:
     * drawn with every selection they cost a server render each, even in a closed section.
     * They show their value and are fetched when clicked; sizes and spacing when their
     * section opens.
     */
    #[Test]
    public function heavy_fields_show_their_value_and_load_their_editor_when_opened(): void
    {
        config()->set('page-builder.blocks', [RichText::class]);

        $html = $this->select(RichText::class, ['content' => ['values' => ['en' => '<p>Welcome <b>in</b></p>']]])->html();

        $this->assertStringContainsString('data-pb-lazy-field="content"', $html);
        $this->assertStringContainsString('Welcome in', $html);
        $this->assertStringNotContainsString('id="rich-text-editor-', $html);
        // Fetched by the browser once visible, not rendered with the panel.
        $this->assertStringContainsString('__lazyLoad', $html);
        $this->assertStringNotContainsString('tabs tabs-boxed', $html);
    }

    #[Test]
    public function the_colour_swatches_carry_the_hosts_theme(): void
    {
        app(PageBuilderUIService::class)->setPreviewTheme(name: 'bloom-sense');

        $html = $this->select()->html();

        $this->assertStringContainsString('data-pb-theme data-theme="bloom-sense"', $html);
    }

    #[Test]
    public function a_row_opens_with_its_own_settings(): void
    {
        Livewire::test(BlockProperties::class)
            ->dispatch('row-selected', rowId: 'row-1', properties: [])
            ->assertStatus(200)
            ->assertSet('blockClass', RowBlock::class)
            ->assertSeeHtml('data-pb-tab="content"');
    }

    #[Test]
    public function a_missing_block_says_so(): void
    {
        Livewire::test(BlockProperties::class)
            ->dispatch('block-selected', blockId: 'b', properties: [], blockClass: md5('Nope'), blockAlias: 'page-builder-gone')
            ->assertSet('componentMissing', true)
            ->assertSee('Missing block component');
    }

    #[Test]
    public function the_block_class_cannot_be_set_from_the_browser(): void
    {
        $this->expectException(\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException::class);

        $this->select()->set('blockClass', PlainBlock::class);
    }
}
