<?php

namespace Trinavo\LivewirePageBuilder\Tests\Feature;

use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Trinavo\LivewirePageBuilder\Http\Livewire\BlockProperties\RichTextProperty;
use Trinavo\LivewirePageBuilder\Tests\TestCase;

/**
 * The rich-text editor must not open HTML that Quill would strip: it shows it as code and
 * saves nothing until the owner edits it. The check itself runs in the browser, so this
 * pins that the editor carries it and checks against QuillSafeHtml's rules.
 */
class RichTextEditorGuardTest extends TestCase
{
    #[Test]
    public function the_editor_carries_the_quill_safe_check(): void
    {
        Livewire::test(RichTextProperty::class, [
            'propertyName' => 'content',
            'propertyLabel' => 'Content',
            'currentValue' => '<div style="display: flex;"><img src="/a.jpg"></div>',
        ])
            ->assertStatus(200)
            ->assertSee('this.loadContent(this.content)', false)
            ->assertSee('this.loadContent(newContent)', false)
            ->assertSee('rules.classPrefixes', false)
            ->assertSee('ql-align-', false)
            // The code button toggles its own field, not every editor on the panel.
            ->assertSee('if ($event.detail ===', false)
            ->assertSee('This section has its own design, so it opens as code.');
    }
}
