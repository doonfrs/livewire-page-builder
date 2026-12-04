<?php

namespace Trinavo\LivewirePageBuilder\Http\Livewire;

use Illuminate\Support\Facades\Log;
use Livewire\Attributes\On;
use Trinavo\LivewirePageBuilder\Services\PageBuilderRender;
use Trinavo\LivewirePageBuilder\Services\PageBuilderService;
use Trinavo\LivewirePageBuilder\Support\Block;
use Trinavo\LivewirePageBuilder\Support\Properties\CheckboxProperty;
use Trinavo\LivewirePageBuilder\Support\Properties\SelectProperty;
use Trinavo\LivewirePageBuilder\Support\Properties\Tab;

class RowBlock extends Block
{
    public array $blocks = [];

    public ?string $rowId = null;

    public ?array $properties = null;

    public ?string $blockAlias = null;

    /** Column counts a grid row offers (the host's CSS build must hold grid-cols-N for each). */
    public const GRID_COLUMNS = [1, 2, 3, 4, 5, 6, 8];

    /**
     * Properties a nested row leaves to its wrapper when it asks to draw its box once. Its
     * corners stay, or its own background would show square corners in a rounded wrapper.
     */
    private const BOX_PROPERTY = '/^(?:(?:mobile|tablet|desktop)(?:Padding|Margin)|border(?!\w*Radius)|boxShadow)/';

    public $cssClasses;

    public $inlineStyles;

    public $flex = null;

    public $mobileWidth = 'w-full';

    public $tabletWidth = 'w-full';

    public $desktopWidth = 'w-full';

    public $selfCentered = true;

    public $contentWidthDesktop = 'w-full';

    public $contentWidthTablet = 'w-full';

    public $contentWidthMobile = 'w-full';

    public $mobileGap = null;

    public $tabletGap = null;

    public $desktopGap = null;

    /** Space between lines of a wrapping row, when it differs from the gap. Empty: the gap. */
    public $mobileRowGap = '';

    public $tabletRowGap = '';

    public $desktopRowGap = '';

    public $contentAlign = 'content-center';

    /** Columns when the row is a grid (`flex` = grid), per screen. */
    public $gridColumnsMobile = '2';

    public $gridColumnsTablet = '3';

    public $gridColumnsDesktop = '4';

    /**
     * A nested row only: fill the height of the cell it sits in (a cell its row stretches
     * beside a taller neighbour), so its blocks can line up within that height. Off, the
     * row is as tall as its blocks.
     */
    public $fillHeight = false;

    /** A row that scrolls sideways (Overflow X: auto) draws no scrollbar. */
    public $scrollbarHidden = false;

    public $isNested = false;

    /**
     * Rendered by a nested row's own view, which draws no wrapper around it: a row that
     * asks for it (`widthWhenNested` in its properties) then keeps its own width, as a
     * row inside a page row does through its wrapper. Others stay full width, as before.
     */
    public $unwrapped = false;

    /**
     * Editor only: this row sits in a nested row, and its wrapper draws its whole box (see
     * BuilderBlock::$inNestedRow), as the storefront draws it once.
     */
    public $boxOnWrapper = false;

    public function getPageBuilderCategory(): string
    {
        return __('Layout');
    }

    public function mount()
    {
        Log::debug('RowBlock::mount called', [
            'rowId' => $this->rowId,
            'hasProperties' => ! empty($this->properties),
            'propertiesCount' => $this->properties ? count($this->properties) : 0,
            'hasBlocks' => ! empty($this->blocks),
            'blocksCount' => count($this->blocks),
            'editMode' => $this->editMode ?? false,
            'timestamp' => now()->toISOString(),
        ]);

        // Ensure properties are properly initialized with saved values or defaults
        $defaultProperties = $this->getPropertyValues();

        Log::debug('RowBlock property initialization', [
            'rowId' => $this->rowId,
            'defaultPropertiesCount' => count($defaultProperties),
            'passedPropertiesCount' => $this->properties ? count($this->properties) : 0,
            'passedProperties' => $this->properties ? json_encode($this->properties, JSON_PRETTY_PRINT) : 'null',
        ]);

        // If properties were passed from parent (e.g., BuilderBlock), merge them with defaults
        if ($this->properties) {
            $beforeMerge = $this->properties;
            $this->properties = array_merge($defaultProperties, $this->properties);

            Log::debug('RowBlock properties merged', [
                'rowId' => $this->rowId,
                'beforeMerge' => json_encode($beforeMerge, JSON_PRETTY_PRINT),
                'afterMerge' => json_encode($this->properties, JSON_PRETTY_PRINT),
                'mergedPropertiesCount' => count($this->properties),
            ]);
        } else {
            $this->properties = $defaultProperties;

            Log::debug('RowBlock properties set to defaults', [
                'rowId' => $this->rowId,
                'defaultPropertiesCount' => count($this->properties),
            ]);
        }

        $this->blocks = $this->blocks ?? [];

        // Synchronize isNested between component property and properties array
        // IMPORTANT: Component property (passed via @livewire) takes precedence over database value
        // This allows BuilderBlock and row-view.blade.php to override isNested at render time
        if ($this->isNested) {
            // If isNested was explicitly passed as true, always use it
            $this->properties['isNested'] = true;
        } elseif (isset($this->properties['isNested']) && $this->properties['isNested']) {
            // If not passed but exists in properties and is true, sync it
            $this->isNested = true;
        }
        // Note: If isNested is false in both places, that's correct (top-level row)

        $this->cssClasses = $this->makeClasses();
        $this->inlineStyles = $this->makeInlineStyles();

        Log::debug('RowBlock::mount completed', [
            'rowId' => $this->rowId,
            'finalPropertiesCount' => count($this->properties),
            'finalBlocksCount' => count($this->blocks),
            'hasDesktopWidth' => isset($this->properties['desktopWidth']),
            'desktopWidth' => $this->properties['desktopWidth'] ?? 'not_set',
            'cssClasses' => $this->cssClasses,
        ]);
    }

