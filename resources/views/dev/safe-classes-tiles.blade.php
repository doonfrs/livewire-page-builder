{{-- Grid rows (RowBlock::GRID_COLUMNS), per screen: made in PHP, which a host's CSS build does not read. --}}
<div class="grid-cols-1 grid-cols-2 grid-cols-3 grid-cols-4 grid-cols-5 grid-cols-6 grid-cols-8"></div>
<div class="@3xl:grid-cols-1 @3xl:grid-cols-2 @3xl:grid-cols-3 @3xl:grid-cols-4 @3xl:grid-cols-5 @3xl:grid-cols-6 @3xl:grid-cols-8"></div>
<div class="@7xl:grid-cols-1 @7xl:grid-cols-2 @7xl:grid-cols-3 @7xl:grid-cols-4 @7xl:grid-cols-5 @7xl:grid-cols-6 @7xl:grid-cols-8"></div>
{{-- A block that grows to fill its flex line; a row that hides its scrollbar. --}}
<div class="grow min-w-0 shrink-0 [scrollbar-width:none]"></div>
