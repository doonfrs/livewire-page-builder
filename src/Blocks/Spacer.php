<?php

namespace Trinavo\LivewirePageBuilder\Blocks;

use Trinavo\LivewirePageBuilder\Support\Block;
use Trinavo\LivewirePageBuilder\Support\Properties\Tab;

class Spacer extends Block
{
    public $mobileWidth = 'w-full';

    public $tabletWidth = 'w-full';

    public $desktopWidth = 'w-full';

    public $mobileHeight = 'h-16';

    public $tabletHeight = 'h-16';

    public $desktopHeight = 'h-16';

    public $mobileMinHeight = null;

    public $tabletMinHeight = null;

    public $desktopMinHeight = null;

    /**
     * Empty space: no text, nothing to blur or turn.
     */
    protected function sharedSections(): ?array
    {
        return ['colors', 'background', 'border', 'spacing', 'size', 'visibility', 'position', 'performance'];
    }

    /**
     * Its height is the one thing a spacer is for, so its size comes first, on Content.
     */
    protected function getResponsiveProperties(): array
    {
        return array_map(fn ($property) => $property->tab(Tab::CONTENT), self::flattenProperties(parent::getResponsiveProperties()));
    }

    public function getPageBuilderLabel(): string
    {
        return __('Spacer');
    }

    public function getPageBuilderCategory(): string
    {
        return __('Layout');
    }

    public function getPageBuilderIcon(): string
    {
        return 'pb-icon.spacer';
    }

    public function render()
    {
        $heightClasses = $this->getPageBuilderHeightClasses();
        if ($this->editMode) {
            return "<div class='flex items-center justify-center text-gray-400 text-sm italic border border-dashed border-gray-300 w-full min-h-8 {$heightClasses}'>
                ".__('Spacer').'
            </div>';
        } else {

            return "<div class='w-full {$heightClasses}'></div>";
        }
    }
}