    public function openBlockModal()
    {
        $this->dispatch('openBlockModal', $this->rowId);
    }

    public function addBlockToThisRow($blockAlias, $blockPageName = null, $beforeBlockId = null, $afterBlockId = null, $properties = null, $blocks = null)
    {
        $blockClass = app(PageBuilderService::class)->getClassNameFromAlias($blockAlias);
        if (! $blockClass) {
            return;
        }

        // Use provided properties or get defaults
        if ($properties === null) {
            $properties = app($blockClass)->getPropertyValues();
        }

        if ($blockPageName) {
            $properties['blockPageName'] = $blockPageName;
        }
        $blockId = uniqid();

        // Special handling for nested rows
        if ($blockClass === \Trinavo\LivewirePageBuilder\Http\Livewire\RowBlock::class) {
            // Ensure isNested is set to true for nested rows
            $properties['isNested'] = true;

            $block = [
                'alias' => $blockAlias,
                'properties' => $properties,
                'blocks' => $blocks ?? [], // Use provided blocks or empty array
            ];
        } else {
            $block = [
                'alias' => $blockAlias,
                'properties' => $properties,
            ];

            // Include blocks if provided (for any block type that might have nested blocks)
            if ($blocks !== null) {
                $block['blocks'] = $blocks;
            }
        }

        // Handle insertion position
        if ($beforeBlockId) {
            $blockIds = array_keys($this->blocks);
            $position = array_search($beforeBlockId, $blockIds);

            $newBlocks = [];
            foreach ($blockIds as $index => $id) {
                if ($index === $position) {
                    $newBlocks[$blockId] = $block; // Add new block before
                }
                $newBlocks[$id] = $this->blocks[$id]; // Add existing block
            }
            $this->blocks = $newBlocks;
        } elseif ($afterBlockId) {
            $blockIds = array_keys($this->blocks);
            $position = array_search($afterBlockId, $blockIds);

            // Create new array in the correct order
            $newBlocks = [];
            foreach ($blockIds as $index => $id) {
                $newBlocks[$id] = $this->blocks[$id]; // Add existing block
                if ($index === $position) {
                    $newBlocks[$blockId] = $block; // Add new block after
                }
            }
            $this->blocks = $newBlocks;
        } else {
            $this->blocks[$blockId] = $block;
        }

        // Sync changes back to parent structure
        $this->dispatch('sync-nested-row-data',
            nestedRowId: $this->rowId,
            blocks: $this->blocks
        );

        // Dispatch to notify that a block was added
        $this->dispatch(
            'block-added',
            rowId: $this->rowId,
            blockId: $blockId,
            blockAlias: $blockAlias,
            properties: $block['properties'],
            beforeBlockId: $beforeBlockId,
            afterBlockId: $afterBlockId
        );
    }

