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
    public function the_corner_field_is_the_pictures_own_px_size_only(): void
    {
        $corners = array_values(array_filter((new ImageBlock)->getAllProperties(), fn ($property) => $property->name === 'borderRadius'));

        $this->assertCount(1, $corners, 'the shared corner list wrote to the same name');
        $this->assertSame('px', $corners[0]->toArray()['unit'] ?? null);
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

    /** A cut-out standing in a tile: sized by height, a shadow that follows its outline. */
    #[Test]
    public function a_cut_out_takes_a_height_that_grows_and_a_drop_shadow(): void
    {
        $html = $this->html(['objectFit' => 'contain', 'heightMobile' => '150', 'heightDesktop' => '210', 'heightFluid' => '15', 'shadowY' => '14', 'shadowBlur' => '14', 'shadowColor' => 'rgba(74, 42, 29, 0.18)']);

        $this->assertStringContainsString('filter: drop-shadow(0 14px 14px rgba(74, 42, 29, 0.18)); height: clamp(150px, 15vw, 210px); width: auto; max-width: 100%; margin-inline: auto', $html);
        $this->assertStringContainsString('height: 200px;', $this->html(['heightMobile' => '200']));
        $this->assertStringContainsString('drop-shadow(0 8px 8px rgba(0, 0, 0, 0.25))', $this->html(['shadowY' => '8']));
    }

    /** An arched frame: round top, the corner size at the bottom, an outline set off it. */
    #[Test]
    public function an_arch_with_an_outline_set_off_the_picture(): void
    {
        $html = $this->html(['borderRadius' => 10, 'cornerShape' => 'arch', 'outlineWidth' => '1', 'outlineColor' => '#5B3A66', 'outlineOffset' => '6']);

        $this->assertStringContainsString('border-radius: 9999px 9999px 10px 10px; outline: 1px solid #5B3A66; outline-offset: 6px', $html);
        $this->assertStringContainsString('outline: 2px solid var(--color-primary)', $this->html(['outlineWidth' => '2', 'outlineColor' => 'primary']));
    }

    /** A small cut-out sized by width, pushed to the end side. */
    #[Test]
    public function a_small_cut_out_takes_a_width_that_grows_and_sits_at_the_end(): void
    {
        $this->assertStringContainsString('width: clamp(84px, 11vw, 150px); max-width: 100%; margin-inline-start: auto', $this->html(['widthMobile' => '84', 'widthDesktop' => '150', 'widthFluid' => '11', 'sizedAlign' => 'end']));
        $this->assertStringContainsString('width: 120px; max-width: 100%; margin-inline: auto', $this->html(['widthMobile' => '120']));
    }

    #[Test]
    public function values_outside_the_new_lists_are_ignored(): void
    {
        $html = $this->html(['shadowY' => '99', 'outlineWidth' => '1px; color: red', 'heightMobile' => 'tall', 'cornerShape' => 'blob']);

        $this->assertSame('<figure class="w-full"><img src="/a.webp" alt="" class="w-full h-auto object-cover" /></figure>', $html);
    }
}
