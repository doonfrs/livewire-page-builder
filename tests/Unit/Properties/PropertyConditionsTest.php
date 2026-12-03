<?php

namespace Trinavo\LivewirePageBuilder\Tests\Unit\Properties;

use PHPUnit\Framework\Attributes\Test;
use Trinavo\LivewirePageBuilder\Support\Properties\PropertyConditions;
use Trinavo\LivewirePageBuilder\Support\Properties\TextProperty;
use Trinavo\LivewirePageBuilder\Tests\TestCase;

class PropertyConditionsTest extends TestCase
{
    private function passes(TextProperty $property, array $values): bool
    {
        return PropertyConditions::passes($property->conditions, $values);
    }

    #[Test]
    public function a_property_without_conditions_is_always_shown(): void
    {
        $this->assertTrue($this->passes(new TextProperty('a'), []));
    }

    #[Test]
    public function it_matches_one_value_or_any_of_several(): void
    {
        $one = (new TextProperty('a'))->visibleWhen('style', 'bento');
        $several = (new TextProperty('a'))->visibleWhen('style', ['bento', 'noir']);

        $this->assertTrue($this->passes($one, ['style' => 'bento']));
        $this->assertFalse($this->passes($one, ['style' => 'card']));
        $this->assertTrue($this->passes($several, ['style' => 'noir']));
        $this->assertFalse($this->passes($several, ['style' => null]));
    }

    #[Test]
    public function numbers_match_the_strings_a_select_stores(): void
    {
        $property = (new TextProperty('a'))->visibleWhen('columns', [3, 4]);

        $this->assertTrue($this->passes($property, ['columns' => '3']));
        $this->assertFalse($this->passes($property, ['columns' => '2']));
    }

    #[Test]
    public function a_boolean_matches_whatever_a_checkbox_sends(): void
    {
        $property = (new TextProperty('a'))->visibleWhen('showBadge', true);

        foreach ([true, 1, '1', 'true'] as $on) {
            $this->assertTrue($this->passes($property, ['showBadge' => $on]));
        }

        foreach ([false, 0, '0', '', null] as $off) {
            $this->assertFalse($this->passes($property, ['showBadge' => $off]));
        }

        $this->assertFalse($this->passes($property, []));
    }

    #[Test]
    public function filled_matches_any_value_that_is_not_empty(): void
    {
        $property = (new TextProperty('a'))->visibleWhen('image', PropertyConditions::FILLED);

        $this->assertTrue($this->passes($property, ['image' => 'photo.jpg']));
        $this->assertFalse($this->passes($property, ['image' => '']));
        $this->assertFalse($this->passes($property, ['image' => '   ']));
        $this->assertFalse($this->passes($property, []));
    }

    #[Test]
    public function filled_reads_multilingual_content_by_its_texts(): void
    {
        $property = (new TextProperty('a'))->visibleWhen('title', PropertyConditions::FILLED);

        $empty = ['multilingual' => true, 'values' => ['en' => '', 'ar' => '<p></p>'], 'default_locale' => 'en'];
        $filled = ['multilingual' => true, 'values' => ['en' => '', 'ar' => 'مرحبا'], 'default_locale' => 'en'];

        $this->assertFalse($this->passes($property, ['title' => $empty]));
        $this->assertTrue($this->passes($property, ['title' => $filled]));
    }

    #[Test]
    public function hidden_when_inverts_the_match(): void
    {
        $property = (new TextProperty('a'))->hiddenWhen('categoryTabs', '0');

        $this->assertFalse($this->passes($property, ['categoryTabs' => '0']));
        $this->assertTrue($this->passes($property, ['categoryTabs' => '4']));
    }

    #[Test]
    public function every_condition_has_to_pass(): void
    {
        $property = (new TextProperty('a'))
            ->visibleWhen('style', 'bento')
            ->visibleWhen('showBadge', true);

        $this->assertTrue($this->passes($property, ['style' => 'bento', 'showBadge' => true]));
        $this->assertFalse($this->passes($property, ['style' => 'bento', 'showBadge' => false]));
        $this->assertFalse($this->passes($property, ['style' => 'card', 'showBadge' => true]));
    }

    #[Test]
    public function it_lists_the_properties_conditions_read(): void
    {
        $property = (new TextProperty('a'))
            ->visibleWhen('style', 'bento')
            ->hiddenWhen('style', 'noir')
            ->visibleWhen('showBadge', true);

        $this->assertSame(['style', 'showBadge'], PropertyConditions::controllers($property->conditions));
    }
}
