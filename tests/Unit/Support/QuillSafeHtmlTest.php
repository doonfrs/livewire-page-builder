<?php

namespace Trinavo\LivewirePageBuilder\Tests\Unit\Support;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Trinavo\LivewirePageBuilder\Support\QuillSafeHtml;

class QuillSafeHtmlTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function safeHtml(): array
    {
        return [
            'empty' => [''],
            'plain text' => ['Payment Here'],
            'paragraph' => ['<p>Payment Here</p>'],
            'what the editor writes' => ['<h2 class="ql-align-center">Title</h2><p><strong>Bold</strong>, <em>italic</em>, <u>u</u>, <s>s</s><br></p>'],
            'colour and background' => ['<p><span style="color: rgb(229, 41, 0); background-color: #fff;">Red</span></p>'],
            'link' => ['<p><a href="/products" target="_blank" rel="noopener noreferrer">Shop</a></p>'],
            'Quill 2 list' => ['<ol><li data-list="bullet"><span class="ql-ui" contenteditable="false"></span>One</li></ol>'],
            'b and i map to strong and em' => ['<p><b>Bold</b> <i>it</i></p>'],
            'variables' => ['<p>{app_name} &copy; {year}</p>'],
            'Arabic' => ['<p class="ql-align-right">مرحبا <strong>بك</strong></p>'],
            'the size menu' => ['<p>خصم <span class="ql-size-huge">20%</span> <span class="ql-size-small">only</span></p>'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unsafeHtml(): array
    {
        return [
            'a layout div' => ['<div style="display: flex;"><p>a</p><p>b</p></div>'],
            'a sized heading' => ['<h2 style="margin: 0; font-size: clamp(24px, 2.4vw, 32px);">Title</h2>'],
            'a weight on a span' => ['<p><span style="font-weight: 700;">Bold</span></p>'],
            'text-align as a style' => ['<p style="text-align: center;">Centered</p>'],
            'an inline svg' => ['<p><svg viewBox="0 0 24 24"><path d="M0 0h24"/></svg></p>'],
            'a picture with layout' => ['<p><img src="/a.jpg" style="aspect-ratio: 4/5; object-fit: cover;"></p>'],
            'a tailwind class' => ['<p><a href="/" class="no-underline">Shop</a></p>'],
            'an unknown attribute' => ['<p data-x="1">a</p>'],
        ];
    }

    #[Test]
    #[DataProvider('safeHtml')]
    public function quill_keeps_these(string $html): void
    {
        $this->assertTrue(QuillSafeHtml::check($html));
    }

    #[Test]
    #[DataProvider('unsafeHtml')]
    public function quill_would_drop_part_of_these(string $html): void
    {
        $this->assertFalse(QuillSafeHtml::check($html, allowImages: true));
    }

    #[Test]
    public function only_the_editor_accepts_its_own_pictures(): void
    {
        $picture = '<p><img src="/a.jpg" alt="A" width="300"></p>';

        $this->assertTrue(QuillSafeHtml::check($picture, allowImages: true));
        $this->assertFalse(QuillSafeHtml::check($picture));
    }

    #[Test]
    public function the_browser_rules_are_the_same_lists(): void
    {
        $rules = QuillSafeHtml::rules();

        $this->assertSame(QuillSafeHtml::TAGS, $rules['tags']);
        $this->assertSame(QuillSafeHtml::STYLES, $rules['styles']);
        $this->assertSame(QuillSafeHtml::IMAGE_ATTRIBUTES, $rules['imageAttributes']);
        $this->assertNull(QuillSafeHtml::rules(allowImages: false)['imageAttributes']);
    }
}
