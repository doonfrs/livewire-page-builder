<?php

namespace Trinavo\LivewirePageBuilder\Tests\Unit\Properties;

use PHPUnit\Framework\Attributes\Test;
use Trinavo\LivewirePageBuilder\Support\PropertySummary;
use Trinavo\LivewirePageBuilder\Tests\TestCase;

class PropertySummaryTest extends TestCase
{
    #[Test]
    public function rich_text_shows_its_plain_text_in_the_current_language(): void
    {
        app()->setLocale('ar');

        $summary = PropertySummary::for(['type' => 'richtext'], ['values' => ['en' => '<p>Hello <b>there</b></p>', 'ar' => '<p>مرحبا&nbsp;بكم</p>']]);

        $this->assertSame('مرحبا بكم', $summary['text']);
    }

    #[Test]
    public function text_falls_back_to_the_first_language_that_has_any(): void
    {
        app()->setLocale('fr');

        $this->assertSame('Hello', PropertySummary::for(['type' => 'simpletext'], ['values' => ['fr' => '<p></p>', 'en' => 'Hello']])['text']);
        $this->assertSame('Plain', PropertySummary::for(['type' => 'simpletext'], 'Plain')['text']);
    }

    #[Test]
    public function long_text_is_cut_short(): void
    {
        $this->assertLessThanOrEqual(93, mb_strlen(PropertySummary::for(['type' => 'richtext'], str_repeat('word ', 100))['text']));
    }

    #[Test]
    public function an_image_shows_its_file_name_and_a_thumbnail(): void
    {
        $summary = PropertySummary::for(['type' => 'image'], 'https://cdn.example.com/page-builder/hero.webp?v=2');

        $this->assertSame('hero.webp', $summary['text']);
        $this->assertSame('https://cdn.example.com/page-builder/hero.webp?v=2', $summary['image']);
    }

    #[Test]
    public function a_video_and_an_icon_show_their_names_and_empty_shows_nothing(): void
    {
        $this->assertSame('intro.mp4', PropertySummary::for(['type' => 'video'], '/storage/intro.mp4')['text']);
        $this->assertNull(PropertySummary::for(['type' => 'video'], '/storage/intro.mp4')['image']);
        $this->assertSame('heroicon-o-star', PropertySummary::for(['type' => 'icon'], 'heroicon-o-star')['text']);
        $this->assertSame('', PropertySummary::for(['type' => 'image'], null)['text']);
    }
}
