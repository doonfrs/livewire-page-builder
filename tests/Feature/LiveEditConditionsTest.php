<?php

namespace Trinavo\LivewirePageBuilder\Tests\Feature;

use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Trinavo\LivewirePageBuilder\Http\Livewire\LiveEdit;
use Trinavo\LivewirePageBuilder\Models\BuilderPage;
use Trinavo\LivewirePageBuilder\Models\Theme;
use Trinavo\LivewirePageBuilder\Services\PageBuilderService;
use Trinavo\LivewirePageBuilder\Services\PageBuilderUIService;
use Trinavo\LivewirePageBuilder\Tests\Fixtures\LiveTabbedBlock;
use Trinavo\LivewirePageBuilder\Tests\TestCase;

/**
 * The live edit sheet hides the same fields the builder's panel does.
 */
class LiveEditConditionsTest extends TestCase
{
    protected Theme $theme;

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        config()->set('page-builder.blocks', [LiveTabbedBlock::class]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->theme = Theme::create(['name' => 'Test Theme', 'description' => 'Test']);

        BuilderPage::create([
            'key' => 'home',
            'theme_id' => $this->theme->id,
            'components' => [
                'row-1' => [
                    'properties' => [],
                    'blocks' => [
                        'block-1' => [
                            'alias' => app(PageBuilderService::class)->getClassAlias(LiveTabbedBlock::class),
                            'properties' => ['mode' => 'plain'],
                        ],
                    ],
                ],
            ],
        ]);

        app(PageBuilderUIService::class)->enableLiveEdit(true);
    }

    #[Test]
    public function a_field_carries_its_condition_to_the_browser(): void
    {
        $component = Livewire::test(LiveEdit::class)
            ->call('openBlock', ['page' => 'home', 'theme' => $this->theme->id, 'path' => ['row-1', 'block-1']])
            ->assertSee('Mode')
            ->assertSee('Fancy note')
            ->assertSeeHtml('x-show="shown(');

        $state = $component->viewData('state');
        $fancyNote = $state['fields']['content.look'][1]; // mode, fancyNote, ...
        $this->assertSame('mode', $fancyNote['c'][0]['property']);
        $this->assertSame('plain', $state['values']->mode);
    }

    /*
     * Each edit redrew the whole sheet, every field and editor, on the storefront where
     * most edits happen. A change is kept and echoed to the browser instead.
     */
    #[Test]
    public function a_change_is_kept_without_drawing_the_sheet_again(): void
    {
        $component = Livewire::test(LiveEdit::class)
            ->call('openBlock', ['page' => 'home', 'theme' => $this->theme->id, 'path' => ['row-1', 'block-1']])
            ->call('updateBlockProperty', null, null, 'mode', 'fancy')
            ->assertSet('properties.mode', 'fancy')
            ->assertDispatched('pb-sheet-value', name: 'mode', value: 'fancy');

        $this->assertArrayNotHasKey('html', $component->effects);
    }

    /*
     * The sheet has the panel's tabs; inside a tab every section is open, under a plain
     * heading, with nothing to fold.
     */
    #[Test]
    public function the_sheet_has_tabs_and_open_sections(): void
    {
        $html = Livewire::test(LiveEdit::class)
            ->call('openBlock', ['page' => 'home', 'theme' => $this->theme->id, 'path' => ['row-1', 'block-1']])
            ->assertSeeHtml('data-pb-tab-panel="content"')
            ->assertDontSeeHtml('data-pb-section-toggle=')
            ->assertDontSeeHtml('data-pb-expand-all')
            ->html();

        $this->assertStringNotContainsString('x-on:click="toggle(', $html);
    }

    /*
     * Pinned to the bottom, the sheet covered the block being edited. It can be dragged
     * aside by its header (not on phones, where floating covers more than it shows), and
     * the page behind is not dimmed while it floats. All in the browser.
     */
    #[Test]
    public function the_sheet_can_be_dragged_by_its_header_and_docked_again(): void
    {
        $html = Livewire::test(LiveEdit::class)
            ->call('openBlock', ['page' => 'home', 'theme' => $this->theme->id, 'path' => ['row-1', 'block-1']])
            ->html();

        $this->assertStringContainsString('data-pb-sheet-handle', $html);
        $this->assertStringContainsString('x-on:pointerdown="startDrag($event)"', $html);
        $this->assertStringContainsString('x-on:dblclick="dock()"', $html);
        $this->assertStringContainsString('data-pb-sheet-dock', $html);
        $this->assertStringContainsString('data-pb-search-toggle', $html);
        // A dark store theme must not leave its light text and dark controls on the light sheet.
        $this->assertStringContainsString('bg-white text-gray-900 shadow-2xl scheme-light', $html);
        $this->assertStringContainsString("matchMedia('(min-width: 640px)')", $html);
        $this->assertStringContainsString("floating() ? 'bg-transparent' : 'bg-black/40'", $html);
        $this->assertStringNotContainsString('wire:click="startDrag', $html);
    }

    #[Test]
    public function the_schemas_are_not_part_of_the_snapshot(): void
    {
        $data = Livewire::test(LiveEdit::class)
            ->call('openBlock', ['page' => 'home', 'theme' => $this->theme->id, 'path' => ['row-1', 'block-1']])
            ->snapshot['data'];

        $this->assertArrayNotHasKey('blockProperties', $data);
        $this->assertArrayNotHasKey('propertyGroups', $data);
        $this->assertStringNotContainsString('Fancy note', json_encode($data));
    }

    /*
     * Three rich text fields drew three full editors, toolbars and all, and the sheet was
     * a wall of them. Heavy fields show their value and open their editor on a click.
     */
    #[Test]
    public function heavy_fields_show_their_value_until_opened(): void
    {
        $page = BuilderPage::first();
        $components = $page->components;
        $components['row-1']['blocks']['block-1']['alias'] = app(PageBuilderService::class)->getClassAlias(\Trinavo\LivewirePageBuilder\Blocks\RichText::class);
        $components['row-1']['blocks']['block-1']['properties'] = ['content' => '<p>Hello sheet</p>'];
        $page->update(['components' => $components]);
        config()->set('page-builder.blocks', [\Trinavo\LivewirePageBuilder\Blocks\RichText::class]);

        $html = Livewire::test(LiveEdit::class)
            ->call('openBlock', ['page' => 'home', 'theme' => $this->theme->id, 'path' => ['row-1', 'block-1']])
            ->html();

        $this->assertStringContainsString('data-pb-lazy-field="content"', $html);
        $this->assertStringContainsString('Hello sheet', $html);
        $this->assertStringNotContainsString('id="rich-text-editor-', $html);
    }
}
