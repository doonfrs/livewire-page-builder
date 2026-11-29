<?php

namespace Trinavo\LivewirePageBuilder\Tests\Feature;

use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Trinavo\LivewirePageBuilder\Http\Livewire\BlockProperties\RichTextProperty;
use Trinavo\LivewirePageBuilder\Support\Properties\RichTextProperty as RichTextPropertyDefinition;
use Trinavo\LivewirePageBuilder\Tests\TestCase;

/**
 * A words-only rich text (a title inside a block's own markup) offers bold, italic,
 * underline, strike-through, colour and links, and Quill keeps nothing else.
 */
class RichTextWordsOnlyTest extends TestCase
{
    #[Test]
    public function a_words_only_editor_keeps_only_the_word_formats(): void
    {
        Livewire::test(RichTextProperty::class, [
            'propertyName' => 'title',
            'propertyLabel' => 'Title',
            'currentValue' => 'Our <strong>best</strong> picks',
            'wordsOnly' => true,
        ])
            ->assertStatus(200)
            ->assertSee("formats: ['bold', 'italic', 'underline', 'strike', 'color', 'link']", false)
            ->assertDontSee("'link', 'image'", false);
    }

    #[Test]
    public function a_full_editor_is_unchanged(): void
    {
        Livewire::test(RichTextProperty::class, ['propertyName' => 'content', 'propertyLabel' => 'Content', 'currentValue' => '<p>Hi</p>'])
            ->assertStatus(200)
            ->assertSee("['link', 'image']", false)
            ->assertDontSee('formats:', false);
    }

    #[Test]
    public function the_definition_hands_the_mode_to_the_panel_and_fits_the_short_sheet(): void
    {
        $words = RichTextPropertyDefinition::make('title', 'Title')->wordsOnly();

        $this->assertTrue($words->toArray()['wordsOnly']);
        $this->assertFalse($words->needsRoom());
        $this->assertFalse(RichTextPropertyDefinition::make('content')->toArray()['wordsOnly']);
        $this->assertTrue(RichTextPropertyDefinition::make('content')->needsRoom());
    }
}