    #[On('add-block-to-nested-row')]
    public function addBlockToNestedRow($rowId, $blockAlias, $blockPageName = null, $beforeBlockId = null, $afterBlockId = null, $replaceBlockId = null, $properties = null, $blocks = null)
    {
        if ($rowId === $this->rowId) {
            // Handle replace operation atomically (replace in-place without intermediate state)
            if ($replaceBlockId) {
                $blockId = (string) \Illuminate\Support\Str::uuid();

                // Carry over shared layout/style properties (width, height, padding, …)
                // from the block being replaced, on top of the new block's own defaults.
                if ($properties === null) {
                    $oldProperties = $this->blocks[$replaceBlockId]['properties'] ?? [];
                    $oldProperties = is_array($oldProperties) ? $oldProperties : [];

                    $newBlockClass = app(PageBuilderService::class)->getClassNameFromAlias($blockAlias);
                    if ($newBlockClass) {
                        $newBlock = app($newBlockClass);
                        $defaults = $newBlock->getPropertyValues();
                        $sharedKeys = $newBlock->getSharedPropertyKeys();
                        $carriedShared = array_intersect_key($oldProperties, array_flip($sharedKeys));
                        $properties = array_merge($defaults, $carriedShared);
                    }
                }

                // Build the new block data
                if ($blockAlias === 'row-block') {
                    $block = [
                        'alias' => $blockAlias,
                        'properties' => $properties ?? [],
                        'blocks' => $blocks ?? [],
                    ];
                } elseif ($blockPageName) {
                    $block = [
                        'alias' => $blockAlias,
                        'properties' => array_merge($properties ?? [], [
                            'blockPageName' => $blockPageName,
                        ]),
                    ];
                } else {
                    $block = [
                        'alias' => $blockAlias,
                        'properties' => $properties ?? [],
                    ];

                    if ($blocks !== null) {
                        $block['blocks'] = $blocks;
                    }
                }

                // Replace in-place by rebuilding the blocks array
                $newBlocks = [];
                foreach ($this->blocks as $id => $existingBlock) {
                    if ($id === $replaceBlockId) {
                        // Replace with new block at same position
                        $newBlocks[$blockId] = $block;
                    } else {
                        $newBlocks[$id] = $existingBlock;
                    }
                }
                $this->blocks = $newBlocks;

                // Sync changes back to parent
                $this->dispatch('sync-nested-row-data',
                    nestedRowId: $this->rowId,
                    blocks: $this->blocks
                );

                return;
            }

            // Normal add operation (not a replace)
            $this->addBlockToThisRow(
                blockAlias: $blockAlias,
                blockPageName: $blockPageName,
                beforeBlockId: $beforeBlockId,
                afterBlockId: $afterBlockId,
                properties: $properties,
                blocks: $blocks
            );
        }
    }

    #[On('updateBlockProperty')]
    public function updateBlockProperty($rowId, $blockId, $propertyName, $value)
    {
        // Handle row property updates (when this RowBlock is being treated as a row)
        if ($rowId == $this->rowId && ! $blockId) {
            $this->properties[$propertyName] = $value;
            $this->cssClasses = $this->makeClasses();
            $this->inlineStyles = $this->makeInlineStyles();

            // Force re-render to reflect property changes in the browser
            $this->dispatch('$refresh');

            return;
        }

        // Handle block property updates within this row
        if ($blockId && isset($this->blocks[$blockId])) {
            $this->blocks[$blockId]['properties'][$propertyName] = $value;

            // Sync changes back to parent structure
            $this->dispatch('sync-nested-row-data',
                nestedRowId: $this->rowId,
                blocks: $this->blocks
            );

            return;
        }

        // The event is global, so every row on the page hears every property change.
        // Nothing matched here, so there is nothing to repaint.
        $this->skipRender();
    }

    /**
     * Live edit addressing for each child block, keyed by block id.
     *
     * Returns ['contexts' => [blockId => ?array], 'gears' => [blockId => ?array]]:
     * `contexts` is handed to nested row-blocks so they can keep extending the path,
     * `gears` is null for blocks that declare no live edit properties.
     */
    protected function liveEditChildren(): array
    {
        $contexts = [];
        $gears = [];

        if ($this->liveEditContext !== null) {
            $render = app(PageBuilderRender::class);
            $service = app(PageBuilderService::class);

            foreach ($this->blocks as $blockId => $block) {
                $context = $render->childContext($this->liveEditContext, (string) $blockId);
                $contexts[$blockId] = $context;
                $gears[$blockId] = $service->blockHasLiveEditProperties($block['alias'] ?? null)
                    ? $context
                    : null;
            }
        }

        return ['contexts' => $contexts, 'gears' => $gears];
    }

    public function render()
    {
        $properties = $this->properties;
        $properties['editMode'] = $this->editMode;

        $this->flex = $properties['flex'] ?? null;
        if ($this->flex == 'none') {
            $this->flex = null;
        }

        $rowCssClasses = app(PageBuilderService::class)->getRowCssClassesFromProperties($properties);
        // Filling its cell, the row's blocks take all the height the row is given (so they can
        // sit at its foot or in its middle).
        if ($this->isNested && $this->unwrapped && ! empty($properties['fillHeight'])) {
            $rowCssClasses .= ' flex-1';
        }
        $dataAttributes = app(PageBuilderService::class)->getDataAttributesFromProperties($properties);

        if ($this->editMode) {
            return view('page-builder::livewire.builder.row', [
                'rowId' => $this->rowId,
                'properties' => $properties,
                'rowCssClasses' => $rowCssClasses,
                'dataAttributes' => $dataAttributes,
            ]);
        } else {
            $liveEdit = $this->liveEditChildren();

            return view('page-builder::livewire.builder.row-view', [
                'rowId' => $this->rowId,
                'properties' => $properties,
                'rowCssClasses' => $rowCssClasses,
                'dataAttributes' => $dataAttributes,
                'liveEditContexts' => $liveEdit['contexts'],
                'liveEditGears' => $liveEdit['gears'],
            ]);
        }
    }

