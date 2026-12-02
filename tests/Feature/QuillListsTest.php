<?php

namespace Trinavo\LivewirePageBuilder\Tests\Feature;

use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Trinavo\LivewirePageBuilder\Blocks\RichText;
use Trinavo\LivewirePageBuilder\Support\QuillLists;
use Trinavo\LivewirePageBuilder\Tests\TestCase;

class QuillListsTest extends TestCase
{
    #[Test]
    public function a_bullet_list_written_by_the_editor_shows_as_bullets(): void
    {
        $saved = '<p>Perks</p><ol><li data-list="bullet"><span class="ql-ui" contenteditable="false"></span>Early access</li><li data-list="bullet"><span class="ql-ui" contenteditable="false"></span>توفير <strong>إضافي</strong></li></ol>';

        $this->assertSame('<p>Perks</p><ul><li>Early access</li><li>توفير <strong>إضافي</strong></li></ul>', QuillLists::toSemantic($saved));
    }

    #[Test]
    public function numbered_items_stay_numbered_and_mixed_kinds_split_into_their_own_lists(): void
    {
        $saved = '<ol><li data-list="ordered"><span class="ql-ui" contenteditable="false"></span>One</li><li data-list="ordered">Two</li><li data-list="bullet">Dot</li><li data-list="checked">Done</li></ol>';

        $this->assertSame('<ol><li>One</li><li>Two</li></ol><ul><li>Dot</li><li>Done</li></ul>', QuillLists::toSemantic($saved));
    }

    #[Test]
    public function other_markup_is_left_exactly_as_it_was(): void
    {
        $html = '<p class="ql-align-center">A &amp; B</p><ul><li>plain</li></ul><ol><li>first</li></ol>';

        $this->assertSame($html, QuillLists::toSemantic($html));
    }

    #[Test]
    public function the_rich_text_block_draws_editor_lists_as_bullets(): void
    {
        $content = ['multilingual' => true, 'values' => ['en' => '<ol><li data-list="bullet"><span class="ql-ui" contenteditable="false"></span>Early access</li></ol>'], 'default_locale' => 'en'];

        Livewire::test(RichText::class, ['content' => $content])
            ->assertStatus(200)
            ->assertSeeHtml('<ul><li>Early access</li></ul>');
    }
}
