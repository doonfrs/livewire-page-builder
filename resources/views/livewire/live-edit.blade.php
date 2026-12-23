<div>
    @teleport('body')
        {{--
            Teleported to <body> on purpose. Both public entry views wrap their content in
            an @container, and container-type: inline-size makes that element the containing
            block for position:fixed descendants - an inline sheet would anchor to the row
            instead of the viewport. Block transforms and filters would do the same.
            Structure is plain Tailwind so the sheet still works in hosts without daisyUI;
            daisyUI is used only for the button and input cosmetics.
        --}}
        <div x-data="{
                show: $wire.entangle('open'),
                /*
                 * Where the owner dragged the sheet, {x, y} in px from the top left, or null
                 * while it sits docked at the bottom. Phones always dock: a floating panel on
                 * a small screen covers more than it shows. Browser only, never a request.
                 */
                pos: null,
                drag: null,
                canFloat() { return window.matchMedia('(min-width: 640px)').matches; },
                floating() { return this.pos !== null && this.canFloat(); },
                /*
                 * An object, never a string: a string replaces the whole style attribute, and
                 * with it the display: none that keeps the closed sheet hidden, so the sheet
                 * appeared, empty, at the first window resize. Each side by its own name, not
                 * `inset`, so docking takes all four back off.
                 */
                floatStyle() {
                    return this.floating()
                        ? { left: this.pos.x + 'px', top: this.pos.y + 'px', right: 'auto', bottom: 'auto', margin: '0' }
                        : {};
                },
                initPosition() {
                    try { this.pos = JSON.parse(localStorage.getItem('pb-sheet-pos') || 'null'); } catch (e) { this.pos = null; }
                    /* Shown again, the sheet opens at the top of its fields, not where it was closed. */
                    this.$watch('show', (open) => open && this.$nextTick(() => {
                        this.clamp();
                        this.$refs.sheet.querySelector('[data-pb-scroll]')?.scrollTo(0, 0);
                    }));
                },
                startDrag(e) {
                    if (! this.canFloat() || e.button !== 0 || e.target.closest('button, a, input, select, textarea')) return;
                    const box = this.$refs.sheet.getBoundingClientRect();
                    this.drag = { dx: e.clientX - box.left, dy: e.clientY - box.top };
                    this.pos = { x: box.left, y: box.top };
                    e.currentTarget.setPointerCapture(e.pointerId);
                    e.preventDefault();
                },
                moveDrag(e) {
                    if (! this.drag) return;
                    this.pos = { x: e.clientX - this.drag.dx, y: e.clientY - this.drag.dy };
                    this.clamp();
                },
                endDrag() {
                    if (! this.drag) return;
                    this.drag = null;
                    this.remember();
                },
                {{-- Keeps the header on screen, so the sheet can always be dragged back. --}}
                clamp() {
                    if (! this.show || ! this.pos || ! this.$refs.sheet) return;
                    const box = this.$refs.sheet.getBoundingClientRect();
                    this.pos = {
                        x: Math.min(Math.max(0, this.pos.x), Math.max(0, window.innerWidth - box.width)),
                        y: Math.min(Math.max(0, this.pos.y), Math.max(0, window.innerHeight - 48)),
                    };
                },
                dock() { this.pos = null; this.drag = null; this.remember(); },
                remember() {
                    try { localStorage.setItem('pb-sheet-pos', JSON.stringify(this.pos)); } catch (e) {}
                },
                restoreScroll() {
                    const y = sessionStorage.getItem('pbLiveEditScroll');
                    if (y === null) return;
                    sessionStorage.removeItem('pbLiveEditScroll');
                    window.scrollTo(0, parseInt(y, 10) || 0);
                },
                /*
                 * Paint an edit straight onto the page.
                 *
                 * The block is its own Livewire component, so the sheet cannot reach it from
                 * PHP. The server sends the wrapper's id and the values to set; we find that
                 * component and set them on it, which re-renders that block and nothing else.
                 * Only the last set is `live`, so a change touching several properties costs
                 * one request rather than one per property.
                 */
                applyPreview(detail) {
                    const wrapper = document.getElementById(detail?.target);
                    if (! wrapper) return;

                    const el = wrapper.querySelector('[wire\\:id]');
                    if (! el) return;

                    const block = window.Livewire?.find(el.getAttribute('wire:id'));
                    if (! block) return;

                    const entries = Object.entries(detail.props ?? {});
                    entries.forEach(([name, value], i) => {
                        block.$set(name, value, i === entries.length - 1);
                    });
                },
            }"
            x-init="restoreScroll(); initPosition()"
            x-on:resize.window="clamp()"
            x-on:pb-live-preview.window="applyPreview($event.detail)"
            {{-- Escape is the keyboard spelling of Cancel, so it reverts the same way. --}}
            x-on:keydown.escape.window="if (show) $wire.close()"
            {{-- And so is the phone's back button, in a host that has the directive (docs/live-edit.md). --}}
            x-back-layer="{ open: show, close: () => $wire.close() }"
            {{-- Shipped once for the sheet's one colour palette (<x-page-builder::color-popover>). --}}
            data-pb-palette="{{ json_encode($palette) }}"
            style="font-size:initial">

            {{-- Backdrop dims the page but does not dismiss: edits are already live on the page
                 behind it, and losing them to a stray click would be expensive. Leaving is a
                 deliberate choice between Cancel and Save. --}}
            {{-- While the sheet floats the page is not dimmed: it was moved aside to watch the
                 block change. It still takes the clicks, for the same reason. --}}
            <div x-show="show" x-cloak class="fixed inset-0 z-[100] transition-colors" :class="floating() ? 'bg-transparent' : 'bg-black/40'"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"></div>

            {{-- Full width only while there is no room to spare: past 28rem the sheet is capped and
                 centred, so a handful of property fields never stretch across a desktop screen.

                 The height cap is short on purpose - the page being edited has to stay visible
                 behind the sheet. A field carrying its own editor cannot be used in that space and
                 says so through BlockProperty::needsRoom(), which opens the sheet tall instead;
                 75dvh rather than full height so a quarter of the page is still there to look at.
                 Both caps are written out as whole class names because the host's Tailwind scans
                 this file - a class assembled from pieces would silently not exist.

                 Its own text colour and colour scheme: the store's theme can be dark while the
                 sheet stays light (a daisyUI dark theme is not the `dark` class), and fields
                 that inherit would draw the theme's light text, and the browser's dark controls,
                 on a white sheet. --}}
            <div x-show="show" x-cloak x-ref="sheet" data-pb-sheet
                :style="floatStyle()"
                :class="floating() ? 'rounded-b-2xl' : ''"
                class="pb-live-compact fixed inset-x-0 bottom-0 z-[101] mx-auto flex {{ $needsRoom ? 'max-h-[75dvh]' : 'max-h-[40dvh]' }} w-full max-w-md flex-col rounded-t-2xl bg-white text-gray-900 shadow-2xl scheme-light dark:bg-gray-900 dark:text-gray-100 dark:scheme-dark"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="translate-y-0" x-transition:leave-end="translate-y-full">

                {{-- The header is the handle: drag it to move the sheet, double-click it to dock. --}}
                <div data-pb-sheet-handle
                    x-on:pointerdown="startDrag($event)" x-on:pointermove="moveDrag($event)"
                    x-on:pointerup="endDrag()" x-on:pointercancel="endDrag()" x-on:dblclick="dock()"
                    class="flex shrink-0 select-none items-center justify-between gap-2 border-b border-gray-200 px-3 py-2 sm:cursor-move dark:border-gray-700">
                    <div class="flex min-w-0 items-center gap-1.5">
                        <x-heroicon-o-adjustments-horizontal class="h-4 w-4 shrink-0 text-gray-500 dark:text-gray-400" />
                        <h2 class="shrink-0 text-sm font-medium text-gray-900 dark:text-gray-100">
                            {{ __('Properties') }}
                        </h2>
                        @if ($blockLabel)
                            <span class="min-w-0 truncate rounded bg-gray-100 px-1.5 py-0.5 text-[0.7rem] text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                {{ $blockLabel }}
                            </span>
                        @endif
                    </div>
                    <div class="flex shrink-0 items-center gap-1">
                    <x-page-builder::property-search class="text-gray-500 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-100" />
                    <button type="button" x-cloak x-show="floating()" x-on:click="dock()" data-pb-sheet-dock
                        class="btn btn-ghost btn-xs btn-circle text-gray-500 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-100"
                        title="{{ __('Dock to the bottom') }}">
                        <x-heroicon-o-arrow-down-on-square class="h-4 w-4" />
                    </button>
                    <button type="button"
                        class="btn btn-ghost btn-xs btn-circle text-gray-500 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-100"
                        wire:click="close"
                        title="{{ __('Close') }}">
                        <x-heroicon-o-x-mark class="h-4 w-4" />
                    </button>
                    </div>
                </div>

                @if ($error)
                    <div class="min-h-0 flex-1 overflow-y-auto">
                        <div class="flex flex-col items-center justify-center p-6 text-center text-amber-700 dark:text-amber-400">
                            <x-heroicon-o-exclamation-triangle class="mb-2 h-8 w-8 text-amber-400" />
                            <div class="text-xs">{{ $error }}</div>
                        </div>
                    </div>
                @elseif (! empty($tabs))
                    {{-- The panel's tabs and show-when; each tab's sections all open, no folding. --}}
                    @include('page-builder::livewire.builder.partials.property-sections', [
                        'storageKey' => 'pb-sheet-view',
                        'collapsible' => false,
                        'rowId' => null,
                        'blockId' => null,
                        'updateTarget' => \Trinavo\LivewirePageBuilder\Http\Livewire\LiveEdit::ALIAS,
                        'selection' => $this->fieldKey().'-'.$selection,
                    ])
                @endif

                {{-- Opposite ends, never adjacent: Cancel throws away work that is already visible
                     on the page, so it must not sit under a thumb aiming for Save. Cancel takes the
                     start edge and Save the end edge, which mirrors itself in RTL.
                     The sheet is painted in fixed grays, not the store's daisyUI theme, so its
                     neutral buttons pin their colors too: a ghost button takes the theme's
                     text color, which on a dark theme is near-white on this light footer. --}}
                <div class="flex shrink-0 items-center justify-between gap-2 border-t border-gray-200 bg-gray-100 px-3 py-2 dark:border-gray-700 dark:bg-gray-800">
                    <button type="button"
                        class="btn btn-xs border-gray-300 bg-white text-gray-700 shadow-none hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 dark:hover:bg-gray-600"
                        wire:click="close">{{ __('Cancel') }}</button>
                    <button type="button" class="btn btn-primary btn-xs" wire:click="save" wire:loading.attr="disabled"
                        @disabled($error)>
                        <span wire:loading.remove wire:target="save">{{ __('Save') }}</span>
                        <span wire:loading wire:target="save">{{ __('Saving...') }}</span>
                    </button>
                </div>
            </div>
        </div>
    @endteleport

    {{-- The property widgets are shared with the builder's panel, which sizes them for a
         desktop sidebar. On a sheet that sits over the page they need to be smaller. --}}
    <style>
        .pb-live-compact label,
        .pb-live-compact input,
        .pb-live-compact select,
        .pb-live-compact textarea,
        .pb-live-compact button {
            font-size: 0.75rem;
        }

        .pb-live-compact input,
        .pb-live-compact select,
        .pb-live-compact textarea {
            padding-top: 0.3rem;
            padding-bottom: 0.3rem;
        }

        /* Quill's container is content-height, so an empty editor would be one line tall
           and a poor target. The builder's sidebar has room to spare and is left alone. */
        .pb-live-compact .ql-editor {
            min-height: 9rem;
        }

        /* Quill writes `left` inline on its link tooltip, measured for a full-width sidebar.
           In a max-w-md sheet that puts half of the tooltip out of reach. */
        .pb-live-compact .ql-tooltip {
            left: 0 !important;
            max-width: 100%;
            white-space: normal;
        }
    </style>
</div>