    public function rowSelected()
    {
        $this->dispatch(
            'row-selected',
            rowId: $this->rowId,
            properties: $this->properties,
        );

        $this->skipRender();
    }

    #[On('edit-row')]
    public function editRow($rowId)
    {
        if ($rowId == $this->rowId) {
            $this->rowSelected();
        }
    }

    public function moveRowUp()
    {
        $this->dispatch('moveRowUp', $this->rowId)->to('page-editor');
    }

    public function moveRowDown()
    {
        $this->dispatch('moveRowDown', $this->rowId)->to('page-editor');
    }

    #[On('block-added')]
    public function blockAdded($rowId, $blockId, $blockAlias, $properties, $beforeBlockId = null, $afterBlockId = null, $blocks = null)
    {
        Log::debug('🎯 RowBlock::blockAdded called', [
            'targetRowId' => $rowId,
            'thisRowId' => $this->rowId,
            'blockId' => $blockId,
            'blockAlias' => $blockAlias,
            'beforeBlockId' => $beforeBlockId,
            'afterBlockId' => $afterBlockId,
            'hasBlocks' => ! empty($blocks),
            'blocksCount' => $blocks ? count($blocks) : 0,
        ]);

        if ($rowId != $this->rowId) {
            Log::debug('⏭️ Skipping - not for this row');

            return;
        }

        Log::debug('✅ Processing block-added for this row');

        // Special handling for nested rows (check if alias contains 'row' or if blocks are provided)
        $isNestedRow = str_contains($blockAlias, 'row') || ! empty($blocks);

        if ($isNestedRow && ! empty($blocks)) {
            $block = [
                'alias' => $blockAlias,
                'properties' => $properties,
                'blocks' => $blocks, // Use provided blocks for nested row
            ];
            Log::debug('✅ Created nested row block with nested blocks', [
                'alias' => $blockAlias,
                'blocksCount' => count($block['blocks']),
            ]);
        } elseif ($isNestedRow) {
            $block = [
                'alias' => $blockAlias,
                'properties' => $properties,
                'blocks' => [], // New nested row starts with empty blocks
            ];
            Log::debug('✅ Created empty nested row block', [
                'alias' => $blockAlias,
            ]);
        } else {
            $block = [
                'alias' => $blockAlias,
                'properties' => $properties,
            ];
            Log::debug('✅ Created regular block', [
                'alias' => $blockAlias,
            ]);
        }

        if ($beforeBlockId) {
            Log::debug('📍 Inserting BEFORE block', ['beforeBlockId' => $beforeBlockId]);
            $blockIds = array_keys($this->blocks);
            $position = array_search($beforeBlockId, $blockIds);

            // Create new array in the correct order
            $newBlocks = [];
            foreach ($blockIds as $index => $id) {
                if ($index === $position) {
                    $newBlocks[$blockId] = $block; // Add new block before
                }
                $newBlocks[$id] = $this->blocks[$id]; // Add existing block
            }
            $this->blocks = $newBlocks;
        } elseif ($afterBlockId) {
            Log::debug('📍 Inserting AFTER block', ['afterBlockId' => $afterBlockId]);
            $blockIds = array_keys($this->blocks);
            $position = array_search($afterBlockId, $blockIds);
            Log::debug('📊 Position found', ['position' => $position, 'totalBlocks' => count($blockIds)]);

            // Create new array in the correct order
            $newBlocks = [];
            foreach ($blockIds as $index => $id) {
                $newBlocks[$id] = $this->blocks[$id]; // Add existing block
                if ($index === $position) {
                    $newBlocks[$blockId] = $block; // Add new block after
                }
            }
            $this->blocks = $newBlocks;
            Log::debug('✅ Block added after position', ['newBlockCount' => count($this->blocks)]);
        } else {
            Log::debug('📍 Appending block to end');
            $this->blocks[$blockId] = $block;
        }

        Log::debug('🏁 RowBlock::blockAdded completed', [
            'totalBlocks' => count($this->blocks),
            'blockIds' => array_keys($this->blocks),
        ]);

        // Sync changes back to parent PageEditor structure
        Log::debug('🔄 Syncing blocks back to PageEditor');
        $this->dispatch('sync-nested-row-data',
            nestedRowId: $this->rowId,
            blocks: $this->blocks
        );

        // The component will auto-render because $this->blocks changed
        // But we need to wait longer on the frontend for Livewire to finish rendering
        Log::debug('✅ RowBlock will re-render automatically with new blocks');
    }

