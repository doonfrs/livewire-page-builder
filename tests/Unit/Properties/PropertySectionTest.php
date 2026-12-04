<?php

namespace Trinavo\LivewirePageBuilder\Tests\Unit\Properties;

use PHPUnit\Framework\Attributes\Test;
use Trinavo\LivewirePageBuilder\Blocks\RichText;
use Trinavo\LivewirePageBuilder\Support\Block;
use Trinavo\LivewirePageBuilder\Support\Properties\CheckboxProperty;
use Trinavo\LivewirePageBuilder\Support\Properties\ColorProperty;
use Trinavo\LivewirePageBuilder\Support\Properties\CustomProperty;
use Trinavo\LivewirePageBuilder\Support\Properties\FlexibleSizeProperty;
use Trinavo\LivewirePageBuilder\Support\Properties\IconProperty;
use Trinavo\LivewirePageBuilder\Support\Properties\ImageProperty;
use Trinavo\LivewirePageBuilder\Support\Properties\PropertySection;
use Trinavo\LivewirePageBuilder\Support\Properties\ResponsiveSpacingProperty;
use Trinavo\LivewirePageBuilder\Support\Properties\RichTextProperty;
use Trinavo\LivewirePageBuilder\Support\Properties\SelectProperty;
use Trinavo\LivewirePageBuilder\Support\Properties\SimpleTextProperty;
use Trinavo\LivewirePageBuilder\Support\Properties\Tab;
use Trinavo\LivewirePageBuilder\Support\Properties\TextProperty;
use Trinavo\LivewirePageBuilder\Support\Properties\VideoProperty;
use Trinavo\LivewirePageBuilder\Tests\Fixtures\TabbedBlock;
use Trinavo\LivewirePageBuilder\Tests\TestCase;

class PropertySectionTest extends TestCase
{
    #[Test]
    public function a_section_stamps_its_tab_section_and_conditions_on_its_fields(): void
    {
        $properties = PropertySection::make('bento', 'Bento card')
            ->tab(Tab::STYLE)
            ->icon('heroicon-o-squares-2x2')
            ->columns(2)
            ->collapsed()
            ->visibleWhen('cardStyle', 'bento')
            ->schema([new ColorProperty('bentoColor', 'Card')])
            ->properties();

        $array = $properties[0]->toArray();

        $this->assertSame('bento', $array['group']);
        $this->assertSame('Bento card', $array['groupLabel']);
        $this->assertSame('heroicon-o-squares-2x2', $array['groupIcon']);
        $this->assertSame(2, $array['groupColumns']);
        $this->assertTrue($array['groupCollapsed']);
        $this->assertSame(Tab::STYLE, $array['tab']);
        $this->assertSame([['property' => 'cardStyle', 'values' => ['bento'], 'not' => false]], $array['conditions']);
    }

    #[Test]
    public function a_fields_own_section_and_tab_win_and_conditions_add_up(): void
    {
        $properties = PropertySection::make('outer', 'Outer')
            ->tab(Tab::STYLE)
            ->visibleWhen('a', 1)
            ->schema([
                (new TextProperty('own'))->setGroup('mine', 'Mine')->tab(Tab::ADVANCED)->visibleWhen('b', 2),
                null,
            ])
            ->properties();

        $this->assertCount(1, $properties);
        $this->assertSame('mine', $properties[0]->group);
        $this->assertSame(Tab::ADVANCED, $properties[0]->tab);
        $this->assertSame(['a', 'b'], array_column($properties[0]->conditions, 'property'));
    }

    /*
     * A section inside a section is a labelled part of it: Border holds Width, Color and
     * Corners under one heading instead of being three sections.
     */
    #[Test]
    public function a_nested_section_is_a_part_of_the_outer_one(): void
    {
        $properties = PropertySection::make('outer', 'Outer')
            ->tab(Tab::STYLE)
            ->visibleWhen('a', 1)
            ->schema([
                PropertySection::make('inner', 'Inner')->columns(3)->visibleWhen('b', 2)->schema([new TextProperty('x')]),
                new TextProperty('y'),
            ])
            ->properties();

        $this->assertSame(['outer', 'outer'], array_column($properties, 'group'));
        $this->assertSame('inner', $properties[0]->subsection);
        $this->assertSame('Inner', $properties[0]->subsectionLabel);
        $this->assertSame(3, $properties[0]->subsectionColumns);
        $this->assertNull($properties[1]->subsection);
        $this->assertSame(Tab::STYLE, $properties[0]->tab);
        $this->assertSame(['a', 'b'], array_column($properties[0]->conditions, 'property'));
    }

