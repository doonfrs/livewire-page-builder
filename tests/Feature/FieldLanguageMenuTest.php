<?php

namespace Trinavo\LivewirePageBuilder\Tests\Feature;

use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Trinavo\LivewirePageBuilder\Http\Livewire\BlockProperties\RichTextProperty;
use Trinavo\LivewirePageBuilder\Http\Livewire\BlockProperties\SimpleTextProperty;
use Trinavo\LivewirePageBuilder\Services\LocalizationService;
use Trinavo\LivewirePageBuilder\Tests\TestCase;

/**
 * A text field's language is a small menu among the field's own buttons, on the label's
 * line, not a row of tabs above the label.
 */
class FieldLanguageMenuTest extends TestCase
{
    protected function tearDown(): void
    {
        app(LocalizationService::class)->flushCache()->loadFromConfig();
        parent::tearDown();
    }

    public static function fields(): array
    {
        return ['rich text' => [RichTextProperty::class], 'plain text' => [SimpleTextProperty::class]];
    }

    private function render(string $field, array $locales): string
    {
        app(LocalizationService::class)->setContentLocales($locales);

        return Livewire::test($field, [
            'propertyName' => 'content',
            'propertyLabel' => 'Description',
            'currentValue' => ['multilingual' => true, 'values' => ['en' => 'Hello', 'ar' => 'مرحبا']],
        ])->assertStatus(200)->html();
    }

    #[Test]
    #[DataProvider('fields')]
    public function the_languages_are_a_menu_beside_the_variables_button(string $field): void
    {
        $html = $this->render($field, ['en' => 'English', 'ar' => 'Arabic']);

        $this->assertStringNotContainsString('locale-tab-', $html);
        $variables = strpos($html, __('Variables'));
        $menu = strpos($html, 'locale-option-en');
        $this->assertNotFalse($variables);
        $this->assertNotFalse($menu);
        $this->assertGreaterThan($variables, $menu, 'the menu sits after the Variables button');
        $this->assertStringContainsString('locale-option-ar', $html);
        $this->assertStringContainsString("wire:click=\"switchLocale('ar')\"", $html);
        $this->assertLessThan(strpos($html, '<textarea') ?: strpos($html, 'rich-text-editor-'), $menu, 'the menu sits above the field');
    }

    #[Test]
    #[DataProvider('fields')]
    public function one_language_shows_no_menu(string $field): void
    {
        $html = $this->render($field, ['en' => 'English']);

        $this->assertStringNotContainsString('locale-option-', $html);
    }
}
