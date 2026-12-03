<?php

namespace Trinavo\LivewirePageBuilder\Support\Concerns;

/**
 * What a property widget shows while it is lazily fetched: the panel mounts these only
 * when they are opened (see property-field.blade.php, $lazyWidgets).
 */
trait HasLoadingPlaceholder
{
    public function placeholder(array $params = []): string
    {
        return '<div data-pb-loading class="h-20 animate-pulse rounded bg-gray-100 dark:bg-gray-700/50"></div>';
    }
}
