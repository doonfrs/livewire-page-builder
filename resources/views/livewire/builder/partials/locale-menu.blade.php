{{--
    The field's language, as a small menu among the field's own buttons: tabs above the
    label took a whole line and looked like they belonged to something else.
    Needs the field component's $contentLocales, $currentLocale and switchLocale().
--}}
<div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.stop="open = false">
    <button
        type="button"
        @click="open = ! open"
        title="{{ __('Language') }}: {{ $contentLocales[$currentLocale] ?? $currentLocale }}"
        class="inline-flex items-center gap-1 text-xs px-2 py-1 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-600 dark:text-gray-300 rounded-md transition-colors duration-200">
        <x-heroicon-o-language class="w-4 h-4" />
        <span class="uppercase">{{ $currentLocale }}</span>
        <x-heroicon-m-chevron-down class="w-3 h-3" />
    </button>
    <ul
        x-show="open"
        x-transition.origin.top
        style="display: none;"
        class="absolute end-0 z-30 mt-1 min-w-32 py-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-md shadow-lg text-sm">
        @foreach ($contentLocales as $code => $name)
            <li wire:key="locale-option-{{ $code }}">
                <button
                    type="button"
                    wire:click="switchLocale('{{ $code }}')"
                    @click="open = false"
                    class="flex w-full items-center justify-between gap-3 px-3 py-1.5 text-start hover:bg-gray-100 dark:hover:bg-gray-700 {{ $currentLocale === $code ? 'font-medium text-blue-600 dark:text-blue-400' : 'text-gray-700 dark:text-gray-200' }}">
                    {{ $name }}
                    @if ($currentLocale === $code)
                        <x-heroicon-m-check class="w-4 h-4" />
                    @endif
                </button>
            </li>
        @endforeach
    </ul>
</div>