    #[On('deleteBlock')]
    public function deleteBlock($blockId)
    {
        if (isset($this->blocks[$blockId])) {
            unset($this->blocks[$blockId]);

            // Sync changes back to parent structure
            $this->dispatch('sync-nested-row-data',
                nestedRowId: $this->rowId,
                blocks: $this->blocks
            );
        }
    }

    public function makeClasses(): string
    {
        if ($this->isNested) {
            // For nested RowBlocks, don't include width/sizing properties as they're applied to the BuilderBlock wrapper
            // But ensure the nested row takes full width for proper control centering
            $propertiesWithoutSizing = $this->ownBoxProperties();

            // Force full width for nested rows to ensure controls are centered properly,
            // unless nothing around this row would draw the width it asks to keep.
            if (! ($this->unwrapped && ! empty($this->properties['widthWhenNested']))) {
                $propertiesWithoutSizing['mobileWidth'] = 'w-full';
                $propertiesWithoutSizing['tabletWidth'] = 'w-full';
                $propertiesWithoutSizing['desktopWidth'] = 'w-full';
            }

            $classString = app(PageBuilderService::class)->getCssClassesFromProperties($propertiesWithoutSizing);
            // An inline-block sits on a line of text and gains the space under it. A row
            // that asks (`blockWhenNested`) is a block instead, without selfCentered's
            // auto margins, which would centre it in a flex row that has room to spare.
            if (! empty($this->properties['blockWhenNested'])) {
                $classString = preg_replace('/(^|\s)inline-block(?=\s|$)/', '$1block', $classString, 1);
            }
            // Filling its cell: at least as tall as the cell, which still lets a row that
            // stretches its cells stretch this one (a height of 100% would not), drawn as a
            // column so its blocks can take that height.
            // A row with a smallest height of its own keeps it (min-h-full would replace it).
            // Inside a wrapper (the editor's) the wrapper is the cell's item and a full height
            // fills it, as it always did.
            if (! empty($this->properties['fillHeight']) && ! $this->unwrapped) {
                $classString .= ' h-full';
            } elseif (! empty($this->properties['fillHeight'])) {
                $ownMinimum = ! empty($this->properties['mobileMinHeight']) || ! empty($this->properties['tabletMinHeight']) || ! empty($this->properties['desktopMinHeight']);
                $classString = trim((string) preg_replace('/(^|\s)(?:inline-block|block)(?=\s|$)/', '$1', $classString)).($ownMinimum ? '' : ' min-h-full').' flex flex-col';
            }
        } else {
            // For top-level RowBlocks, include all properties including width
            $classString = app(PageBuilderService::class)->getCssClassesFromProperties($this->properties);
        }

        return $classString;
    }

    /**
     * The properties this row draws its own box from. A nested row inside a wrapper (a page
     * row's block wrapper, or the editor's) gets its padding, margins, border and shadow
     * drawn by that wrapper as well, so they show twice. One that asks (`boxOnce`) leaves
     * them to the wrapper; others keep drawing them, as before.
     */
    private function ownBoxProperties(): array
    {
        $properties = $this->properties ?? [];
        if (! $this->isNested || $this->unwrapped || (empty($properties['boxOnce']) && ! $this->boxOnWrapper)) {
            return $properties;
        }

        return array_filter($properties, fn ($key) => ! preg_match(self::BOX_PROPERTY, (string) $key), ARRAY_FILTER_USE_KEY);
    }

    public function makeInlineStyles(): string
    {
        $styleString = app(PageBuilderService::class)->getInlineStylesFromProperties($this->ownBoxProperties());

        return $styleString;
    }

    #[On('moveBlockUp')]
    public function moveBlockUp($blockId)
    {
        Log::debug('RowBlock::moveBlockUp called', [
            'blockId' => $blockId,
            'rowId' => $this->rowId,
            'totalBlocks' => count($this->blocks),
            'currentOrder' => array_keys($this->blocks),
        ]);

        $blockIds = array_keys($this->blocks);
        $currentIndex = array_search($blockId, $blockIds);

        Log::debug('Block movement analysis in RowBlock', [
            'currentIndex' => $currentIndex,
            'canMoveUp' => $currentIndex > 0,
        ]);

        if ($currentIndex > 0) {
            $newOrder = $blockIds;
            $temp = $newOrder[$currentIndex - 1];
            $newOrder[$currentIndex - 1] = $newOrder[$currentIndex];
            $newOrder[$currentIndex] = $temp;

            $this->blocks = collect($newOrder)->mapWithKeys(fn ($id) => [$id => $this->blocks[$id]])->toArray();

            Log::debug('Block moved up successfully in RowBlock', [
                'blockId' => $blockId,
                'rowId' => $this->rowId,
                'newOrder' => array_keys($this->blocks),
            ]);

            // Dispatch to PageEditor to sync the change
            $this->dispatch('syncBlockOrder', [
                'rowId' => $this->rowId,
                'blockOrder' => array_keys($this->blocks),
            ])->to('page-editor');
        } else {
            Log::debug('Block cannot be moved up in RowBlock - already at top or not found', [
                'blockId' => $blockId,
                'rowId' => $this->rowId,
            ]);
        }
    }

