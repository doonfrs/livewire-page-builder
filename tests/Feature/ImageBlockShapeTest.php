<?php

namespace Trinavo\LivewirePageBuilder\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Trinavo\LivewirePageBuilder\Blocks\ImageBlock;
use Trinavo\LivewirePageBuilder\Tests\TestCase;

/**
 * The picture's shape, width, crop and mirroring. With none of them set the block draws
 * exactly as it always did.
 */
class ImageBlockShapeTest extends TestCase
{
    private function html(array $properties): string
    {
        $block = new ImageBlock;
        $block->image = '/a.webp';
        foreach ($properties as $name => $value) {
            $block->{$name} = $value;
        }

        return $block->render();
    }

    #[Test]
    public function without_the_new_options_the_picture_draws_as_before(): void
    {
        $this->assertSame('<figure class="w-full"><img src="/a.webp" alt="" class="w-full h-auto object-cover" /></figure>', $this->html([]));
        $this->assertSame('<figure class="w-full"><a href="/x"><img src="/a.webp" alt="" class="w-full h-auto object-cover" style="border-radius: 24px" /></a></figure>', $this->html(['borderRadius' => 24, 'link' => '/x']));
    }

    #[Test]
    public function the_shape_options_style_the_picture(): void
    {
        $html = $this->html(['borderRadius' => 8, 'aspectRatio' => '21/8', 'minHeight' => '360', 'maxWidth' => '520', 'focusX' => '70', 'flip' => 'always']);

        $this->assertStringContainsString('style="border-radius: 8px; aspect-ratio: 21 / 8; min-height: 360px; max-width: 520px; margin-inline: auto; object-position: 70% 50%; transform: scaleX(-1)"', $html);
    }

    #[Test]
    public function a_picture_mirrored_for_right_to_left_languages_is_mirrored_only_there(): void
    {
        app()->setLocale('ar');
        $this->assertStringContainsString('transform: scaleX(-1)', $this->html(['flip' => 'rtl']));

        app()->setLocale('en');
        $this->assertStringNotContainsString('transform', $this->html(['flip' => 'rtl']));
    }

    #[Test]
    public function values_outside_the_lists_are_ignored(): void
    {
        $html = $this->html(['aspectRatio' => '1/1; color: red', 'maxWidth' => '9999', 'minHeight' => 'x', 'focusX' => '55', 'flip' => true]);

        $this->assertStringNotContainsString('style=', $html);
    }

    #[Test]
    public function the_builder_offers_the_options(): void
    {
        $names = array_map(fn ($property) => $property->name, (new ImageBlock)->getPageBuilderProperties());

        foreach (['aspectRatio', 'maxWidth', 'minHeight', 'focusX', 'focusY', 'flip'] as $name) {
            $this->assertContains($name, $names);
        }
    }
}
