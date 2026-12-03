<?php

namespace Trinavo\LivewirePageBuilder\Tests\Fixtures;

/**
 * TabbedBlock with a live edit sheet holding a select and the field it reveals.
 */
class LiveTabbedBlock extends TabbedBlock
{
    public function getPageBuilderLiveEditProperties(): array
    {
        return ['mode', 'fancyNote'];
    }
}