    #[Test]
    public function an_unknown_tab_falls_back_to_content(): void
    {
        $this->assertSame(Tab::CONTENT, (new TextProperty('x'))->tab('layout')->tab);
    }

    #[Test]
    public function flattening_unpacks_sections_and_keeps_order(): void
    {
        $flat = Block::flattenProperties([
            new TextProperty('a'),
            PropertySection::make('s')->schema([new TextProperty('b'), new TextProperty('c')]),
            'not-a-property',
            new TextProperty('d'),
        ]);

        $this->assertSame(['a', 'b', 'c', 'd'], array_map(fn ($p) => $p->name, $flat));
    }

    /*
     * Sections are only a way of writing the panel: saving, defaults and validation read
     * properties by name and must see the same flat list either way.
     */
    #[Test]
    public function a_block_declaring_sections_still_has_a_flat_property_list_and_defaults(): void
    {
        $block = new TabbedBlock;

        $names = array_map(fn ($p) => $p->name, $block->getOwnProperties());

        $this->assertSame(
            ['heading', 'mode', 'fancyNote', 'showBadge', 'badgeText', 'cardColor', 'footnote', 'panelColor'],
            $names
        );
        $this->assertContains('cardColor', array_map(fn ($p) => $p->name, $block->getAllProperties()));
        $this->assertSame('small print', $block->getPropertyValues()['footnote']);
        $this->assertSame('plain', $block->getPropertyValues()['mode']);
    }

    #[Test]
    public function live_edit_can_declare_a_section(): void
    {
        $block = new class extends TabbedBlock
        {
            public function getPageBuilderLiveEditProperties(): array
            {
                return [
                    PropertySection::make('quick')->schema([new TextProperty('heading', 'Heading')]),
                    'footnote',
                ];
            }
        };

        $this->assertSame(['heading', 'footnote'], $block->getLiveEditPropertyKeys());
    }

    #[Test]
    public function shared_properties_land_on_style_or_advanced(): void
    {
        $tabs = [];
        foreach ((new RichText)->getSharedProperties() as $property) {
            $tabs[$property->name] = $property->tab;
        }

        $this->assertSame(Tab::STYLE, $tabs['textColor']);
        $this->assertSame(Tab::STYLE, $tabs['backgroundColor']);
        $this->assertSame(Tab::STYLE, $tabs['forceDarkMode']);
        $this->assertSame(Tab::ADVANCED, $tabs['mobileWidth']);
        $this->assertSame(Tab::ADVANCED, $tabs['hiddenMobile']);
        $this->assertSame(Tab::ADVANCED, $tabs['padding']);
        $this->assertSame(Tab::ADVANCED, $tabs['zIndex']);
        $this->assertSame(Tab::ADVANCED, $tabs['lazyLoad']);
        $this->assertNotContains(null, $tabs);
    }

    #[Test]
    public function every_property_type_carries_the_panel_keys(): void
    {
        $properties = [
            new TextProperty('a'),
            new CheckboxProperty('a'),
            new ColorProperty('a'),
            new SelectProperty('a', 'A', ['x' => 'X']),
            new ImageProperty('a'),
            new VideoProperty('a'),
            new IconProperty('a'),
            new RichTextProperty('a'),
            new SimpleTextProperty('a'),
            new FlexibleSizeProperty('a', 'A', []),
            new ResponsiveSpacingProperty('a', 'A'),
            new CustomProperty('a', 'A', 'some-component'),
        ];

        foreach ($properties as $property) {
            $property->tab(Tab::STYLE)->visibleWhen('b', 'c')->section('s', 'S');
            $array = $property->toArray();

            foreach (['name', 'label', 'type', 'defaultValue', 'group', 'groupLabel', 'groupIcon', 'groupColumns', 'groupCollapsed'] as $key) {
                $this->assertArrayHasKey($key, $array, $property::class);
            }
            $this->assertSame(Tab::STYLE, $array['tab'], $property::class);
            $this->assertSame('s', $array['group'], $property::class);
            $this->assertCount(1, $array['conditions'], $property::class);
        }
    }
}
