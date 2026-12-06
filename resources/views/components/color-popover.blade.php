@props([
    // PageBuilderUIService::getPreviewThemeAttributes(), worked out once by the host.
    'themeAttributes' => '',
])
{{--
    The one palette behind every <x-page-builder::color-field> of a host. Put it inside the
    element that carries data-pb-palette (the property panel, the live edit sheet): it
    opens for any colour field in there, and a pick calls the host's own
    updateBlockProperty() with that field's row, block and name.

    Teleported to <body> and positioned against the viewport: both hosts clip an
    absolutely positioned popover (the builder sidebar is an overflow-hidden <aside>
    around an overflow-y-auto panel, the live edit sheet a height-capped scroll container).
--}}
<div x-data="{
    isOpen: false,
    {{-- Nothing inside the palette exists until it is first opened, see the x-if below. --}}
    rendered: false,
    field: null,
    palette: { theme: [], tailwind: [] },
    currentValue: '',
    customColor: '',
    opacity: 100,
    activeTab: 'theme',
    customColorDebounce: null,
    pos: { left: 0, width: 256, maxHeight: 400, top: null, bottom: 0 },
    host() {
        return this.$root.closest('[data-pb-palette]');
    },
    open(field) {
        if (!field || !this.host()?.contains(field)) return;
        if (this.isOpen && this.field === field) {
            this.close();
            return;
        }
        if (!this.rendered) {
            this.palette = JSON.parse(this.host().dataset.pbPalette);
        }
        this.field = field;
        this.readValue(Alpine.$data(field).value || '');
        this.positionPopover();
        this.rendered = true;
        this.isOpen = true;
    },
    readValue(value) {
        this.currentValue = value;
        this.customColor = '';
        this.opacity = 100;
        this.activeTab = 'theme';
        if (value.startsWith('#')) {
            this.activeTab = 'custom';
            this.customColor = value.slice(0, 7);
            // #RRGGBBAA carries its opacity in the last pair.
            if (value.length === 9) {
                this.opacity = Math.round(parseInt(value.slice(7, 9), 16) / 255 * 100);
            }
        } else if (value.startsWith('rgb')) {
            const m = value.match(/rgba?\((\d+),\s*(\d+),\s*(\d+)(?:,\s*([\d.]+))?\)/);
            if (m) {
                const hex = (n) => parseInt(n, 10).toString(16).padStart(2, '0');
                this.customColor = '#' + hex(m[1]) + hex(m[2]) + hex(m[3]);
                this.opacity = m[4] !== undefined ? Math.round(parseFloat(m[4]) * 100) : 100;
                this.activeTab = 'custom';
            }
        }
    },
    getColorName(color) {
        if (!color) return '';
        return color.includes('#') ? color : color.replace('-', ' ').replace(/^\w/, c => c.toUpperCase());
    },
    /*
     * Anchor the palette to the field, then keep it on screen: clamped on the horizontal
     * axis, flipped to whichever side has more room on the vertical one, and capped so a
     * short viewport scrolls the swatches instead of pushing them past an edge.
     */
    positionPopover() {
        if (!this.field || !this.field.isConnected) {
            this.close();
            return;
        }

        const rect = this.field.getBoundingClientRect();
        const margin = 8;
        const gap = 8;

        // Read the direction off the element, not document.dir: the dir attribute can
        // sit on any ancestor, and the storefront sheet is teleported out of the page.
        const rtl = getComputedStyle(this.field).direction === 'rtl';

        const width = Math.min(256, window.innerWidth - margin * 2);
        let left = rtl ? rect.right - width : rect.left;
        left = Math.max(margin, Math.min(left, window.innerWidth - width - margin));

        const spaceAbove = rect.top - gap - margin;
        const spaceBelow = window.innerHeight - rect.bottom - gap - margin;
        const above = spaceAbove >= 240 || spaceAbove >= spaceBelow;
        const space = Math.max(160, above ? spaceAbove : spaceBelow);

        this.pos = {
            left,
            width,
            maxHeight: Math.min(400, space),
            top: above ? null : rect.bottom + gap,
            bottom: above ? window.innerHeight - rect.top + gap : null,
        };
    },
    popoverStyle() {
        const edge = this.pos.top !== null ? `top: ${this.pos.top}px;` : `bottom: ${this.pos.bottom}px;`;
        return `left: ${this.pos.left}px; width: ${this.pos.width}px; max-height: ${this.pos.maxHeight}px; ${edge}`;
    },
    close() {
        this.isOpen = false;
    },
    {{-- A click anywhere but the palette or a colour field closes it; a field's own click
         opens (or toggles) it instead. --}}
    clickedAway(event) {
        if (this.isOpen && !event.target.closest('[data-pb-color-popover], [data-pb-color-field]')) {
            this.close();
        }
    },
    commit(value) {
        const field = this.field;
        if (!field) return;
        const data = Alpine.$data(field);
        this.currentValue = value;
        data.value = value;
        $wire.updateBlockProperty(data.rowId, data.blockId, data.name, value);
        field.dispatchEvent(new CustomEvent('pb-value', { bubbles: true, detail: { name: data.name, value } }));
    },
    pick(color) {
        this.close();
        this.customColor = '';
        this.commit(color);
    },
    clear() {
        this.customColor = '';
        this.opacity = 100;
        this.close();
        this.commit('');
    },
    applyCustomColorWithDebounce() {
        clearTimeout(this.customColorDebounce);
        this.customColorDebounce = setTimeout(() => {
            if (!this.customColor) return;
            const opacity = parseInt(this.opacity, 10);
            if (opacity < 100) {
                const hex = this.customColor.replace('#', '');
                const r = parseInt(hex.slice(0, 2), 16);
                const g = parseInt(hex.slice(2, 4), 16);
                const b = parseInt(hex.slice(4, 6), 16);
                this.commit(`rgba(${r}, ${g}, ${b}, ${opacity / 100})`);
            } else {
                this.commit(this.customColor);
            }
        }, 500);
    },
}" class="contents"
    @pb-color-open.window="open($event.detail.field)"
    @click.window="clickedAway($event)"
    @keydown.escape.window="close()"
    @resize.window="isOpen && positionPopover()"
    {{-- Capture phase on purpose: scroll does not bubble, so a plain .window listener
         would miss the properties panel scrolling under the open palette. --}}
    @scroll.window.capture="isOpen && positionPopover()">
    <template x-teleport="body">
        <div x-cloak x-show="isOpen" data-pb-color-popover
            x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100" x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
            :style="popoverStyle()"
            class="fixed z-[9999] flex flex-col rounded-lg shadow-lg bg-white dark:bg-gray-800 ring-1 ring-black/5">

            {{-- Built on first open and kept after, so closing still plays its transition.
                 `contents` keeps the children in this flex column. --}}
            <template x-if="rendered">
            <div class="contents">

            <div class="flex shrink-0 items-center justify-between p-2 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-xs font-medium text-gray-900 dark:text-gray-100">{{ __('Select Color') }}</h3>
                <button @click="close()" type="button"
                    class="text-gray-400 hover:text-gray-500 dark:hover:text-gray-300">
                    <span class="sr-only">{{ __('Close') }}</span>
                    <x-heroicon-o-x-mark class="h-4 w-4" />
                </button>
            </div>

            <div class="flex shrink-0 border-b border-gray-200 dark:border-gray-700">
                <button type="button" @click="activeTab = 'theme'"
                    :class="{ 'bg-gray-100 dark:bg-gray-700 border-b-2 border-blue-500': activeTab === 'theme' }"
                    class="flex-1 py-2 text-xs font-medium text-center">
                    {{ __('Theme Colors') }}
                </button>
                <button type="button" @click="activeTab = 'tailwind'"
                    :class="{ 'bg-gray-100 dark:bg-gray-700 border-b-2 border-blue-500': activeTab === 'tailwind' }"
                    class="flex-1 py-2 text-xs font-medium text-center">
                    {{ __('Tailwind') }}
                </button>
                <button type="button" @click="activeTab = 'custom'"
                    :class="{ 'bg-gray-100 dark:bg-gray-700 border-b-2 border-blue-500': activeTab === 'custom' }"
                    class="flex-1 py-2 text-xs font-medium text-center">
                    {{ __('Custom') }}
                </button>
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto p-2">
                <div x-show="activeTab === 'theme'">
                    {{-- Keyed by position: labels are translated, and Arabic gives Base and
                         Primary the same word, so a label key made Alpine drop the Base group. --}}
                    <template x-for="(group, i) in palette.theme" :key="i">
                        <div class="mb-2">
                            <h4 class="text-xs font-medium text-gray-600 dark:text-gray-400 mb-1" x-text="group.label"></h4>
                            {{-- Themed per grid, not per tab: the swatches and their labels become a
                                 strip of the host's site, while the group headings stay part of the
                                 editor's own panel. --}}
                            <div {!! $themeAttributes !!} class="grid grid-cols-4 gap-1 rounded-sm">
                                <template x-for="color in group.colors" :key="color">
                                    {{-- min-w-0: a grid item is otherwise as wide as its longest word, and
                                         "secondary-content" ran over the next swatch. The name wraps at its
                                         hyphen instead, inside its own swatch. --}}
                                    <button type="button" @click="pick(color)" :title="color"
                                        class="flex min-w-0 flex-col items-center p-1 rounded border border-gray-200 dark:border-gray-700 transition-all hover:bg-gray-50 dark:hover:bg-gray-700"
                                        :class="{ 'ring-2 ring-blue-500': color === currentValue }">
                                        <div class="w-full h-5 rounded-sm border border-gray-300 dark:border-gray-600"
                                            :class="'bg-' + color"></div>
                                        <span dir="ltr" class="mt-1 w-full text-center text-[10px] leading-tight wrap-anywhere" x-text="color"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                <div x-show="activeTab === 'tailwind'">
                    <template x-for="(group, i) in palette.tailwind" :key="i">
                        <div class="mb-2">
                            <h4 class="text-xs font-medium text-gray-600 dark:text-gray-400 mb-1" x-text="group.label"></h4>
                            <div class="grid grid-cols-5 gap-1">
                                <template x-for="color in group.colors" :key="color">
                                    <button type="button" @click="pick(color)"
                                        class="w-full h-10 rounded-sm border border-gray-300 dark:border-gray-600 transition-all hover:scale-105 hover:shadow flex items-end justify-center pb-1"
                                        :class="['bg-' + color, color === currentValue ? 'ring-2 ring-blue-500' : '']" :title="getColorName(color)">
                                        <span class="text-[9px] text-white text-shadow" x-text="color.split('-')[1]"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                <div x-show="activeTab === 'custom'">
                    <div class="flex gap-1 items-center mb-3">
                        <input type="color" x-model="customColor" @input="applyCustomColorWithDebounce()"
                            class="cursor-pointer h-10 w-10 border-0 p-0" />
                        <input type="text" x-model="customColor" @input="applyCustomColorWithDebounce()"
                            placeholder="{{ __('Hex color') }}"
                            class="flex-1 p-2 text-sm border border-gray-300 rounded dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" />
                    </div>

                    <div class="mb-3">
                        <label class="flex items-center justify-between text-xs text-gray-600 dark:text-gray-400 mb-1">
                            <span>{{ __('Opacity') }}</span>
                            <span class="font-medium" x-text="`${opacity}%`"></span>
                        </label>
                        <input type="range" x-model="opacity" @input="applyCustomColorWithDebounce()"
                            min="0" max="100" step="1"
                            class="w-full h-2 bg-gray-200 rounded-lg appearance-none cursor-pointer dark:bg-gray-700" />
                    </div>

                    {{-- Checkerboard behind the colour, so its transparency shows. --}}
                    <div class="relative h-10 w-full rounded border border-gray-300 dark:border-gray-600 mb-2 overflow-hidden">
                        <div class="absolute inset-0 bg-[linear-gradient(45deg,#ccc_25%,transparent_25%),linear-gradient(-45deg,#ccc_25%,transparent_25%),linear-gradient(45deg,transparent_75%,#ccc_75%),linear-gradient(-45deg,transparent_75%,#ccc_75%)] bg-[length:20px_20px] bg-[position:0_0,0_10px,10px_-10px,-10px_0px]"></div>
                        <div class="absolute inset-0"
                            :style="`background-color: ${customColor}; opacity: ${opacity / 100};`"></div>
                    </div>
                </div>
            </div>

            {{-- Outside the scroll area so they stay reachable. --}}
            <div class="flex shrink-0 justify-between border-t border-gray-200 p-2 dark:border-gray-700">
                <button type="button" @click="clear()"
                    class="rounded bg-white dark:bg-gray-700 px-2 py-1 text-xs font-medium text-gray-900 dark:text-gray-200 shadow-sm ring-1 ring-inset ring-gray-300 dark:ring-gray-600 hover:bg-gray-50 dark:hover:bg-gray-600">
                    {{ __('Clear') }}
                </button>
                <button type="button" @click="close()"
                    class="rounded bg-gray-200 dark:bg-gray-600 px-2 py-1 text-xs font-medium text-gray-900 dark:text-gray-200 shadow-sm hover:bg-gray-300 dark:hover:bg-gray-500">
                    {{ __('Close') }}
                </button>
            </div>
            </div>
            </template>
        </div>
    </template>
</div>
