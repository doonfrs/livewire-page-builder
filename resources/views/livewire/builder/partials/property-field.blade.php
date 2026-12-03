{{--
    One property field. Shared by the builder's property panel and the live edit sheet,
    so the two can never drift apart.

    Expects:
      $property     - the BlockProperty::toArray() schema for this field
      $properties   - current values, keyed by property name
      $rowId        - selected row id, or null
      $blockId      - selected block id, or null
      $key          - unique suffix for wire:key / component keys
      $previewThemeAttributes - optional; the host's PageBuilderUIService::getPreviewThemeAttributes(),
                      worked out once per render rather than once per colour field
      $updateTarget - optional Livewire component name to address property updates to.
                      Null (the builder) leaves the dispatch global, which is what the
                      row/block components in the canvas listen for. Set by the live edit
                      sheet so on-page rows are not dragged into every keystroke.
      $lazyWidgets  - optional; true in the builder's panel. Every field there is drawn with
                      the selection, so the ones that need a Livewire component of their own
                      wait: rich text, images, videos and icons show their value and mount
                      their editor when clicked, sizes and spacing when their section opens.
--}}
@php
    $lazyWidgets = $lazyWidgets ?? false;
    $clickToEdit = $lazyWidgets && in_array($property['type'], \Trinavo\LivewirePageBuilder\Support\PropertySummary::CLICK_TO_EDIT, true);
    $summary = $clickToEdit ? \Trinavo\LivewirePageBuilder\Support\PropertySummary::for($property, $properties[$property['name']] ?? '') : null;
@endphp
@if ($clickToEdit)
    <div x-data="{ editing: false }" data-pb-lazy-field="{{ $property['name'] }}">
        <div x-show="!editing">
            <label class="block text-sm font-medium text-gray-700 mb-1 dark:text-gray-300">{{ $property['label'] }}</label>
            <button type="button" x-on:click="editing = true" data-pb-open-editor
                class="flex w-full items-center gap-2 rounded border border-gray-300 bg-white p-2 text-start text-xs text-gray-600 hover:border-blue-400 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                @if ($summary['image'])
                    <img src="{{ $summary['image'] }}" alt="" loading="lazy" class="size-6 shrink-0 rounded object-cover">
                @endif
                <span class="min-w-0 flex-1 truncate">{{ $summary['text'] !== '' ? $summary['text'] : __('None') }}</span>
                <x-heroicon-o-pencil-square class="size-4 shrink-0 text-gray-400" />
            </button>
        </div>
        {{-- The editor is lazy: it is fetched when this becomes visible, on the click. --}}
        <div x-cloak x-show="editing">
@endif
@if ($property['type'] === 'checkbox')
    <div>
        <label for="property-{{ $property['name'] }}"
            class="block text-sm font-medium text-gray-700 mb-1 dark:text-gray-300">
            {{ $property['label'] }}
        </label>
        <input type="checkbox" id="property-{{ $property['name'] }}"
            class="form-checkbox h-5 w-5 mt-1.5 text-blue-600 rounded transition duration-150 ease-in-out border-gray-300 focus:ring-2 focus:ring-blue-200 dark:border-gray-600 dark:bg-gray-800 dark:ring-offset-gray-800"
            @if ($properties[$property['name']] ?? $property['defaultValue'] ?? false) checked @endif
            x-on:change="$dispatch('pb-value', { name: @js($property['name']), value: $event.target.checked })"
            wire:change.debounce.500ms="updateBlockProperty('{{ $rowId }}', '{{ $blockId }}', '{{ $property['name'] }}', $event.target.checked)">
    </div>
@elseif($property['type'] === 'image')
    <livewire:block-properties.image-property :lazy="$lazyWidgets" :property-name="$property['name']" :property-label="$property['label']"
        :current-value="$properties[$property['name']] ?? ''" :row-id="$rowId" :block-id="$blockId" :update-target="$updateTarget ?? null"
        :key="'image-property-' . $key" />
@elseif($property['type'] === 'video')
    <livewire:block-properties.video-property :lazy="$lazyWidgets" :property-name="$property['name']" :property-label="$property['label']"
        :current-value="$properties[$property['name']] ?? ''" :row-id="$rowId" :block-id="$blockId" :update-target="$updateTarget ?? null"
        :key="'video-property-' . $key" />
@elseif($property['type'] === 'color')
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1 dark:text-gray-300">
            <span>{{ $property['label'] }}</span>
        </label>
        <x-page-builder::color-field :name="$property['name']" :value="$properties[$property['name']] ?? ''"
            :row-id="$rowId" :block-id="$blockId" :theme-attributes="$previewThemeAttributes ?? ''" />
    </div>
