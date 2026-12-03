@props([
    'name',
    'value' => '',
    'rowId' => null,
    'blockId' => null,
    // PageBuilderUIService::getPreviewThemeAttributes(), worked out once by the host.
    'themeAttributes' => '',
])
{{--
    One colour field: only its button. The palette is <x-page-builder::color-popover>,
    drawn once by the host (the property panel or the live edit sheet) and opened against
    whichever field asked for it. With the palette inside every field a products grid's
    Style tab was 2 MB of markup, 14 KB per colour.

    The field keeps its own value, for its swatch; the popover sets it on a pick.
--}}
<div class="relative" data-pb-color-field="{{ $name }}"
    x-data="{ value: @js((string) ($value ?? '')), rowId: @js($rowId), blockId: @js($blockId), name: @js($name) }">
    <button type="button" @click="$dispatch('pb-color-open', { field: $root })"
        class="color-picker-button flex items-center gap-2 p-2 border border-gray-300 bg-white rounded w-full dark:bg-gray-800 dark:border-gray-700 dark:text-gray-200">
        {{-- The swatch names the host's theme so `bg-primary` here is the store's primary,
             not daisyUI's. A utility outranks the theme's own background, so the class still
             wins on this element. --}}
        <div {!! $themeAttributes !!} class="w-6 h-6 shrink-0 rounded border border-gray-300 dark:border-gray-600 overflow-hidden"
            :class="value && !/^(#|rgb)/.test(value) ? 'bg-' + value : ''"
            :style="/^(#|rgb)/.test(value) ? 'background-color: ' + value : ''"></div>
        <span class="text-xs font-mono truncate flex-1 text-start text-gray-600 dark:text-gray-400"
            x-text="value || @js(__('None'))"></span>
        <x-heroicon-o-chevron-down class="w-4 h-4 shrink-0 text-gray-500 dark:text-gray-400" />
    </button>
</div>
