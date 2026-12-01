<div>
    {{--
        Quill travels with this widget rather than with the builder layout, so the editor
        also works on the public page (live edit), where the host's own layout is in charge.
        Livewire's @assets injects each block once per page and waits for it to load before
        morphing, so the Alpine init below can rely on window.Quill being present.
    --}}
    @assets
        <script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/quill-resize-module@2.0.3/dist/resize.js"></script>
        <link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/quill-resize-module@2.0.3/dist/resize.css" rel="stylesheet" />
    @endassets

    <!-- Language Tabs (if multilingual is enabled) -->
    @if ($multilingual && count($contentLocales) > 1)
        <div class="mb-2 border-b border-gray-200 dark:border-gray-700">
            <ul class="flex flex-wrap -mb-px text-sm font-medium">
                @foreach ($contentLocales as $code => $name)
                    <li wire:key="locale-tab-{{ $code }}">
                        <button type="button"
                            class="inline-block p-2 {{ $currentLocale === $code ? 'border-b-2 border-blue-500 text-blue-600 dark:text-blue-400 dark:border-blue-400' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300' }}"
                            wire:click="switchLocale('{{ $code }}')">
                            {{ $name }}
                        </button>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="flex justify-between items-center mb-1">
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">
            @if (isset($propertyLabel))
                <x-heroicon-o-document-text class="inline w-4 h-4 mr-1 align-text-bottom text-gray-400 dark:text-gray-500" />
                {{ $propertyLabel }}
                @if ($multilingual && count($contentLocales) > 1)
                    <span
                        class="ml-1 text-xs text-gray-500 dark:text-gray-400">({{ $contentLocales[$currentLocale] ?? $currentLocale }})</span>
                @endif
            @endif
        </label>

        <div class="flex items-center gap-1">
            <!-- HTML Toggle Button -->
            <button
                type="button"
                x-data="{}"
                @click="$dispatch('toggle-html-mode', @js($propertyName))"
                class="inline-flex items-center text-xs px-2 py-1 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-600 dark:text-gray-300 rounded-md transition-colors duration-200">
                <x-heroicon-o-code-bracket class="w-4 h-4" />
            </button>

            <!-- Variables Button -->
            <button
                type="button"
                x-data="{}"
                @click="$dispatch('open-variables-modal')"
                class="inline-flex items-center text-xs px-2 py-1 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-600 dark:text-gray-300 rounded-md transition-colors duration-200">
                <x-heroicon-o-variable class="w-4 h-4 mr-1" />
                {{ __('Variables') }}
            </button>
        </div>
    </div>

    <!-- Variables Modal -->
    <div
        x-data="{ 
            open: false,
            variables: @js($variables),
            searchTerm: '',
            filteredVariables() {
                if (!this.searchTerm.trim()) {
                    return this.variables;
                }
                const term = this.searchTerm.toLowerCase();
                return this.variables.filter(v => 
                    v.name.toLowerCase().includes(term) || 
                    v.value.toString().toLowerCase().includes(term)
                );
            },
            insertVariable(variable) {
                const variableTag = '{' + variable.name + '}';
                
                if (window.quillInstance) {
                    const quill = window.quillInstance;

                    // Use the caret captured while editing (selection-change handler).
                    // The open modal owns the DOM selection, so quill.getSelection()
                    // can't be trusted here.
                    const saved = window.quillSavedRange;
                    const length = quill.getLength();
                    const index = saved ? Math.min(saved.index, length - 1) : length - 1;

                    // Clear the modal's DOM selection before mutating. Quill's editor
                    // and toolbar read window.getSelection() synchronously on every
                    // change; a selection outside the editor makes them throw. With it
                    // cleared, those reads return null safely.
                    window.getSelection()?.removeAllRanges();

                    quill.insertText(index, variableTag, 'user');
                    window.quillSavedRange = { index: index + variableTag.length, length: 0 };

                    console.log('[page-builder] inserted variable', variableTag, 'at index', index);
                }
                
                this.open = false;
            }
        }"
        @open-variables-modal.window="open = true"
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 transform scale-95"
        x-transition:enter-end="opacity-100 transform scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 transform scale-100"
        x-transition:leave-end="opacity-0 transform scale-95"
        @keydown.escape.window="open = false"
        class="fixed inset-0 z-50 flex items-center justify-center"
        style="display: none;">
        
        <!-- Backdrop -->
        <div class="absolute inset-0 bg-black/50" @click="open = false"></div>
        
        <!-- Modal Content -->
        <div class="relative bg-white dark:bg-gray-800 rounded-lg shadow-xl max-w-lg w-full mx-4 max-h-[80vh] flex flex-col">
            <div class="flex justify-between items-center p-4 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                    {{ __('Available Variables') }}
                </h3>
                <button @click="open = false" class="text-gray-400 hover:text-gray-500 dark:hover:text-gray-300">
                    <x-heroicon-o-x-mark class="w-5 h-5" />
                </button>
            </div>
            
            <!-- Search -->
            <div class="p-4 border-b border-gray-200 dark:border-gray-700">
                <div class="relative">
                    <input
                        x-model="searchTerm"
                        type="text"
                        class="block w-full ps-10 p-2.5 bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-pink-500 focus:border-pink-500 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white"
                        placeholder="{{ __('Search variables...') }}"
                    >
                    <div class="absolute inset-y-0 start-0 flex items-center ps-3 pointer-events-none">
                        <x-heroicon-o-magnifying-glass class="w-4 h-4 text-gray-500 dark:text-gray-400" />
                    </div>
                </div>
            </div>
            
            <!-- Variables List -->
            <div class="p-4 overflow-y-auto flex-grow">
                <template x-if="filteredVariables().length === 0">
                    <div class="text-center py-4 text-gray-500 dark:text-gray-400">
                        {{ __('No variables found') }}
                    </div>
                </template>
                
                <ul class="space-y-2">
                    <template x-for="variable in filteredVariables()" :key="variable.name">
                        <li>
                            <button
                                @click="insertVariable(variable)"
                                class="w-full text-left p-3 bg-gray-50 dark:bg-gray-700 hover:bg-pink-50 dark:hover:bg-pink-900/20 rounded-lg border border-gray-200 dark:border-gray-600 hover:border-pink-200 dark:hover:border-pink-800 transition-colors">
                                <div class="font-medium text-gray-900 dark:text-white" x-text="variable.name"></div>
                                <div class="text-sm text-gray-500 dark:text-gray-400">
                                    <span class="font-mono bg-gray-100 dark:bg-gray-800 px-1 py-0.5 rounded" x-text="'{' + variable.name + '}'"></span>
                                    <span class="mx-1">→</span>
                                    <span x-text="variable.value"></span>
                                </div>
                            </button>
                        </li>
                    </template>
                </ul>
            </div>
            
            <div class="p-4 border-t border-gray-200 dark:border-gray-700">
                <div class="text-sm text-gray-500 dark:text-gray-400">
                    {{ __('Click on a variable to insert it at the cursor position in your content.') }}
                </div>
            </div>
        </div>
    </div>

    <div wire:ignore x-data="{
        quill: null,
        debounceTimer: null,
        currentLocale: @js($currentLocale),
        content: @js($currentValue),
        contentCache: {},
        isLocaleChanging: false,
        htmlMode: false,
        htmlContent: '',
        layoutMode: false,
        quillSafeRules: @js(\Trinavo\LivewirePageBuilder\Support\QuillSafeHtml::rules()),
        rtlLocales: ['ar', 'he', 'fa', 'ur'],

        {{--
            Quill rebuilds whatever it is given into its own document model, which only knows
            paragraphs, headings, lists, links and pictures with a colour or an alignment. HTML
            outside that set (a flex layout, an inline SVG, a styled h2) comes out stripped or
            empty, and the stripped copy would be saved over the original. Such content opens
            in the code view instead, untouched.
        --}}
        isQuillSafe(html) {
            {{-- The same rules as QuillSafeHtml::check(), which guards the shipped themes. --}}
            if (!html || !String(html).trim()) return true;
            const rules = this.quillSafeRules;
            const doc = new DOMParser().parseFromString('<body>' + html + '</body>', 'text/html');
            const styleIsSafe = (style) => style.split(';').every((declaration) => {
                const [property, ...rest] = declaration.split(':');
                const name = (property || '').trim().toLowerCase();
                return (name === '' && rest.join(':').trim() === '') || rules.styles.includes(name);
            });
            const classIsSafe = (classes, tag) => classes.split(/\s+/).filter(Boolean).every((c) =>
                (tag === 'span' && c === 'ql-ui') || rules.classPrefixes.some((prefix) => c.startsWith(prefix)));

            return [...doc.body.querySelectorAll('*')].every((el) => {
                const tag = el.localName.toLowerCase();
                const attributes = [...el.attributes].map((a) => [a.name.toLowerCase(), a.value]);
                if (tag === 'img') {
                    return rules.imageAttributes !== null && attributes.every(([name]) => rules.imageAttributes.includes(name));
                }
                if (!rules.tags.includes(tag)) return false;
                return attributes.every(([name, value]) => {
                    if (name === 'style') return styleIsSafe(value);
                    if (name === 'class') return classIsSafe(value, tag);
                    return (rules.tagAttributes[tag] || []).includes(name);
                });
            });
        },

        loadContent(html) {
            this.layoutMode = !this.isQuillSafe(html);
            if (this.layoutMode) {
                this.htmlMode = true;
                this.htmlContent = html;
                return;
            }
            if (this.htmlMode) {
                this.htmlContent = html;
            }
            {{-- Quill reports its own rebuild of the loaded HTML as an edit; keep it from being saved. --}}
            this.isLocaleChanging = true;
            this.quill.root.innerHTML = html;
            setTimeout(() => { this.isLocaleChanging = false; }, 100);
        },

        isRtl() {
            return this.rtlLocales.includes(this.currentLocale);
        },

        applyDirection() {
            const dir = this.isRtl() ? 'rtl' : 'ltr';
            this.quill.root.setAttribute('dir', dir);
            this.quill.root.style.direction = dir;
            this.quill.root.style.textAlign = dir === 'rtl' ? 'right' : 'left';
        },

        toggleHtmlMode() {
            {{-- Leaving the code view would hand the layout to Quill, which strips it. --}}
            if (this.layoutMode) return;
            this.htmlMode = !this.htmlMode;
            if (this.htmlMode) {
                this.htmlContent = this.quill.root.innerHTML;
            } else {
                this.isLocaleChanging = true;
                this.quill.clipboard.dangerouslyPasteHTML(this.htmlContent);
                this.contentCache[this.currentLocale] = this.quill.root.innerHTML;
                this.$nextTick(() => {
                    this.isLocaleChanging = false;
                    this.updateLivewireProperty();
                });
            }
        },

        updateHtmlContent(value) {
            this.htmlContent = value;
            clearTimeout(this.debounceTimer);
            this.debounceTimer = setTimeout(() => {
                this.contentCache[this.currentLocale] = this.htmlContent;
                this.$wire.set('currentValue', this.htmlContent);
            }, 500);
        },

        initEditor() {
            // Initialize Quill with appropriate modules
            // No Blade conditional in here: Livewire marks it with an HTML comment opener,
            // which in a script comments out the rest of its line and breaks the whole
            // editor. Branch in JS instead.
            // Words only: anything outside these formats is dropped as the editor loads or pastes.
            const wordsOnly = @js((bool) $wordsOnly);
            this.quill = new Quill('#rich-text-editor-{{ $propertyName }}', wordsOnly ? {
                theme: 'snow',
                formats: ['bold', 'italic', 'underline', 'strike', 'color', 'link'],
                modules: {
                    toolbar: [
                        ['bold', 'italic', 'underline', 'strike'],
                        [{ 'color': [] }],
                        ['link'],
                        ['clean']
                    ]
                }
            } : {
                theme: 'snow',
                modules: {
                    resize: {
                        tools: [
                            'left',
                            'center',
                            'right',
                            'full',
                            'edit',
                            {
                                text: 'Alt',
                                verify(activeEle) {
                                    return activeEle && activeEle.tagName === 'IMG';
                                },
                                handler(evt, button, activeEle) {
                                    let alt = activeEle.alt || '';
                                    alt = window.prompt('Alt for image', alt);
                                    if (alt == null) return;
                                    activeEle.setAttribute('alt', alt);
    
                                    this.updateLivewireProperty();
                                },
                            },
                        ],
                    },
                    toolbar: [
                        [{ 'header': [1, 2, 3, 4, 5, 6, false] }],
                        ['bold', 'italic', 'underline', 'strike'],
                        [{ 'color': [] }, { 'background': [] }],
                        [{ 'align': [] }],
                        ['link', 'image'],
                        ['clean']
                    ]
                }
            });
    
            // Make quill instance globally available for the variables modal
            window.quillInstance = this.quill;
    
            // Set initial content
            this.loadContent(this.content);
            this.applyDirection();

            // Store initial content in cache
            this.contentCache[this.currentLocale] = this.content;
    
            // Set up the text change event with debouncing
            this.quill.on('text-change', () => {
                // Skip updates during locale change
                if (this.isLocaleChanging) return;
    
                clearTimeout(this.debounceTimer);
                this.debounceTimer = setTimeout(() => {
                    // Cache the current content
                    this.contentCache[this.currentLocale] = this.quill.root.innerHTML;
                    this.updateLivewireProperty();
                }, 500); // 500ms debounce
            });
    
            // Remember the active editor and caret position whenever the selection
            // changes. The variables modal is a separate Alpine component, and
            // opening it (or clicking a variable) blurs the editor - so we can't
            // rely on quill.getSelection() being valid at insert time.
            this.quill.on('selection-change', (range) => {
                if (range) {
                    window.quillInstance = this.quill;
                    window.quillSavedRange = range;
                }
            });

            // Listen for locale change events from Livewire
            this.$wire.$on('localeChanged', (newLocale) => {
                console.log('Locale changed event received:', newLocale);
                this.handleLocaleChange(newLocale);
            });
        },
    
        updateLivewireProperty() {
            // Skip updates during locale change to prevent overwriting
            if (this.isLocaleChanging) return;
    
            console.log('Updating Livewire property for locale:', this.currentLocale);
            // Update the Livewire property with the current content
            this.$wire.set('currentValue', this.quill.root.innerHTML);
        },
    
        handleLocaleChange(newLocale) {
            if (newLocale === this.currentLocale) return;
    
            console.log('Handling locale change from', this.currentLocale, 'to', newLocale);
    
            // Set flag to prevent text-change events during locale switch
            this.isLocaleChanging = true;
    
            // Cache current content before switching
            this.contentCache[this.currentLocale] = this.quill.root.innerHTML;
    
            // Switch locale
            this.currentLocale = newLocale;
    
            // Fetch new content from Livewire
            this.$nextTick(() => {
                this.$wire.refreshContent().then(newContent => {
                    console.log('Received content for locale:', newLocale, newContent);
    
                    // Store in cache and update editor
                    this.contentCache[newLocale] = newContent;
    
                    // Update the editor content
                    if (this.quill) {
                        const wasLayout = this.layoutMode;
                        this.loadContent(newContent);
                        {{-- A layout in the previous language forced the code view; a plain text here returns to the editor. --}}
                        if (wasLayout && !this.layoutMode) {
                            this.htmlMode = false;
                        }
                        this.applyDirection();
                    }
    
                    // Reset flag after content is updated
                    setTimeout(() => {
                        this.isLocaleChanging = false;
                        console.log('Locale change completed, editor unlocked');
                    }, 100);
                });
            });
        }
    }" x-init="initEditor()" @toggle-html-mode.window="if ($event.detail === @js($propertyName)) toggleHtmlMode()">
        <div x-show="!htmlMode" :dir="isRtl() ? 'rtl' : 'ltr'">
            <div id="rich-text-editor-{{ $propertyName }}" class="dark:bg-gray-800 dark:text-white"></div>
        </div>
        <div x-show="htmlMode" x-cloak>
            <p x-show="layoutMode" class="mb-2 text-xs text-amber-700 dark:text-amber-300">
                {{ __('This section has its own design, so it opens as code. Change only the words and links between the tags.') }}
            </p>
            <textarea
                x-model="htmlContent"
                @input="updateHtmlContent($event.target.value)"
                class="w-full min-h-[200px] p-3 font-mono text-sm bg-gray-50 dark:bg-gray-900 text-gray-800 dark:text-gray-200 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-blue-500 focus:border-blue-500"
                dir="ltr"
                spellcheck="false"
            ></textarea>
        </div>
    </div>
</div>
