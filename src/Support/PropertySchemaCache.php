<?php

namespace Trinavo\LivewirePageBuilder\Support;

use Trinavo\LivewirePageBuilder\Support\Properties\BlockProperty;
use Trinavo\LivewirePageBuilder\Support\Properties\PropertyConditions;

/**
 * A block's property schemas, built once per request.
 *
 * The property panel used to keep every schema - every select's options, every size
 * list - in its public state, so the whole lot travelled to the browser and back on
 * each request, twice (raw and grouped). Now it keeps only the block class and asks
 * here, which builds the list from the class the first time and reuses it after.
 *
 * Bound as a scoped singleton: flushed between requests and queue jobs, so a block whose
 * options come from the database never serves yesterday's.
 */
class PropertySchemaCache
{
    /**
     * @var array<string, array{schemas: array, defaults: array, controllers: array<int, string>}>
     */
    protected array $entries = [];

    /**
     * @param  class-string<Block>  $blockClass
     * @return array{schemas: array, defaults: array, controllers: array<int, string>}
     */
    public function for(string $blockClass): array
    {
        $key = $blockClass.'|'.app()->getLocale();

        return $this->entries[$key] ??= $this->build($blockClass);
    }

    /**
     * @param  class-string<Block>  $blockClass
     */
    protected function build(string $blockClass): array
    {
        /** @var Block $block */
        $block = app($blockClass);

        $schemas = array_map(
            fn (BlockProperty $property) => $property->toArray(),
            $block->getAllProperties()
        );

        $controllers = [];
        foreach ($schemas as $schema) {
            array_push($controllers, ...PropertyConditions::controllers($schema['conditions'] ?? []));
        }

        return [
            'schemas' => $schemas,
            'defaults' => $block->getPropertyValues(),
            'controllers' => array_values(array_unique($controllers)),
        ];
    }
}
