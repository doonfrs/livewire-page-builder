<div class="flex flex-col flex-1 min-h-0 h-full"
    {{-- Shipped once for the panel's one colour palette (<x-page-builder::color-popover>). --}}
    data-pb-palette="{{ json_encode($palette) }}"
    x-data="{
        {{-- The row or block the user just clicked, until the panel has caught up with it. --}}
        pending: null,
        current() {
            if ($wire.blockId) return 'b:' + $wire.blockId;
            if ($wire.rowId) return 'r:' + $wire.rowId;
            return null;
        },
        loading() {
            return this.pending !== null && this.pending !== this.current();
        },
    }"
    x-on:block-selected.window="pending = 'b:' + $event.detail.blockId"
    x-on:row-selected.window="pending = 'r:' + $event.detail.rowId">
    <!-- Header (fixed; title + block name on one line; only the content below scrolls) -->
    <div
        class="shrink-0 bg-gradient-to-r from-gray-800 to-gray-700 text-white px-4 py-2 border-b border-gray-700 shadow-md flex items-center justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <x-heroicon-o-adjustments-horizontal class="w-5 h-5 shrink-0" />
            <h2 class="text-base font-medium shrink-0">{{ __('Properties') }}</h2>
            <span class="text-xs font-mono bg-gray-900/50 rounded px-2 py-0.5 truncate min-w-0">
                {{ $blockLabel ?? __('No block selected') }}
            </span>
        </div>
        <div class="flex shrink-0 items-center gap-1">
            <x-page-builder::property-search class="hover:bg-white/10" />
            <button type="button" class="shrink-0 p-1 rounded hover:bg-white/10 transition-colors"
                x-on:click="$dispatch('close-properties-panel')" title="{{ __('Close') }}">
                <x-heroicon-o-x-mark class="w-6 h-6" />
            </button>
        </div>
    </div>

    <div class="relative flex min-h-0 flex-1 flex-col">
        {{-- Covers the previous block's fields the moment another one is clicked, instead of
             leaving them on screen until the new ones arrive. --}}
        <div x-cloak x-show="loading()" class="absolute inset-0 z-10 space-y-3 bg-white p-3 dark:bg-gray-800">
            <div class="h-8 animate-pulse rounded bg-gray-200 dark:bg-gray-700"></div>
            <div class="h-8 animate-pulse rounded bg-gray-200 dark:bg-gray-700"></div>
            <div class="h-8 animate-pulse rounded bg-gray-200 dark:bg-gray-700"></div>
            <div class="h-8 w-2/3 animate-pulse rounded bg-gray-200 dark:bg-gray-700"></div>
        </div>

        @if ($componentMissing)
            <div class="flex flex-col items-center justify-center h-64 text-center p-6 text-amber-700">
                <x-heroicon-o-exclamation-triangle class="w-12 h-12 text-amber-400 mb-3" />
                <div class="text-lg font-semibold">{{ __('Missing block component') }}</div>
                <div class="text-sm mt-1">
                    {{ __(':block (:alias) is no longer available. Remove or replace this block to keep the page working.', [
                        'block' => \Illuminate\Support\Str::of($missingBlockAlias ?? __('unknown'))->after('page-builder-')->replace('-', ' ')->headline(),
                        'alias' => $missingBlockAlias ?? __('unknown'),
                    ]) }}
                </div>
            </div>
        @elseif (empty($tabs))
            <div class="flex flex-col items-center justify-center h-64 text-center p-6">
                <x-heroicon-o-cube class="w-12 h-12 text-gray-300 mb-3 dark:text-gray-600" />
                <div class="text-gray-500 font-medium dark:text-gray-400">{{ __('No properties available') }}</div>
                <div class="text-gray-400 text-sm mt-1 dark:text-gray-500">
                    {{ __('Select a block to view and edit its properties') }}</div>
            </div>
        @else
            @include('page-builder::livewire.builder.partials.property-sections', [
                'storageKey' => 'pb-panel-view',
                'scrollClass' => 'pb-compact',
                'updateTarget' => null,
            ])
        @endif
    </div>

    {{-- Compact panel: smaller fonts across the main view and all property sub-components to gain space --}}
    <style>
        .pb-compact label,
        .pb-compact input,
        .pb-compact select,
        .pb-compact textarea {
            font-size: 0.75rem;
        }
    </style>
</div>
