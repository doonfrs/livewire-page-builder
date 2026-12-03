<?php

namespace Trinavo\LivewirePageBuilder\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Trinavo\LivewirePageBuilder\Blocks\ImageBlock;
use Trinavo\LivewirePageBuilder\Tests\TestCase;

/**
 * A picture can fill its cell's height, have a picture of its own for right-to-left
 * languages, and take a frame line drawn inside its edge.
 */
class ImageBlockFillAndRtlTest extends TestCase
{
    private function html(array $properties): string
    {
        $block = new ImageBlock;
        $block->image = '/en.webp';
        foreach ($properties as $name => $value) {
            $block->{$name} = $value;
        }

        return $block->render();
    }

    #[Test]
    public function a_picture_set_to_fill_takes_its_cells_height(): void
    {
        $this->assertSame(
            '<figure class="w-full h-full"><a href="/x" class="block h-full"><img src="/en.webp" alt="" class="w-full h-auto object-cover" style="min-height: 320px; height: 100%" /></a></figure>',
            $this->html(['fillCell' => true, 'minHeight' => '320', 'link' => '/x']),
        );
    }

    #[Test]
    public function right_to_left_languages_get_their_own_picture(): void
    {
        app()->setLocale('ar');
        $this->assertStringContainsString('src="/ar.webp"', $this->html(['imageRtl' => '/ar.webp']));
        app()->setLocale('en');
        $this->assertStringContainsString('src="/en.webp"', $this->html(['imageRtl' => '/ar.webp']));
        app()->setLocale('ar');
        $this->assertStringContainsString('src="/en.webp"', $this->html([]), 'without one, the same picture');
    }

    #[Test]
    public function a_frame_line_can_sit_inside_the_edge(): void
    {
        $this->assertStringContainsString('outline: 8px solid #FFFBF5; outline-offset: -8px', $this->html(['outlineWidth' => '8', 'outlineColor' => '#FFFBF5', 'outlineOffset' => '-8']));
    }
}
