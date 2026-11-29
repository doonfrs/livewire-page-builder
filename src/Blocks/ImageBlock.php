<?php

namespace Trinavo\LivewirePageBuilder\Blocks;

use Trinavo\LivewirePageBuilder\Support\Block;
use Trinavo\LivewirePageBuilder\Support\Properties\CheckboxProperty;
use Trinavo\LivewirePageBuilder\Support\Properties\FlexibleSizeProperty;
use Trinavo\LivewirePageBuilder\Support\Properties\ImageProperty;
use Trinavo\LivewirePageBuilder\Support\Properties\SelectProperty;
use Trinavo\LivewirePageBuilder\Support\Properties\TextProperty;

class ImageBlock extends Block
{
    public $image = null;

    public $alt = null;

    public $link = null;

    public $openInNewTab = false;

    public $caption = null;

    public $objectFit = 'cover';

    public $borderRadius = 0;

    /** '' keeps the picture's own shape; else a width/height pair from SHAPES. */
    public $aspectRatio = '';

    /** px from MAX_WIDTHS; the picture stays centred in its cell. */
    public $maxWidth = '';

    /** px from MIN_HEIGHTS: never shorter than this (the picture is cropped to fit). */
    public $minHeight = '';

    /** Where the crop keeps the picture, 0 to 100 (%) across and down; '' is the middle. */
    public $focusX = '';

    public $focusY = '';

    /** Mirror the picture left to right: '' never, 'always', or 'rtl' only in right-to-left languages. */
    public $flip = '';

    /** Languages written right to left, where a picture mirrored for them faces the text. */
    private const RTL_LOCALES = ['ar', 'he', 'fa', 'ur'];

    public const SHAPES = ['1/1', '4/5', '5/4', '4/3', '3/4', '3/2', '2/3', '3/5', '7/8', '2/1', '16/9', '16/11', '16/7', '7/3', '21/9', '21/8'];

    public const MAX_WIDTHS = ['120', '160', '200', '240', '260', '280', '300', '320', '360', '400', '440', '480', '520', '560', '600', '640', '720', '800'];

    public const MIN_HEIGHTS = ['160', '200', '240', '280', '300', '320', '360', '400', '440', '480', '520', '560', '600'];

    public const FOCUS = ['0', '10', '20', '30', '40', '50', '60', '70', '80', '90', '100'];

    public function getPageBuilderLabel(): string
    {
        return __('Image Block');
    }

    public function getPageBuilderCategory(): string
    {
        return __('Content');
    }

    public function getPageBuilderIcon(): string
    {
        return 'pb-icon.image-block';
    }

    public function getPageBuilderProperties(): array
    {
        return [
            ImageProperty::make(name: 'image', label: __('Image')),
            TextProperty::make(name: 'alt', label: __('Alt Text'), defaultValue: $this->alt),
            TextProperty::make(name: 'link', label: __('Link URL'), defaultValue: $this->link),
            new CheckboxProperty('openInNewTab', __('Open in New Tab'), false),
            TextProperty::make(name: 'caption', label: __('Caption'), defaultValue: $this->caption),
            new SelectProperty('objectFit', __('Object Fit'), [
                'cover' => __('Cover'),
                'contain' => __('Contain'),
                'fill' => __('Fill'),
                'none' => __('None'),
            ], $this->objectFit),
            new FlexibleSizeProperty(
                name: 'borderRadius',
                label: __('Border Radius'),
                classes: [],
                allowCustom: true,
                unit: 'px',
                defaultValue: $this->borderRadius
            ),
            new SelectProperty('aspectRatio', __('Picture shape'), ['' => __("The picture's own")] + $this->options(self::SHAPES, fn ($shape) => str_replace('/', ' : ', $shape)), $this->aspectRatio),
            new SelectProperty('maxWidth', __('Largest width'), ['' => __('The whole cell')] + $this->options(self::MAX_WIDTHS, fn ($px) => $px.' px'), $this->maxWidth),
            new SelectProperty('minHeight', __('Smallest height'), ['' => __('None')] + $this->options(self::MIN_HEIGHTS, fn ($px) => $px.' px'), $this->minHeight),
            new SelectProperty('focusX', __('Keep in view across'), ['' => __('Middle')] + $this->options(self::FOCUS, fn ($pct) => $pct.'%'), $this->focusX),
            new SelectProperty('focusY', __('Keep in view down'), ['' => __('Middle')] + $this->options(self::FOCUS, fn ($pct) => $pct.'%'), $this->focusY),
            new SelectProperty('flip', __('Mirror the picture'), ['' => __('No'), 'always' => __('Always'), 'rtl' => __('In right-to-left languages')], $this->flip),
        ];
    }

