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
    public function a_field_shows_once_its_condition_passes(): void
    {
        Livewire::test(LiveEdit::class)
            ->call('openBlock', ['page' => 'home', 'theme' => $this->theme->id, 'path' => ['row-1', 'block-1']])
            ->assertSee('Mode')
            ->assertDontSee('Fancy note')
            ->call('updateBlockProperty', null, null, 'mode', 'fancy')
            ->assertSee('Fancy note');
    }
}
