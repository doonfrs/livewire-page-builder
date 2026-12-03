<?php

namespace Trinavo\LivewirePageBuilder\Tests\Fixtures;

use Trinavo\LivewirePageBuilder\Support\Block;
use Trinavo\LivewirePageBuilder\Support\Properties\CheckboxProperty;
use Trinavo\LivewirePageBuilder\Support\Properties\ColorProperty;
use Trinavo\LivewirePageBuilder\Support\Properties\PropertySection;
use Trinavo\LivewirePageBuilder\Support\Properties\SelectProperty;
use Trinavo\LivewirePageBuilder\Support\Properties\Tab;
use Trinavo\LivewirePageBuilder\Support\Properties\TextProperty;

/**
 * A block that uses every way of laying out the property panel: an ungrouped field, a
 * section on Content, a section that starts closed, fields shown only for one mode, and
 * an ungrouped colour the panel routes to Style by itself.
 */
class TabbedBlock extends Block
{
    public $heading = 'Hello';

    public $mode = 'plain';

    public $fancyNote = '';

    public $showBadge = false;

    public $badgeText = '';

    public $cardColor = null;

    public $footnote = '';

    public $panelColor = null;

    public function getPageBuilderProperties(): array
    {
        return [
            new TextProperty('heading', 'Heading', defaultValue: $this->heading),

            PropertySection::make('look', 'Look')
                ->tab(Tab::CONTENT)
                ->schema([
                    new SelectProperty('mode', 'Mode', ['plain' => 'Plain', 'fancy' => 'Fancy'], 'plain'),
                    (new TextProperty('fancyNote', 'Fancy note'))->visibleWhen('mode', 'fancy'),
                    new CheckboxProperty('showBadge', 'Show badge', false),
                    (new TextProperty('badgeText', 'Badge text'))->visibleWhen('showBadge', true),
                ]),

            PropertySection::make('fancyStyle', 'Fancy style')
                ->tab(Tab::STYLE)
                ->visibleWhen('mode', 'fancy')
                ->schema([
                    new ColorProperty('cardColor', 'Card color'),
                ]),

            PropertySection::make('extras', 'Extras')
                ->collapsed()
                ->schema([
                    new TextProperty('footnote', 'Footnote', defaultValue: 'small print'),
                ]),

            new ColorProperty('panelColor', 'Panel color'),
        ];
    }

    public function render()
    {
        return '<div>tabbed block</div>';
    }
}
