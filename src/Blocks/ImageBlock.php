<?php

namespace Trinavo\LivewirePageBuilder\Blocks;

use Trinavo\LivewirePageBuilder\Support\Block;
use Trinavo\LivewirePageBuilder\Support\Properties\CheckboxProperty;
use Trinavo\LivewirePageBuilder\Support\Properties\ColorProperty;
use Trinavo\LivewirePageBuilder\Support\Properties\FlexibleSizeProperty;
use Trinavo\LivewirePageBuilder\Support\Properties\ImageProperty;
use Trinavo\LivewirePageBuilder\Support\Properties\PropertySection;
use Trinavo\LivewirePageBuilder\Support\Properties\SelectProperty;
use Trinavo\LivewirePageBuilder\Support\Properties\Tab;
use Trinavo\LivewirePageBuilder\Support\Properties\TextProperty;

class ImageBlock extends Block
{
    public $image = null;

    /** A picture of its own for right-to-left languages (artwork with words in it); empty: the same picture. */
    public $imageRtl = null;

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

    /** Fill the cell it sits in, top to bottom (a picture beside a taller card in a row that stretches its cells). */
    public $fillCell = false;

    /** Where the crop keeps the picture, 0 to 100 (%) across and down; '' is the middle. */
    public $focusX = '';

    public $focusY = '';

    /** Mirror the picture left to right: '' never, 'always', or 'rtl' only in right-to-left languages. */
    public $flip = '';

    /**
     * A soft shadow that follows the picture's own outline (a cut-out casts it, not its
     * box): px down, px of blur, and its colour (empty: a quarter black).
     */
    public $shadowY = '';

    public $shadowBlur = '';

    public $shadowColor = null;

    /** '' keeps the corners; 'arch' rounds the top fully, the bottom keeps the corner size. */
    public $cornerShape = '';

    /** A line around the picture (following its corners): px wide, its colour, px away. */
    public $outlineWidth = '';

    public $outlineColor = null;

    public $outlineOffset = '';

    /**
     * Sized by height (a cut-out standing in a tile): px on phones, px on computers and how
     * fast it grows between (vw); as wide as the height allows, centred.
     */
    public $heightMobile = '';

    public $heightDesktop = '';

    public $heightFluid = '';

    /** Or sized by width (a small cut-out): px on phones, px on computers, how fast it grows. */
    public $widthMobile = '';

    public $widthDesktop = '';

    public $widthFluid = '';

    /** Where a picture sized by height or width sits in its cell: '' the middle, 'start', 'end'. */
    public $sizedAlign = '';

    /** A sized picture never wider than this share of its cell (MAX_SHARES); empty: the whole cell. */
    public $maxShare = '';

    public const MAX_SHARES = ['40%', '50%', '60%', '62%', '65%', '70%', '75%', '80%', '85%', '90%'];

    public const WIDTHS = ['60', '64', '72', '84', '96', '100', '110', '120', '130', '140', '150', '160', '170', '180', '190', '200', '220', '240', '260', '280', '300', '320', '360', '400'];

    public const WIDTH_FLUIDS = ['6', '8', '9', '10', '11', '12', '13', '14', '15', '16', '18', '20', '24'];

    public const SHADOW_OFFSETS = ['2', '3', '4', '6', '8', '10', '12', '14', '16', '18', '20', '24', '28', '32'];

    public const SHADOW_BLURS = ['4', '6', '8', '10', '12', '14', '16', '18', '20', '24', '28', '32', '40'];

    public const OUTLINE_WIDTHS = ['1', '2', '3', '6', '8'];

    public const OUTLINE_OFFSETS = ['-8', '-6', '-2', '-1', '0', '2', '3', '4', '5', '6', '8', '10', '12', '16'];

    public const HEIGHTS = ['80', '100', '120', '130', '140', '150', '160', '180', '200', '210', '220', '240', '260', '280', '300', '320', '360', '400'];

    public const HEIGHT_FLUIDS = ['8', '10', '12', '14', '15', '16', '18', '20', '24', '28', '32'];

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

    /**
     * The picture rounds its own corners in px (borderRadius below). The shared corner
     * list wrote Tailwind classes to the same name: it showed no choice for a px value,
     * and a class picked from it was read by the picture as 0.
     */
    protected function getBorderProperties(): array
    {
        return array_values(array_filter(self::flattenProperties(parent::getBorderProperties()), fn ($property) => $property->name !== 'borderRadius'));
    }