    /**
     * @param  list<string>  $values
     * @return array<string, string>
     */
    private function options(array $values, callable $label): array
    {
        return array_combine($values, array_map($label, $values));
    }

    /**
     * The picture's own style: the radius as before, then the shape options, each only
     * from its list (anything else is ignored).
     */
    private function pictureStyle(): string
    {
        $style = [];
        $radiusPx = (int) $this->borderRadius;
        if ($radiusPx > 0) {
            $style[] = "border-radius: {$radiusPx}px";
        }
        if (in_array($this->aspectRatio, self::SHAPES, true)) {
            $style[] = 'aspect-ratio: '.str_replace('/', ' / ', $this->aspectRatio);
        }
        if (in_array((string) $this->minHeight, self::MIN_HEIGHTS, true)) {
            $style[] = "min-height: {$this->minHeight}px";
        }
        if (in_array((string) $this->maxWidth, self::MAX_WIDTHS, true)) {
            $style[] = "max-width: {$this->maxWidth}px";
            $style[] = 'margin-inline: auto';
        }
        $x = in_array((string) $this->focusX, self::FOCUS, true) ? $this->focusX : '';
        $y = in_array((string) $this->focusY, self::FOCUS, true) ? $this->focusY : '';
        if ($x !== '' || $y !== '') {
            $style[] = 'object-position: '.($x === '' ? '50' : $x).'% '.($y === '' ? '50' : $y).'%';
        }
        if ($this->flip === 'always' || ($this->flip === 'rtl' && in_array(app()->getLocale(), self::RTL_LOCALES, true))) {
            $style[] = 'transform: scaleX(-1)';
        }

        return $style === [] ? '' : ' style="'.implode('; ', $style).'"';
    }

    public function render()
    {
        $objectFitClass = match ($this->objectFit) {
            'contain' => 'object-contain',
            'fill' => 'object-fill',
            'none' => 'object-none',
            default => 'object-cover',
        };

        $pictureStyle = $this->pictureStyle();

        if (empty($this->image)) {
            return '<div class="flex items-center justify-center w-full h-40 bg-base-200 dark:bg-base-300 text-base-content/50 rounded-sm">'
                .e(__('No image selected'))
                .'</div>';
        }

        $src = e($this->image);
        $alt = e((string) $this->alt);
        $imgHtml = '<img src="'.$src.'" alt="'.$alt.'" class="w-full h-auto '.$objectFitClass.'"'.$pictureStyle.' />';

        if (! empty($this->link)) {
            $href = e($this->link);
            $target = $this->openInNewTab ? ' target="_blank" rel="noopener noreferrer"' : '';
            $imgHtml = '<a href="'.$href.'"'.$target.'>'.$imgHtml.'</a>';
        }

        $captionHtml = '';
        if (! empty($this->caption)) {
            $captionHtml = '<figcaption class="mt-2 text-sm text-center text-base-content/70">'.e($this->caption).'</figcaption>';
        }

        return '<figure class="w-full">'.$imgHtml.$captionHtml.'</figure>';
    }
}
