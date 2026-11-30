<?php

namespace Trinavo\LivewirePageBuilder\Support\LayoutLab;

use Trinavo\LivewirePageBuilder\Support\Block;
use Trinavo\LivewirePageBuilder\Support\Properties\TextProperty;

/**
 * A plain box for the layout lab: a label, a height and, when set, a width of its own.
 * The lab finds every box by its label (data-lab) in the storefront and in the editor
 * and measures where the rows put it. Only registered while `page-builder.layout_lab`
 * is on (tests, local development), so owners never see it.
 */
class LabBox extends Block
{
    public $label = 'box';

    /** px */
    public $boxHeight = '40';

    /** px; empty fills whatever width the block is given */
    public $boxWidth = '';

    public function getPageBuilderLabel(): string
    {
        return 'Lab box';
    }

    public function getPageBuilderProperties(): array
    {
        return [
            new TextProperty('label', 'Label', defaultValue: $this->label),
            new TextProperty('boxHeight', 'Height (px)', defaultValue: $this->boxHeight),
            new TextProperty('boxWidth', 'Width (px)', defaultValue: $this->boxWidth),
        ];
    }

    public function render()
    {
        $label = e((string) $this->label);
        $height = max(1, (int) $this->boxHeight);
        $width = (int) $this->boxWidth > 0 ? 'width:'.(int) $this->boxWidth.'px;' : '';

        return <<<HTML
            <div data-lab="{$label}" style="display:block;box-sizing:border-box;height:{$height}px;{$width}background:#c7d2fe;outline:1px solid #4f46e5;outline-offset:-1px;font:12px/1 ui-monospace,monospace;color:#1e1b4b;padding:4px;overflow:hidden">{$label}</div>
            HTML;
    }
}