    #[On('moveBlockDown')]
    public function moveBlockDown($blockId)
    {
        Log::debug('RowBlock::moveBlockDown called', [
            'blockId' => $blockId,
            'rowId' => $this->rowId,
            'totalBlocks' => count($this->blocks),
            'currentOrder' => array_keys($this->blocks),
        ]);

        $blockIds = array_keys($this->blocks);
        $currentIndex = array_search($blockId, $blockIds);
        $lastIndex = count($blockIds) - 1;

        Log::debug('Block movement analysis in RowBlock', [
            'currentIndex' => $currentIndex,
            'lastIndex' => $lastIndex,
            'canMoveDown' => $currentIndex !== false && $currentIndex < $lastIndex,
        ]);

        if ($currentIndex !== false && $currentIndex < $lastIndex) {
            $newOrder = $blockIds;
            $temp = $newOrder[$currentIndex + 1];
            $newOrder[$currentIndex + 1] = $newOrder[$currentIndex];
            $newOrder[$currentIndex] = $temp;

            $this->blocks = collect($newOrder)->mapWithKeys(fn ($id) => [$id => $this->blocks[$id]])->toArray();

            Log::debug('Block moved down successfully in RowBlock', [
                'blockId' => $blockId,
                'rowId' => $this->rowId,
                'newOrder' => array_keys($this->blocks),
            ]);

            // Dispatch to PageEditor to sync the change
            $this->dispatch('syncBlockOrder', [
                'rowId' => $this->rowId,
                'blockOrder' => array_keys($this->blocks),
            ])->to('page-editor');
        } else {
            Log::debug('Block cannot be moved down in RowBlock - already at bottom or not found', [
                'blockId' => $blockId,
                'rowId' => $this->rowId,
            ]);
        }
    }

