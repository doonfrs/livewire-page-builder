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
    /** The editor's setup script, from initEditor() to where it loads the words. */
    private function setupScript(string $html): string
    {
        $start = strpos($html, 'initEditor() {');
        $end = strpos($html, 'this.loadContent(this.content)', (int) $start);
        $this->assertNotFalse($start);
        $this->assertNotFalse($end);

        return substr($html, $start, $end - $start);
    }

    #[Test]
    public function a_words_only_editor_keeps_only_the_word_formats(): void
    {
        $html = Livewire::test(RichTextProperty::class, [
            'propertyName' => 'title',
            'propertyLabel' => 'Title',
            'currentValue' => 'Our <strong>best</strong> picks',
            'wordsOnly' => true,
        ])->assertStatus(200)->html();

        $script = $this->setupScript($html);
        $this->assertStringContainsString('const wordsOnly = true;', $script);
        $this->assertStringContainsString("formats: ['bold', 'italic', 'underline', 'strike', 'color', 'background', 'link', 'size']", $script);
        $this->assertStringContainsString("[{ 'size': ['small', false, 'large', 'huge'] }]", $script);
    }

    #[Test]
    public function a_full_editor_is_unchanged(): void
    {
        $html = Livewire::test(RichTextProperty::class, ['propertyName' => 'content', 'propertyLabel' => 'Content', 'currentValue' => '<p>Hi</p>'])
            ->assertStatus(200)->html();

        $script = $this->setupScript($html);
        $this->assertStringContainsString('const wordsOnly = false;', $script);
        $this->assertStringContainsString("['link', 'image']", $script);
    }

    /**
     * A Blade conditional in the editor's script gets Livewire's marker, an HTML comment
     * opener that in a script comments out the rest of its line: the editor never starts
     * and every rich text field is an empty box (live edit, 2026-12-01).
     */
    #[Test]
    public function the_editor_script_holds_no_livewire_marker(): void
    {
        foreach ([true, false] as $wordsOnly) {
            $html = Livewire::test(RichTextProperty::class, ['propertyName' => 'title', 'propertyLabel' => 'Title', 'currentValue' => 'Hi', 'wordsOnly' => $wordsOnly])->html();
            $this->assertStringNotContainsString('<!--[if', $this->setupScript($html));
        }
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
