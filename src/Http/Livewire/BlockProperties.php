<?php

namespace Trinavo\LivewirePageBuilder\Http\Livewire;

use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;
use Trinavo\LivewirePageBuilder\Services\PageBuilderService;
use Trinavo\LivewirePageBuilder\Services\PageBuilderUIService;
use Trinavo\LivewirePageBuilder\Support\ColorPalette;
use Trinavo\LivewirePageBuilder\Support\Concerns\DrawsPropertySections;
use Trinavo\LivewirePageBuilder\Support\PropertySchemaCache;

/**
 * The builder's property panel: Content, Style and Advanced tabs of collapsible sections.
 *
 * Every tab and section of the selected block is drawn once, when it is selected.
 * Switching tabs, folding sections and showing or hiding fields by their conditions all
 * happen in the browser, so after the first paint a click costs no request. That is
 * affordable because the fields are plain markup: one shared colour palette per panel,
 * selects inline, and Livewire widgets only for the few fields that need a server.
 *
 * The schemas are not part of this component's state: they are read from
 * PropertySchemaCache by block class on each request.
 */
class BlockProperties extends Component
{
    use DrawsPropertySections;
    use WithFileUploads;

    public $rowId = null;

    public $blockId = null;

    /**
     * Current values of the selected row or block, kept in step with every change the
     * panel's fields (and any other editor) make.
     */
    public $properties = [];

    /**
     * Only ever set from the server; it decides which class is instantiated.
     */
    #[Locked]
    public $blockClass = null;

    public $blockLabel = null;

    public bool $componentMissing = false;

    public ?string $missingBlockAlias = null;

    /**
     * Bumped on every selection and section reset: the panel's body is keyed by it, so it
     * is drawn afresh (fields, widgets and the browser's state) rather than morphed.
     */
    public int $selection = 0;

    public function render()
    {
        $tabs = ($this->componentMissing || ! $this->blockClass) ? [] : $this->sectionTabs();

        return view('page-builder::livewire.builder.block-properties', [
            'tabs' => $tabs,
            'state' => $this->sectionState($tabs, (string) $this->blockClass),
            'previewThemeAttributes' => app(PageBuilderUIService::class)->getPreviewThemeAttributes(),
            'palette' => ColorPalette::palette(),
        ]);
    }

    /**
     * Called by the panel's own inline fields (checkbox, text, select, colour).
     *
     * The field already shows its new value and the browser has already re-checked which
     * fields it shows, so nothing is re-rendered. The global dispatch reaches the canvas.
     */
    public function updateBlockProperty($rowId, $blockId, $propertyName, $value)
    {
        $this->properties[$propertyName] = $value;
        $this->dispatch('updateBlockProperty', $rowId, $blockId, $propertyName, $value);
        $this->skipRender();
    }

    /**
     * Keep the values current whichever field changed them, Livewire widgets included, so
     * the next render (a section reset) starts from them.
     *
     * Joins the same request as the canvas components that listen for the event, so it
     * costs no extra round trip, and never re-renders.
     */
    #[On('updateBlockProperty')]
    public function propertyUpdated($rowId, $blockId, $propertyName, $value)
    {
        $this->skipRender();

        if ($this->isCurrentSelection($rowId, $blockId) && is_string($propertyName)) {
            $this->properties[$propertyName] = $value;
        }
    }

    #[On('row-selected')]
    public function rowSelected($rowId, $properties)
    {
        $this->componentMissing = false;
        $this->missingBlockAlias = null;
        $this->selection++;

        $this->rowId = $rowId;
        $this->blockId = null;
        $this->blockClass = RowBlock::class;
        $this->blockLabel = Str::headline(class_basename(RowBlock::class));
        $this->properties = $this->withDefaults(is_array($properties) ? $properties : []);
    }

    #[On('block-selected')]
    public function blockSelected($blockId, $properties, $blockClass, $blockAlias = null)
    {
        $this->componentMissing = false;
        $this->missingBlockAlias = null;
        $this->selection++;

        $this->blockId = $blockId;
        $this->rowId = null;
        $properties = is_array($properties) ? $properties : [];

        if (isset($properties['blockPageName'])) {
            $this->blockClass = BuilderPageBlock::class;
        } else {
            $this->blockClass = $this->resolveBlockClass($blockClass);
        }

        if (! $this->blockClass || ! class_exists($this->blockClass)) {
            $this->blockClass = null;
            $this->componentMissing = true;
            $this->missingBlockAlias = $blockAlias;
            $this->blockLabel = __('Missing block component');
            $this->properties = $properties;

            return;
        }

        $this->blockLabel = Str::headline(class_basename($this->blockClass));
        $this->properties = $this->withDefaults($properties);
    }

    public function resolveBlockClass($md5Class)
    {
        foreach (app(PageBuilderService::class)->getConfigBlocks() as $blockClass) {
            if (md5($blockClass) === $md5Class) {
                return $blockClass;
            }
        }

        return null;
    }

    /**
     * @return array{schemas: array, defaults: array, controllers: array<int, string>}|array{}
     */
    protected function schema(): array
    {
        if (! $this->blockClass || ! class_exists($this->blockClass)) {
            return [];
        }

        return app(PropertySchemaCache::class)->for($this->blockClass);
    }

    protected function withDefaults(array $properties): array
    {
        foreach ($this->schema()['defaults'] ?? [] as $key => $value) {
            if (! array_key_exists($key, $properties)) {
                $properties[$key] = $value;
            }
        }

        return $properties;
    }

    protected function isCurrentSelection($rowId, $blockId): bool
    {
        if ($this->blockId !== null && $this->blockId !== '') {
            return (string) $blockId === (string) $this->blockId;
        }

        return $this->rowId !== null && (string) $rowId === (string) $this->rowId && empty($blockId);
    }

    protected function sectionSchemas(): array
    {
        return $this->schema()['schemas'] ?? [];
    }

    protected function sectionValues(): array
    {
        return $this->properties;
    }

    protected function fieldKeyPrefix(): string
    {
        return ($this->rowId ?? '').'-'.($this->blockId ?? '').'-'.$this->selection;
    }
}