@elseif($property['type'] === 'select')
    {{-- Inline, like checkbox and text: a select needs no server round trip of its own, and
         as a Livewire component every one carried its whole option list in its snapshot. --}}
    <div>
        <label for="property-{{ $key }}" class="block text-sm font-medium text-gray-700 mb-1 dark:text-gray-300">
            <span>{{ $property['label'] }}</span>
        </label>
        <select id="property-{{ $key }}"
            class="w-full p-2 border border-gray-300 rounded focus:ring-2 focus:ring-blue-200 focus:border-blue-400 transition-all duration-200 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300"
            x-on:change="$dispatch('pb-value', { name: @js($property['name']), value: $event.target.value })"
            wire:change="updateBlockProperty('{{ $rowId }}', '{{ $blockId }}', '{{ $property['name'] }}', $event.target.value)">
            {{-- One line per option, on purpose: a section heading has over 5,000 of them,
                 and the indentation alone was most of its panel's weight. --}}
            @php $selectedValue = (string) ($properties[$property['name']] ?? $property['defaultValue'] ?? ''); @endphp
            @foreach ($property['options'] as $optionValue => $optionLabel)<option value="{{ $optionValue }}" @selected($selectedValue === (string) $optionValue)>{{ $optionLabel }}</option>@endforeach
        </select>
    </div>
@elseif($property['type'] === 'icon')
    <livewire:block-properties.icon-property :lazy="$lazyWidgets" :property-name="$property['name']" :property-label="$property['label']"
        :property-styles="$property['styles']" :property-sets="$property['sets']" :default-value="$property['defaultValue']" :current-value="$properties[$property['name']] ?? ''" :row-id="$rowId"
        :block-id="$blockId" :update-target="$updateTarget ?? null" :key="'icon-property-' . $key" />
@elseif($property['type'] === 'richtext')
    <livewire:block-properties.richtext-property :lazy="$lazyWidgets" :property-name="$property['name']" :property-label="$property['label']"
        :words-only="$property['wordsOnly'] ?? false" :current-value="$properties[$property['name']] ?? ''" :row-id="$rowId" :block-id="$blockId" :update-target="$updateTarget ?? null"
        :key="'richtext-property-' . $key" />
@elseif($property['type'] === 'simpletext')
    <livewire:block-properties.simpletext-property :lazy="$lazyWidgets" :property-name="$property['name']" :property-label="$property['label']"
        :current-value="$properties[$property['name']] ?? ''" :row-id="$rowId" :block-id="$blockId" :update-target="$updateTarget ?? null"
        :key="'simpletext-property-' . $key" />
@elseif($property['type'] === 'flexible-size')
    <livewire:block-properties.flexible-size-property :lazy="$lazyWidgets" :property="$property" :value="$properties[$property['name']] ?? ''"
        :row-id="$rowId" :block-id="$blockId" :update-target="$updateTarget ?? null" :key="'flexible-size-property-' . $key" />
@elseif($property['type'] === 'responsive-spacing')
    @php
        $currentValues = [];
        foreach ($property['fields'] as $deviceKey => $directions) {
            foreach ($directions as $directionKey => $fieldName) {
                $currentValues[$deviceKey][$directionKey] =
                    $properties[$fieldName] ?? ($property['values'][$deviceKey][$directionKey] ?? null);
            }
        }
    @endphp
    <livewire:block-properties.responsive-spacing-property :lazy="$lazyWidgets" :property="$property" :values="$currentValues"
        :row-id="$rowId" :block-id="$blockId" :update-target="$updateTarget ?? null" :key="'responsive-spacing-property-' . $key" />
@elseif($property['type'] === 'custom')
    @php
        $componentName = $property['component'] ?? null;
    @endphp
    @if($componentName)
        {{-- Host-supplied widgets do not know about $updateTarget, so they keep dispatching
             globally; the live edit sheet listens for that too. --}}
        <livewire:is :component="$componentName"
            :property-name="$property['name']"
            :property-label="$property['label']"
            :property-config="$property['config'] ?? []"
            :current-value="$properties[$property['name']] ?? $property['defaultValue'] ?? null"
            :row-id="$rowId"
            :block-id="$blockId"
            :key="'custom-property-' . $key" />
    @endif
@else
    <div>
        <label class="flex justify-between text-sm font-medium text-gray-700 mb-1 dark:text-gray-300">
            <span>{{ $property['label'] }}</span>
        </label>
        <input type="{{ $property['numeric'] ?? false ? 'number' : 'text' }}"
            @if (isset($property['min'])) min="{{ $property['min'] }}" @endif
            @if (isset($property['max'])) max="{{ $property['max'] }}" @endif
            class="w-full p-2 border border-gray-300 rounded focus:ring-2 focus:ring-blue-200 focus:border-blue-400 transition-all duration-200 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300"
            value="{{ $properties[$property['name']] ?? ($property['defaultValue'] ?? '') }}"
            x-on:input.debounce.500ms="$dispatch('pb-value', { name: @js($property['name']), value: $event.target.value })"
            wire:input.debounce.500ms="updateBlockProperty('{{ $rowId }}', '{{ $blockId }}', '{{ $property['name'] }}', $event.target.value)">
    </div>
@endif
@if ($clickToEdit)
        </div>
    </div>
@endif