    public function getPageBuilderProperties(): array
    {
        // Tailwind's 4px steps, with the half steps between them (0 to 40px), then wider ones up to 80px.
        $steps = ['0', '0.5', '1', '1.5', '2', '2.5', '3', '3.5', '4', '4.5', '5', '6', '7', '8', '9', '10', '11', '12', '14', '16', '18', '20', '24'];
        $gapOptions = array_combine($steps, $steps);

        $columnOptions = array_combine(
            array_map('strval', self::GRID_COLUMNS),
            array_map('strval', self::GRID_COLUMNS),
        );

        return [
            (new SelectProperty(
                name: 'flex',
                label: __('Flex'),
                defaultValue: 'row',
                options: [
                    'none' => __('None'),
                    'row' => __('Row'),
                    'row-reverse' => __('Row Reverse'),
                    'col' => __('Column'),
                    'col-reverse' => __('Column Reverse'),
                    'grid' => __('Grid'),
                ],
            ))->section('layout', __('Layout'), 'heroicon-o-squares-2x2'),
            (new SelectProperty(
                name: 'flexWrap',
                label: __('Flex Wrap'),
                defaultValue: '',
                options: [
                    '' => __('None'),
                    'nowrap' => __('No Wrap'),
                    'wrap' => __('Wrap'),
                    'wrap-reverse' => __('Wrap Reverse'),
                ],
            ))->section('layout', __('Layout'), 'heroicon-o-squares-2x2')
                ->hiddenWhen('flex', ['grid', 'none']),
            (new SelectProperty(
                name: 'justifyContent',
                label: __('Justify Content'),
                defaultValue: '',
                options: [
                    '' => __('None'),
                    'justify-start' => __('Start'),
                    'justify-center' => __('Center'),
                    'justify-end' => __('End'),
                    'justify-between' => __('Space Between'),
                    'justify-around' => __('Space Around'),
                    'justify-evenly' => __('Space Evenly'),
                ],
            ))->section('layout', __('Layout'), 'heroicon-o-squares-2x2'),
            (new SelectProperty(
                name: 'alignItems',
                label: __('Align Items'),
                defaultValue: '',
                options: [
                    '' => __('None'),
                    'items-start' => __('Start'),
                    'items-center' => __('Center'),
                    'items-end' => __('End'),
                    'items-baseline' => __('Baseline'),
                    'items-stretch' => __('Stretch'),
                ],
            ))->section('layout', __('Layout'), 'heroicon-o-squares-2x2'),
            (new SelectProperty(
                name: 'overflowX',
                label: __('Overflow X'),
                defaultValue: '',
                options: [
                    '' => __('None'),
                    'visible' => __('Visible'),
                    'hidden' => __('Hidden'),
                    'auto' => __('Auto'),
                    'scroll' => __('Scroll'),
                ],
            ))
                ->tab(Tab::ADVANCED)
                ->section('overflow', __('Overflow'), 'heroicon-o-arrows-pointing-out', 2),
            (new SelectProperty(
                name: 'overflowY',
                label: __('Overflow Y'),
                defaultValue: '',
                options: [
                    '' => __('None'),
                    'visible' => __('Visible'),
                    'hidden' => __('Hidden'),
                    'auto' => __('Auto'),
                    'scroll' => __('Scroll'),
                ],
            ))
                ->tab(Tab::ADVANCED)
                ->section('overflow', __('Overflow'), 'heroicon-o-arrows-pointing-out', 2),
            (new CheckboxProperty('fillHeight', __("Fill the cell's height (inside another row)"), defaultValue: $this->fillHeight))->section('layout', __('Layout'), 'heroicon-o-squares-2x2'),
            (new CheckboxProperty('scrollbarHidden', __('Hide the scrollbar'), defaultValue: $this->scrollbarHidden))
                ->tab(Tab::ADVANCED)
                ->section('overflow', __('Overflow'), 'heroicon-o-arrows-pointing-out', 2),
            (new SelectProperty(
                name: 'contentAlign',
                label: __('Content Alignment'),
                defaultValue: $this->contentAlign,
                options: [
                    'content-start' => __('Top'),
                    'content-center' => __('Center'),
                    'content-end' => __('Bottom'),
                    'content-stretch' => __('Stretch'),
                ],
            ))->section('layout', __('Layout'), 'heroicon-o-squares-2x2'),
            (new SelectProperty(
                name: 'contentWidthMobile',
                label: __('Mobile'),
                defaultValue: $this->contentWidthMobile,
                options: $this->getPageBuilderWidthList(),
            ))->setGroup('contentWidth', __('Content Width'), 3, 'heroicon-o-rectangle-group'),
            (new SelectProperty(
                name: 'contentWidthTablet',
                label: __('Tablet'),
                defaultValue: $this->contentWidthTablet,
                options: $this->getPageBuilderWidthList(),
            ))->setGroup('contentWidth', __('Content Width'), 3, 'heroicon-o-rectangle-group'),
            (new SelectProperty(
                name: 'contentWidthDesktop',
                label: __('Desktop'),
                defaultValue: $this->contentWidthDesktop,
                options: $this->getPageBuilderWidthList(),
            ))->setGroup('contentWidth', __('Content Width'), 3, 'heroicon-o-rectangle-group'),

            (new SelectProperty(
                name: 'gridColumnsMobile',
                label: __('Mobile'),
                defaultValue: $this->gridColumnsMobile,
                options: $columnOptions,
            ))->section('layout', __('Layout'), 'heroicon-o-squares-2x2')->subsection('gridColumns', __('Grid columns'), 3)->visibleWhen('flex', 'grid'),
            (new SelectProperty(
                name: 'gridColumnsTablet',
                label: __('Tablet'),
                defaultValue: $this->gridColumnsTablet,
                options: $columnOptions,
            ))->section('layout', __('Layout'), 'heroicon-o-squares-2x2')->subsection('gridColumns', __('Grid columns'), 3)->visibleWhen('flex', 'grid'),
            (new SelectProperty(
                name: 'gridColumnsDesktop',
                label: __('Desktop'),
                defaultValue: $this->gridColumnsDesktop,
                options: $columnOptions,
            ))->section('layout', __('Layout'), 'heroicon-o-squares-2x2')->subsection('gridColumns', __('Grid columns'), 3)->visibleWhen('flex', 'grid'),

            (new SelectProperty(
                name: 'mobileRowGap',
                label: __('Mobile'),
                defaultValue: $this->mobileRowGap,
                options: ['' => __('Same as the gap')] + $gapOptions,
            ))->section('layout', __('Layout'), 'heroicon-o-squares-2x2')->subsection('rowGap', __('Space between lines'), 3),
            (new SelectProperty(
                name: 'tabletRowGap',
                label: __('Tablet'),
                defaultValue: $this->tabletRowGap,
                options: ['' => __('Same as the gap')] + $gapOptions,
            ))->section('layout', __('Layout'), 'heroicon-o-squares-2x2')->subsection('rowGap', __('Space between lines'), 3),
            (new SelectProperty(
                name: 'desktopRowGap',
                label: __('Desktop'),
                defaultValue: $this->desktopRowGap,
                options: ['' => __('Same as the gap')] + $gapOptions,
            ))->section('layout', __('Layout'), 'heroicon-o-squares-2x2')->subsection('rowGap', __('Space between lines'), 3),

            (new SelectProperty(
                name: 'mobileGap',
                label: __('Mobile'),
                defaultValue: $this->mobileGap,
                options: $gapOptions,
            ))->section('layout', __('Layout'), 'heroicon-o-squares-2x2')->subsection('gap', __('Gap'), 3),
            (new SelectProperty(
                name: 'tabletGap',
                label: __('Tablet'),
                defaultValue: $this->tabletGap,
                options: $gapOptions,
            ))->section('layout', __('Layout'), 'heroicon-o-squares-2x2')->subsection('gap', __('Gap'), 3),
            (new SelectProperty(
                name: 'desktopGap',
                label: __('Desktop'),
                defaultValue: $this->desktopGap,
                options: $gapOptions,
            ))->section('layout', __('Layout'), 'heroicon-o-squares-2x2')->subsection('gap', __('Gap'), 3),
        ];
    }

