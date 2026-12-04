{{--
    The tabs and sections of a property form, shared by the builder's panel
    (BlockProperties) and the storefront's live edit sheet (LiveEdit), both of which use
    Support\Concerns\DrawsPropertySections for $tabs and $state.

    Everything is drawn once per selection. Switching tabs, folding sections, searching,
    and showing or hiding fields by their conditions happen here in the browser, with no
    request; the open tab and sections are remembered per block type.

    Expects:
      $tabs, $state  - from sectionTabs() / sectionState()
      $selection     - changes on every selection: the body is keyed by it, so it is drawn
                       afresh rather than morphed out of the last block's
      $properties, $rowId, $blockId, $updateTarget, $previewThemeAttributes - for the fields
      $storageKey    - where the open tab and sections are remembered
      $scrollClass   - optional extra classes on the scroll area
      $collapsible   - false draws every section open under a plain heading (the sheet:
                       its tabs are the way in, and folding was one more thing to manage)
--}}
@php($collapsible = $collapsible ?? true)
{{-- A search box once there is something to look for: a products grid has 200 fields. --}}
@php($searchable = collect($tabs)->sum(fn ($tab) => collect($tab['sections'])->sum(fn ($section) => count($section['properties']))) > 8)
<div class="flex min-h-0 flex-1 flex-col"
    x-data="{
        storageKey: @js($storageKey),
        cls: null,
        tab: 'content',
        open: {},
        values: {},
        tabs: {},
        fields: {},
        memory: {},
        query: '',
        seed(state) {
            this.query = '';
            this.cls = state.cls;
            this.values = state.values;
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
            try { return JSON.parse(localStorage.getItem(this.storageKey) || '{}'); } catch (e) { return this.memory; }
        },
        remember() {
            const all = this.recall();
            all[this.cls] = { tab: this.tab, open: Object.keys(this.open).filter((id) => this.open[id]) };
            this.memory = all;
            try { localStorage.setItem(this.storageKey, JSON.stringify(all)); } catch (e) {}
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
        {{-- Every word typed must appear in the field's label, its part's or its section's. --}}
        terms() { return this.query.toLowerCase().split(/\s+/).filter((t) => t !== ''); },
        searching() { return this.query.trim() !== ''; },
        shown(id, i) {
            const f = (this.fields[id] || [])[i];
            return !!f && this.passes(f.c) && this.terms().every((t) => f.w.includes(t));
        },
        anyShown(id, indices) { return indices.some((i) => this.shown(id, i)); },
        visibleIn(id) { return (this.fields[id] || []).some((f, i) => this.shown(id, i)); },
        tabVisible(tab) { return (this.tabs[tab] || []).some((id) => this.visibleIn(id)); },
        found() { return Object.keys(this.tabs).some((tab) => this.tabVisible(tab)); },
    }"
    x-on:pb-value="set($event.detail.name, $event.detail.value)"
    {{-- Livewire widgets in the builder announce their changes to the whole page... --}}
    x-on:update-block-property.camel.window="received($event.detail)"
    {{-- ...and the live edit sheet echoes the ones addressed to it. --}}
    x-on:pb-sheet-value.window="set($event.detail.name, $event.detail.value)">
    @if ($searchable)
        <div class="shrink-0 border-b border-gray-200 bg-white px-3 py-2 dark:border-gray-700 dark:bg-gray-800">
            {{-- Plain Tailwind like the fields: the builder's own page loads no daisyUI. --}}
            <label class="flex w-full items-center gap-2 rounded border border-gray-300 px-2 focus-within:border-blue-400 focus-within:ring-2 focus-within:ring-blue-200 dark:border-gray-700 dark:bg-gray-800">
                <x-heroicon-o-magnifying-glass class="w-4 h-4 shrink-0 text-gray-400" />
                <input type="search" x-model="query" data-pb-search placeholder="{{ __('Search settings') }}"
                    x-on:keydown.escape.stop="query = ''" autocomplete="off"
                    class="min-w-0 grow border-0 bg-transparent py-1.5 text-xs focus:outline-none focus:ring-0 dark:text-gray-200" />
            </label>
        </div>
    @endif

    @if (count($tabs) > 1)
        <div wire:key="pb-tabs-{{ $selection }}" x-show="!searching()" class="shrink-0 flex border-b border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800" role="tablist">
            @foreach ($tabs as $tabKey => $tab)
                <button type="button" role="tab" data-pb-tab="{{ $tabKey }}"
                    x-show="tabVisible(@js($tabKey))" x-on:click="setTab(@js($tabKey))"
                    :aria-selected="tab === @js($tabKey) ? 'true' : 'false'"
                    :class="tab === @js($tabKey) ? 'border-blue-500 text-blue-600 dark:text-blue-400' : 'border-transparent text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-100'"
                    class="flex flex-1 items-center justify-center gap-1.5 border-b-2 px-2 py-2 text-xs font-medium transition-colors">
                    <x-dynamic-component :component="$tab['icon']" class="w-4 h-4 shrink-0" />
                    <span class="truncate">{{ $tab['label'] }}</span>
                </button>
            @endforeach
        </div>
    @endif

    <div class="min-h-0 flex-1 overflow-y-auto {{ $scrollClass ?? '' }}">
        <div wire:key="pb-body-{{ $selection }}">
            {{-- Seeds the script above; a new selection brings a new key, so this runs again. --}}
            <div hidden x-init="seed(@js($state))"></div>

            <div x-cloak x-show="searching() && !found()" data-pb-search-empty
                class="p-6 text-center text-xs text-gray-500 dark:text-gray-400">{{ __('No settings match your search') }}</div>

            @if ($collapsible && collect($tabs)->sum(fn ($tab) => count($tab['sections'])) > 2)
                <div x-show="!searching()" class="flex justify-end gap-3 px-3 pt-2 text-[0.7rem] text-gray-500 dark:text-gray-400">
                    <button type="button" x-on:click="expandAll()" data-pb-expand-all
                        class="hover:text-gray-800 dark:hover:text-gray-100">{{ __('Expand all') }}</button>
                    <button type="button" x-on:click="collapseAll()"
                        class="hover:text-gray-800 dark:hover:text-gray-100">{{ __('Collapse all') }}</button>
                </div>
            @endif

            @foreach ($tabs as $tabKey => $tab)
                {{-- A search looks through every tab at once. --}}
                <div x-cloak x-show="searching() || tab === @js($tabKey)" data-pb-tab-panel="{{ $tabKey }}">
                @foreach ($tab['sections'] as $section)
                    <section x-show="visibleIn(@js($section['id']))" class="border-b border-gray-100 dark:border-gray-700/60">
                        @if ($collapsible)
                            <button type="button" x-on:click="toggle(@js($section['id']))"
                                data-pb-section-toggle="{{ $section['id'] }}"
                                aria-expanded="{{ $section['open'] ? 'true' : 'false' }}"
                                :aria-expanded="open[@js($section['id'])] ? 'true' : 'false'"
                                class="flex w-full min-w-0 items-center gap-2 px-3 py-2.5 text-start text-xs font-semibold uppercase tracking-wider text-gray-600 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-700/40">
                                <x-dynamic-component :component="$section['icon']" class="w-4 h-4 shrink-0 text-gray-400" />
                                <span class="min-w-0 flex-1 truncate">{{ $section['label'] }}</span>
                                <span class="shrink-0 text-gray-400 transition-transform" :class="open[@js($section['id'])] ? 'rotate-180' : ''">
                                    <x-heroicon-o-chevron-down class="w-4 h-4" />
                                </span>
                            </button>
                        @else
                            {{-- A heading only: the tab is the way in. One section needs none,
                                 except in a search, which lists every tab's. --}}
                            {{-- A heading only: the tab is the way in, and one section needs none. --}}
                            <div data-pb-section-heading="{{ $section['id'] }}"
                                @if (count($tab['sections']) === 1) x-cloak x-show="searching()" @endif
                                class="flex items-center gap-2 px-3 pb-1 pt-3 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                <x-dynamic-component :component="$section['icon']" class="w-4 h-4 shrink-0 text-gray-400" />
                                <span class="min-w-0 flex-1 truncate">{{ $section['label'] }}</span>
                            </div>
                        @endif

                        <div @if ($collapsible) x-cloak x-show="searching() || open[@js($section['id'])]" @endif class="space-y-3 px-3 pb-4 pt-1">
                            @foreach ($section['parts'] as $part)
                                <div @if ($part['label']) x-show="anyShown(@js($section['id']), @js(array_column($part['properties'], 'index')))" @endif>
                                    @if ($part['label'])
                                        <div class="mb-1.5 text-[0.7rem] font-medium text-gray-500 dark:text-gray-400">{{ $part['label'] }}</div>
                                    @endif
                                    <div class="{{ $part['layout'] }}">
                                        @foreach ($part['properties'] as $property)
                                            <div wire:key="property-{{ $property['fieldKey'] }}" class="group"
                                                x-show="shown(@js($section['id']), {{ $property['index'] }})">
                                                @include('page-builder::livewire.builder.partials.property-field', [
                                                    'property' => $property,
                                                    'properties' => $properties,
                                                    'rowId' => $rowId,
                                                    'blockId' => $blockId,
                                                    'key' => $property['fieldKey'],
                                                    'updateTarget' => $updateTarget ?? null,
                                                    'previewThemeAttributes' => $previewThemeAttributes,
                                                    'lazyWidgets' => true,
                                                ])
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach
                </div>
            @endforeach

            <x-page-builder::color-popover :theme-attributes="$previewThemeAttributes" />
        </div>
    </div>
</div>
