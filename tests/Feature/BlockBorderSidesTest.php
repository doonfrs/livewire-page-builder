<?php

namespace Trinavo\LivewirePageBuilder\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Trinavo\LivewirePageBuilder\Services\PageBuilderService;
use Trinavo\LivewirePageBuilder\Tests\TestCase;

class BlockBorderSidesTest extends TestCase
{
    #[Test]
    public function a_border_on_the_start_or_end_side_follows_the_way_the_words_read(): void
    {
        $service = app(PageBuilderService::class);

        $this->assertSame(['border-s', 'border-e-2'], $service->getBorderCssClassesFromProperties(['borderStartWidth' => 'border', 'borderEndWidth' => 'border-2']));
        $this->assertSame(['border-inline-start-color: rgb(11, 11, 11)', 'border-inline-end-color: #E5E5E5'], $service->getBorderInlineStylesFromProperties(['borderStartColor' => 'rgb(11, 11, 11)', 'borderEndColor' => '#E5E5E5']));
        $this->assertSame(['border-s-primary'], $service->getBorderCssClassesFromProperties(['borderStartColor' => 'primary']));
    }

    #[Test]
    public function every_side_still_gives_way_to_the_border_all_round(): void
    {
        $service = app(PageBuilderService::class);

        $this->assertSame(['border'], $service->getBorderCssClassesFromProperties(['borderWidth' => 'border', 'borderStartWidth' => 'border-2']));
        $this->assertSame([], $service->getBorderCssClassesFromProperties([]));
    }

    #[Test]
    public function a_border_can_be_dashed_or_dotted(): void
    {
        $service = app(PageBuilderService::class);

        $this->assertSame(['border-t-2', 'border-dashed'], $service->getBorderCssClassesFromProperties(['borderTopWidth' => 'border-2', 'borderStyle' => 'dashed']));
        $this->assertSame(['border'], $service->getBorderCssClassesFromProperties(['borderWidth' => 'border', 'borderStyle' => 'wavy']));
    }
}
