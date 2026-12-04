{{--
    The search of a property form, as an icon in its host's header: a click unfolds a
    text box, which folds back to the icon when it loses focus empty. With a search typed
    it stays open, so a filtered list never hides what filters it.

    The fields live in the property-sections partial further down the host; the two talk
    through window events checked against the host ([data-pb-palette]), so the builder's
    panel and a live edit sheet on one page never search each other:
      pb-search        this box -> the partial, { query }
      pb-search-state  the partial -> this box, on each selection: { host, available }
--}}
<div x-data="{ available: false, open: false, q: '' }"
    x-on:pb-search-state.window="if ($event.detail.host && $event.detail.host.contains($el)) { available = $event.detail.available; q = ''; open = false; }"
    {{-- Until the next block's fields announce themselves. --}}
    x-on:block-selected.window="available = false; q = ''; open = false"
    x-on:row-selected.window="available = false; q = ''; open = false"
    x-show="available" x-cloak class="flex shrink-0 items-center">
    <button type="button" x-show="! open" data-pb-search-toggle title="{{ __('Search settings') }}"
        x-on:click="open = true; $nextTick(() => $refs.input.focus())"
        {{ $attributes->merge(['class' => 'shrink-0 rounded p-1 opacity-80 transition hover:opacity-100']) }}>
        <x-heroicon-o-magnifying-glass class="h-4 w-4" />
    </button>
    <input x-ref="input" x-show="open" x-cloak type="search" x-model="q" data-pb-search autocomplete="off"
        placeholder="{{ __('Search settings') }}"
        x-on:input="$dispatch('pb-search', { query: q })"
        x-on:blur="if (q.trim() === '') open = false"
        x-on:keydown.escape.stop="q = ''; $dispatch('pb-search', { query: '' }); open = false"
        class="w-36 rounded border border-gray-300 bg-white px-2 py-1 text-xs text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-200 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100" />
</div>