    #[On('select-row')]
    public function selectRow($rowId)
    {
        if ($rowId != $this->rowId) {
            return;
        }
        $this->dispatch(
            'row-selected',
            rowId: $this->rowId,
            properties: $this->properties,
        );
    }

    public function copyRow()
    {
        $data = [
            'type' => 'RowBlock',
            'rowId' => $this->rowId,
            'properties' => $this->properties,
            'blocks' => $this->blocks,
            'blockAlias' => $this->blockAlias,
        ];

        $jsonData = json_encode($data);

        // Dispatch an event to copy to clipboard via JavaScript
        $this->dispatch('copy-to-clipboard', data: $jsonData);

        // Success notification
        $this->dispatch(
            'notify',
            message: __('Row copied to clipboard'),
            type: 'success'
        );
    }

    public function cutRow()
    {
        // First, copy the row to clipboard
        $data = [
            'type' => 'RowBlock',
            'rowId' => $this->rowId,
            'properties' => $this->properties,
            'blocks' => $this->blocks,
            'blockAlias' => $this->blockAlias,
        ];

        $jsonData = json_encode($data);

        // Dispatch an event to copy to clipboard via JavaScript
        $this->dispatch('copy-to-clipboard', data: $jsonData);

        // Then delete the row
        $this->dispatch('deleteRow', rowId: $this->rowId);

        // Success notification
        $this->dispatch(
            'notify',
            message: __('Row cut to clipboard'),
            type: 'success'
        );
    }

    public function getPageBuilderLabel(): string
    {
        return __('Row');
    }

    public function getPageBuilderIcon(): string
    {
        return 'pb-icon.row';
    }

    #[On('nested-row-deleted')]
    public function handleNestedRowDeleted($parentRowId, $deletedRowId, $updatedBlocks)
    {
        Log::debug('RowBlock received nested-row-deleted event', [
            'thisRowId' => $this->rowId,
            'eventParentRowId' => $parentRowId,
            'deletedRowId' => $deletedRowId,
            'shouldUpdate' => $parentRowId === $this->rowId,
        ]);

        // Only update if this RowBlock is the parent of the deleted nested row
        if ($parentRowId === $this->rowId) {
            $this->blocks = $updatedBlocks;

            Log::debug('RowBlock updated after nested row deletion', [
                'parentRowId' => $parentRowId,
                'deletedRowId' => $deletedRowId,
                'remainingBlocksCount' => count($this->blocks),
            ]);

            // Force Livewire to detect the state change and re-render
            $this->dispatch('$refresh');
        }
    }

    public function refreshBlocks($updatedBlocks)
    {
        Log::debug('RowBlock refreshBlocks called via JavaScript', [
            'rowId' => $this->rowId,
            'newBlocksCount' => count($updatedBlocks),
            'updatedBlocks' => $updatedBlocks,
        ]);

        $this->blocks = $updatedBlocks;

        // Force a re-render of the component
        $this->skipRender(false);
    }

    /**
     * Duplicate this row (clone and place after current row with all its blocks).
     */
    public function duplicateRow()
    {
        Log::debug('RowBlock::duplicateRow called', [
            'rowId' => $this->rowId,
            'blocksCount' => count($this->blocks),
            'isNested' => $this->isNested,
        ]);

        $data = [
            'rowId' => $this->rowId,
            'properties' => $this->properties,
            'blocks' => $this->blocks,
            'isNested' => $this->isNested,
        ];

        // Dispatch event to PageEditor to handle the duplication
        $this->dispatch('duplicateRow', data: $data);

        Log::debug('RowBlock duplicate event dispatched', [
            'rowId' => $this->rowId,
        ]);
    }
}
