<div class="flex flex-col flex-1 min-h-0 h-full"
    {{-- Shipped once for the panel's one colour palette (<x-page-builder::color-popover>). --}}
    data-pb-palette="{{ json_encode($palette) }}"
    {{--
        Everything after the first paint happens here, with no request: the open tab and
        sections (remembered per block type), which fields show by their conditions, and
        how many settings each section has changed. The server draws all of it once per
        selection and seeds this from the element keyed by $selection below.
    --}}
    x-data="{
        {{-- The row or block the user just clicked, until the panel has caught up with it. --}}
        pending: null,
        cls: null,
        tab: 'content',
        open: {},
        values: {},
        defaults: {},
        tabs: {},
        fields: {},
        memory: {},
        current() {
            if ($wire.blockId) return 'b:' + $wire.blockId;
            if ($wire.rowId) return 'r:' + $wire.rowId;
            return null;
        },
        loading() {
            return this.pending !== null && this.pending !== this.current();
        },
        seed(state) {
            this.cls = state.cls;
            this.values = state.values;
            this.defaults = state.defaults;
            this.tabs = state.tabs;
            this.fields = state.fields;
            const saved = this.recall()[state.cls];
            const tabs = Object.keys(state.tabs);
            this.tab = saved && tabs.includes(saved.tab) ? saved.tab : (tabs.includes('content') ? 'content' : tabs[0]);
            const open = {};
            (saved ? saved.open : state.open).forEach((id) => open[id] = true);
            this.open = open;
        },
        recall() {
            try { return JSON.parse(localStorage.getItem('pb-panel-view') || '{}'); } catch (e) { return this.memory; }
        },
        remember() {
            const all = this.recall();
            all[this.cls] = { tab: this.tab, open: Object.keys(this.open).filter((id) => this.open[id]) };
            this.memory = all;
            try { localStorage.setItem('pb-panel-view', JSON.stringify(all)); } catch (e) {}
        },
        setTab(tab) { this.tab = tab; this.remember(); },
        toggle(id) { this.open[id] = !this.open[id]; this.remember(); },
        expandAll() { (this.tabs[this.tab] || []).forEach((id) => this.open[id] = true); this.remember(); },
        collapseAll() { (this.tabs[this.tab] || []).forEach((id) => this.open[id] = false); this.remember(); },
        set(name, value) { this.values[name] = value; },
        {{-- A Livewire widget's change, after its request: [rowId, blockId, name, value]. --}}
        received(detail) {
            if (!Array.isArray(detail) || typeof detail[2] !== 'string') return;
            const [rowId, blockId] = detail;
            const mine = $wire.blockId ? String(blockId) === String($wire.blockId) : (!blockId && String(rowId) === String($wire.rowId));
            if (mine) this.values[detail[2]] = detail[3];
        },
        {{-- PropertyConditions::passes(), in the browser. Keep the two in step. --}}
        str(v) { return v === true ? '1' : (v === false || v === null || v === undefined ? '' : String(v)); },
        bool(v) { return ['1', 'true', 'on', 'yes'].includes(String(v).toLowerCase()); },
        filled(v) {
            if (v && typeof v === 'object') {
                if (v.values && typeof v.values === 'object') return Object.values(v.values).some((t) => this.str(t).replace(/<[^>]*>/g, '').trim() !== '');
                return Object.keys(v).length > 0;
            }
            return v !== false && this.str(v).trim() !== '';
        },
        matches(expected, actual) {
            return expected.some((e) => {
                if (e === '__pb_filled__') return this.filled(actual);
                if (typeof e === 'boolean') return this.bool(actual) === e;
                return !(actual && typeof actual === 'object') && this.str(actual) === this.str(e);
            });
        },
        passes(conditions) {
            return conditions.every((c) => this.matches(c.values || [], this.values[c.property]) !== !!c.not);
        },
        {{-- BlockProperties::differs(), in the browser. --}}
        norm(v) {
            if (v && typeof v === 'object') {
                const texts = v.values && typeof v.values === 'object' ? v.values : v;
                return JSON.stringify(Object.entries(texts).filter(([, t]) => t !== null && t !== ''));
            }
            return [null, undefined, false, '', '0', 0].includes(v) ? '' : (v === true ? '1' : String(v));
        },
        visibleIn(id) { return (this.fields[id] || []).some((f) => this.passes(f.c)); },
        changedIn(id) {
            return (this.fields[id] || []).filter((f) => this.passes(f.c) && f.p.some((n) => this.norm(this.values[n]) !== this.norm(this.defaults[n]))).length;
        },
        tabVisible(tab) { return (this.tabs[tab] || []).some((id) => this.visibleIn(id)); },
        tabChanged(tab) { return (this.tabs[tab] || []).some((id) => this.changedIn(id) > 0); },
    }"
    x-on:block-selected.window="pending = 'b:' + $event.detail.blockId"
    x-on:row-selected.window="pending = 'r:' + $event.detail.rowId"
    x-on:pb-value="set($event.detail.name, $event.detail.value)"
    x-on:update-block-property.camel.window="received($event.detail)">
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
        <button type="button" class="shrink-0 p-1 rounded hover:bg-white/10 transition-colors"
            x-on:click="$dispatch('close-properties-panel')" title="{{ __('Close') }}">
            <x-heroicon-o-x-mark class="w-6 h-6" />
        </button>
    </div>

    @if (! empty($tabs))
        <div wire:key="pb-tabs-{{ $selection }}" class="shrink-0 flex border-b border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800" role="tablist">
            @foreach ($tabs as $tabKey => $tab)
                <button type="button" role="tab" data-pb-tab="{{ $tabKey }}"
                    x-show="tabVisible(@js($tabKey))" x-on:click="setTab(@js($tabKey))"
                    :aria-selected="tab === @js($tabKey) ? 'true' : 'false'"
                    :class="tab === @js($tabKey) ? 'border-blue-500 text-blue-600 dark:text-blue-400' : 'border-transparent text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-100'"
                    class="flex flex-1 items-center justify-center gap-1.5 border-b-2 px-2 py-2 text-xs font-medium transition-colors">
                    <x-dynamic-component :component="$tab['icon']" class="w-4 h-4 shrink-0" />
                    <span class="truncate">{{ $tab['label'] }}</span>
                    <span x-cloak x-show="tabChanged(@js($tabKey))" class="size-1.5 shrink-0 rounded-full bg-blue-500" title="{{ __('Has changes') }}"></span>
                </button>
            @endforeach
        </div>
    @endif

    <!-- Scrollable content (only this area scrolls) -->
    <div class="relative flex-1 min-h-0 overflow-y-auto pb-compact">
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
        <div wire:key="pb-body-{{ $selection }}" wire:loading.class="opacity-60" wire:target="resetSection">
            {{-- Seeds the panel's script; a new selection brings a new key, so this runs again. --}}
            <div hidden x-init="seed(@js($state))"></div>

            <div class="flex justify-end gap-3 px-3 pt-2 text-[0.7rem] text-gray-500 dark:text-gray-400">
                <button type="button" x-on:click="expandAll()" data-pb-expand-all
                    class="hover:text-gray-800 dark:hover:text-gray-100">{{ __('Expand all') }}</button>
                <button type="button" x-on:click="collapseAll()"
                    class="hover:text-gray-800 dark:hover:text-gray-100">{{ __('Collapse all') }}</button>
            </div>

            @foreach ($tabs as $tabKey => $tab)
                <div x-cloak x-show="tab === @js($tabKey)" data-pb-tab-panel="{{ $tabKey }}">
                @foreach ($tab['sections'] as $section)
                    <section x-show="visibleIn(@js($section['id']))" class="border-b border-gray-100 dark:border-gray-700/60">
                        <div class="flex items-center">
                            <button type="button" x-on:click="toggle(@js($section['id']))"
                                data-pb-section-toggle="{{ $section['id'] }}"
                                aria-expanded="{{ $section['open'] ? 'true' : 'false' }}"
                                :aria-expanded="open[@js($section['id'])] ? 'true' : 'false'"
                                class="flex min-w-0 flex-1 items-center gap-2 px-3 py-2.5 text-start text-xs font-semibold uppercase tracking-wider text-gray-600 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-700/40">
                                <x-dynamic-component :component="$section['icon']" class="w-4 h-4 shrink-0 text-gray-400" />
                                <span class="min-w-0 flex-1 truncate">{{ $section['label'] }}</span>
                                <span x-cloak x-show="changedIn(@js($section['id'])) > 0" x-text="changedIn(@js($section['id']))"
                                    title="{{ __('Has changes') }}"
                                    class="shrink-0 rounded-full bg-blue-100 px-1.5 text-[0.65rem] font-medium normal-case tracking-normal text-blue-700 dark:bg-blue-900/50 dark:text-blue-300"></span>
                                <span class="shrink-0 text-gray-400 transition-transform" :class="open[@js($section['id'])] ? 'rotate-180' : ''">
                                    <x-heroicon-o-chevron-down class="w-4 h-4" />
                                </span>
                            </button>
                            <button type="button" x-cloak x-show="open[@js($section['id'])] && changedIn(@js($section['id'])) > 0"
                                wire:click="resetSection('{{ $section['id'] }}')"
                                wire:confirm="{{ __('Put this section back to its defaults?') }}"
                                title="{{ __('Reset to defaults') }}"
                                class="me-1 shrink-0 rounded p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-gray-700 dark:hover:text-gray-200">
                                <x-heroicon-o-arrow-uturn-left class="w-3.5 h-3.5" />
                            </button>
                        </div>

                        <div x-cloak x-show="open[@js($section['id'])]" class="px-3 pb-4 pt-1 {{ $section['layout'] }}">
                            @foreach ($section['properties'] as $property)
                                <div wire:key="property-{{ $property['fieldKey'] }}" class="group"
                                    @if (! empty($property['conditions'])) x-show="passes(@js($property['conditions']))" @endif>
                                    @include('page-builder::livewire.builder.partials.property-field', [
                                        'property' => $property,
                                        'properties' => $properties,
                                        'rowId' => $rowId,
                                        'blockId' => $blockId,
                                        'key' => $property['fieldKey'],
                                        'updateTarget' => null,
                                        'previewThemeAttributes' => $previewThemeAttributes,
                                        'lazyWidgets' => true,
                                    ])
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach
                </div>
            @endforeach

            <x-page-builder::color-popover :theme-attributes="$previewThemeAttributes" />
        </div>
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
