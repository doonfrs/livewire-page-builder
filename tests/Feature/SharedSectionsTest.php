<?php

namespace Trinavo\LivewirePageBuilder\Tests\Feature;

use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Trinavo\LivewirePageBuilder\Http\Livewire\BlockProperties;
use Trinavo\LivewirePageBuilder\Support\Block;
use Trinavo\LivewirePageBuilder\Support\Properties\PropertyConditions;
use Trinavo\LivewirePageBuilder\Tests\Fixtures\PlainBlock;
use Trinavo\LivewirePageBuilder\Tests\Fixtures\TabbedBlock;
use Trinavo\LivewirePageBuilder\Tests\TestCase;

/**
 * The settings every block shares, in thirteen sections instead of twenty-five small
 * ones, and the search that finds any of them.
 */
class SharedSectionsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('page-builder.blocks', [TabbedBlock::class, PlainBlock::class, NoTextBlock::class]);
    }

    private function select(string $class = PlainBlock::class): Testable
    {
        return Livewire::test(BlockProperties::class)
            ->dispatch('block-selected', blockId: 'b1', properties: [], blockClass: md5($class), blockAlias: 'plain');
    }

    #[Test]
    public function style_and_advanced_hold_the_shared_sections_in_order(): void
    {
        $tabs = $this->select()->viewData('tabs');

        $this->assertSame(['general', 'background', 'typography', 'border', 'shadow', 'effects', 'dark_mode'], array_keys($tabs['style']['sections']));
        $this->assertSame(['spacing', 'size', 'visibility', 'position', 'transform', 'performance'], array_keys($tabs['advanced']['sections']));
    }

    /*
     * Border was three sections (width, colour, corners); it is one, in three parts.
     */
    #[Test]
    public function a_section_draws_its_parts_under_their_own_labels(): void
    {
        $component = $this->select();
        $border = $component->viewData('tabs')['style']['sections']['border'];

        $this->assertSame([__('Border Width'), __('Border Color'), __('Border Radius')], array_column($border['parts'], 'label'));
        $this->assertSame('grid grid-cols-4 gap-2', $border['parts'][0]['layout']);
        $this->assertSame('borderWidth', $border['parts'][0]['properties'][0]['name']);
        $component->assertSee(__('Border Color'));
    }

    #[Test]
    public function the_background_image_options_wait_for_an_image(): void
    {
        $background = $this->select()->viewData('tabs')['style']['sections']['background']['properties'];
        $position = collect($background)->firstWhere('name', 'backgroundPosition');

        $this->assertSame([['property' => 'backgroundImage', 'values' => [PropertyConditions::FILLED], 'not' => false]], $position['conditions']);
        $this->assertSame([], collect($background)->firstWhere('name', 'backgroundImage')['conditions']);
    }

    #[Test]
    public function a_block_can_leave_out_shared_sections_it_has_no_use_for(): void
    {
        $tabs = $this->select(NoTextBlock::class)->viewData('tabs');

        $this->assertArrayNotHasKey('typography', $tabs['style']['sections']);
        $this->assertArrayNotHasKey('transform', $tabs['advanced']['sections']);
        $this->assertArrayHasKey('spacing', $tabs['advanced']['sections']);
        $this->assertNotContains('mobileFontSize', array_map(fn ($p) => $p->name, (new NoTextBlock)->getSharedProperties()));
    }

    /*
     * A products grid has 200 settings. The search runs in the browser over each field's
     * label and its part's and section's, so "border" finds every border field.
     */
    #[Test]
    public function every_field_is_found_by_its_label_and_its_sections(): void
    {
        $component = $this->select()->assertSeeHtml('data-pb-search');
        $state = $component->viewData('state');

        $topWidth = $state['fields']['style.border'][1]['w'];
        $this->assertStringContainsString(mb_strtolower(__('Border')), $topWidth);
        $this->assertStringContainsString(mb_strtolower(__('Border Width')), $topWidth);
        $this->assertStringContainsString(mb_strtolower(__('Top')), $topWidth);
    }

    #[Test]
    public function the_search_never_goes_to_the_server(): void
    {
        $html = $this->select()->html();

        // An icon in the header that unfolds a box; the box only tells the fields below.
        $this->assertStringContainsString('data-pb-search-toggle', $html);
        $this->assertStringContainsString("\$dispatch('pb-search', { query: q })", $html);
        $this->assertStringContainsString("x-on:blur=\"if (q.trim() === '') open = false\"", $html);
        $this->assertStringNotContainsString('wire:model="q"', $html);
        $this->assertStringNotContainsString('wire:model.live="q"', $html);
    }
}

/**
 * A block with no text and no use for transforms.
 */
class NoTextBlock extends Block
{
    protected function sharedSections(): ?array
    {
        return array_values(array_diff(self::SHARED_SECTIONS, ['typography', 'transform']));
    }

    public function render()
    {
        return '<div></div>';
    }
}