    public function getPageBuilderProperties(): array
    {
        return [
            ImageProperty::make(name: 'image', label: __('Image')),
            ImageProperty::make(name: 'imageRtl', label: __('Picture for right-to-left languages')),
            TextProperty::make(name: 'alt', label: __('Alt Text'), defaultValue: $this->alt),
            TextProperty::make(name: 'caption', label: __('Caption'), defaultValue: $this->caption),
            PropertySection::make('link', __('Link'))->icon('heroicon-o-link')->schema([
                TextProperty::make(name: 'link', label: __('Link URL'), defaultValue: $this->link),
                new CheckboxProperty('openInNewTab', __('Open in New Tab'), false),
            ]),
            PropertySection::make('picture', __('Picture'))->tab(Tab::STYLE)->icon('heroicon-o-photo')->schema([
                new SelectProperty('objectFit', __('Object Fit'), [
                    'cover' => __('Cover'),
                    'contain' => __('Contain'),
                    'fill' => __('Fill'),
                    'none' => __('None'),
                ], $this->objectFit),
                new SelectProperty('aspectRatio', __('Picture shape'), ['' => __("The picture's own")] + $this->options(self::SHAPES, fn ($shape) => str_replace('/', ' : ', $shape)), $this->aspectRatio),
                new FlexibleSizeProperty(
                    name: 'borderRadius',
                    label: __('Border Radius'),
                    classes: [],
                    allowCustom: true,
                    unit: 'px',
                    defaultValue: $this->borderRadius
                ),
                new SelectProperty('cornerShape', __('Corner shape'), ['' => __('As set above'), 'arch' => __('Arch (round top)')], $this->cornerShape),
                new SelectProperty('flip', __('Mirror the picture'), ['' => __('No'), 'always' => __('Always'), 'rtl' => __('In right-to-left languages')], $this->flip),
                PropertySection::make('focus', __('Keep in view'))->columns(2)->schema([
                    new SelectProperty('focusX', __('Keep in view across'), ['' => __('Middle')] + $this->options(self::FOCUS, fn ($pct) => $pct.'%'), $this->focusX),
                    new SelectProperty('focusY', __('Keep in view down'), ['' => __('Middle')] + $this->options(self::FOCUS, fn ($pct) => $pct.'%'), $this->focusY),
                ]),
            ]),
            PropertySection::make('picture_shadow', __('Shadow and outline'))->tab(Tab::STYLE)->icon('heroicon-o-sun')->schema([
                new SelectProperty('shadowY', __('Shadow under the picture'), ['' => __('None')] + $this->options(self::SHADOW_OFFSETS, fn ($px) => $px.' px'), $this->shadowY),
                new SelectProperty('shadowBlur', __('Shadow softness'), ['' => __('Default')] + $this->options(self::SHADOW_BLURS, fn ($px) => $px.' px'), $this->shadowBlur),
                new ColorProperty('shadowColor', __('Shadow colour'), null),
                new SelectProperty('outlineWidth', __('Outline'), ['' => __('None')] + $this->options(self::OUTLINE_WIDTHS, fn ($px) => $px.' px'), $this->outlineWidth),
                new ColorProperty('outlineColor', __('Outline colour'), null),
                new SelectProperty('outlineOffset', __('Outline distance'), ['' => '0 px'] + $this->options(self::OUTLINE_OFFSETS, fn ($px) => $px.' px'), $this->outlineOffset),
            ]),
            PropertySection::make('picture_size', __('Picture size'))->tab(Tab::ADVANCED)->icon('heroicon-o-arrows-pointing-out')->schema([
                new SelectProperty('maxWidth', __('Largest width'), ['' => __('The whole cell')] + $this->options(self::MAX_WIDTHS, fn ($px) => $px.' px'), $this->maxWidth),
                new SelectProperty('maxShare', __('A sized picture never wider than'), ['' => __('The whole cell')] + array_combine(self::MAX_SHARES, array_map(fn (string $share) => __(':share of the cell', ['share' => $share]), self::MAX_SHARES)), $this->maxShare),
                new SelectProperty('sizedAlign', __('Position of a sized picture'), ['' => __('Center'), 'start' => __('Start'), 'end' => __('End')], $this->sizedAlign),
                new CheckboxProperty('fillCell', __('Fill the height of its cell'), defaultValue: $this->fillCell),
                new SelectProperty('minHeight', __('Smallest height'), ['' => __('None')] + $this->options(self::MIN_HEIGHTS, fn ($px) => $px.' px'), $this->minHeight),
                PropertySection::make('height', __('Height'))->schema([
                    new SelectProperty('heightMobile', __('Height on phones'), ['' => __('As wide as the cell')] + $this->options(self::HEIGHTS, fn ($px) => $px.' px'), $this->heightMobile),
                    new SelectProperty('heightDesktop', __('Height on computers'), ['' => __('Same as on phones')] + $this->options(self::HEIGHTS, fn ($px) => $px.' px'), $this->heightDesktop),
                    new SelectProperty('heightFluid', __('How fast the height grows with the screen'), ['' => __('Default')] + $this->options(self::HEIGHT_FLUIDS, fn ($vw) => $vw.'vw'), $this->heightFluid),
                ]),
                PropertySection::make('width', __('Width'))->schema([
                    new SelectProperty('widthMobile', __('Width on phones'), ['' => __('As wide as the cell')] + $this->options(self::WIDTHS, fn ($px) => $px.' px'), $this->widthMobile),
                    new SelectProperty('widthDesktop', __('Width on computers'), ['' => __('Same as on phones')] + $this->options(self::WIDTHS, fn ($px) => $px.' px'), $this->widthDesktop),
                    new SelectProperty('widthFluid', __('How fast the width grows with the screen'), ['' => __('Default')] + $this->options(self::WIDTH_FLUIDS, fn ($vw) => $vw.'vw'), $this->widthFluid),
                ]),
            ]),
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
        if ($this->fillCell) {
            $style[] = 'height: 100%';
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
        if ($this->cornerShape === 'arch') {
            $style[] = "border-radius: 9999px 9999px {$radiusPx}px {$radiusPx}px";
        }
        $shadowY = $this->listed($this->shadowY, self::SHADOW_OFFSETS);
        if ($shadowY !== null) {
            $blur = $this->listed($this->shadowBlur, self::SHADOW_BLURS) ?? $shadowY;
            $style[] = "filter: drop-shadow(0 {$shadowY}px {$blur}px ".($this->cssColor('shadowColor') ?? 'rgba(0, 0, 0, 0.25)').')';
        }
        $outline = $this->listed($this->outlineWidth, self::OUTLINE_WIDTHS);
        if ($outline !== null) {
            $style[] = "outline: {$outline}px solid ".($this->cssColor('outlineColor') ?? 'currentColor');
            $style[] = 'outline-offset: '.($this->listed($this->outlineOffset, self::OUTLINE_OFFSETS) ?? '0').'px';
        }
        $low = $this->listed($this->heightMobile, self::HEIGHTS);
        $narrow = $this->listed($this->widthMobile, self::WIDTHS);
        if ($low !== null) {
            $high = $this->listed($this->heightDesktop, self::HEIGHTS) ?? $low;
            $fluid = $this->listed($this->heightFluid, self::HEIGHT_FLUIDS);
            $style[] = 'height: '.($high === $low || $fluid === null ? "{$low}px" : "clamp({$low}px, {$fluid}vw, {$high}px)");
            $style[] = 'width: auto';
            $style[] = 'max-width: 100%';
        } elseif ($narrow !== null) {
            $wide = $this->listed($this->widthDesktop, self::WIDTHS) ?? $narrow;
            $fluid = $this->listed($this->widthFluid, self::WIDTH_FLUIDS);
            $style[] = 'width: '.($wide === $narrow || $fluid === null ? "{$narrow}px" : "clamp({$narrow}px, {$fluid}vw, {$wide}px)");
            $style[] = 'max-width: '.($this->listed($this->maxShare, self::MAX_SHARES) ?? '100%');
        }
        if ($low !== null || $narrow !== null) {
            $style[] = match ($this->sizedAlign) {
                'start' => 'margin-inline-end: auto',
                'end' => 'margin-inline-start: auto',
                default => 'margin-inline: auto',
            };
        }

        return $style === [] ? '' : ' style="'.implode('; ', $style).'"';
    }

    private function listed(string|int|null $value, array $allowed): ?string
    {
        return in_array((string) $value, $allowed, true) ? (string) $value : null;
    }

    /** A colour option as a CSS value: its own value, or a theme colour's variable. */
    private function cssColor(string $property): ?string
    {
        $color = $this->parseColorProperty($property);
        if ($color->isEmpty()) {
            return null;
        }
        if ($color->isCss()) {
            return $color->value;
        }
        [$name, $alpha] = array_pad(explode('/', (string) $color->value, 2), 2, null);

        return $alpha !== null && is_numeric($alpha)
            ? "color-mix(in oklab, var(--color-{$name}) {$alpha}%, transparent)"
            : "var(--color-{$name})";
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

        $rtlPicture = trim((string) $this->imageRtl);
        $src = e($rtlPicture !== '' && in_array(app()->getLocale(), self::RTL_LOCALES, true) ? $rtlPicture : $this->image);
        $alt = e((string) $this->alt);
        $imgHtml = '<img src="'.$src.'" alt="'.$alt.'" class="w-full h-auto '.$objectFitClass.'"'.$pictureStyle.' />';

        if (! empty($this->link)) {
            $href = e($this->link);
            $target = $this->openInNewTab ? ' target="_blank" rel="noopener noreferrer"' : '';
            $imgHtml = '<a href="'.$href.'"'.$target.($this->fillCell ? ' class="block h-full"' : '').'>'.$imgHtml.'</a>';
        }

        $captionHtml = '';
        if (! empty($this->caption)) {
            $captionHtml = '<figcaption class="mt-2 text-sm text-center text-base-content/70">'.e($this->caption).'</figcaption>';
        }

        return '<figure class="w-full'.($this->fillCell ? ' h-full' : '').'">'.$imgHtml.$captionHtml.'</figure>';
    }
}
