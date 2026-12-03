{{-- Grid rows (RowBlock::GRID_COLUMNS), per screen: made in PHP, which a host's CSS build does not read. --}}
<div class="grid-cols-1 grid-cols-2 grid-cols-3 grid-cols-4 grid-cols-5 grid-cols-6 grid-cols-8"></div>
<div class="@3xl:grid-cols-1 @3xl:grid-cols-2 @3xl:grid-cols-3 @3xl:grid-cols-4 @3xl:grid-cols-5 @3xl:grid-cols-6 @3xl:grid-cols-8"></div>
<div class="@7xl:grid-cols-1 @7xl:grid-cols-2 @7xl:grid-cols-3 @7xl:grid-cols-4 @7xl:grid-cols-5 @7xl:grid-cols-6 @7xl:grid-cols-8"></div>
{{-- A block that grows to fill its flex line; a row that hides its scrollbar. --}}
<div class="grow min-w-0 shrink-0 [scrollbar-width:none]"></div>
{{-- Half gap steps, the space between lines (gap-y), corners in px and offsets' companions. --}}
<div class="gap-0.5 gap-1.5 gap-2.5 gap-3.5 gap-4.5 gap-5.5 gap-6.5 gap-7.5 gap-8.5 gap-9.5"></div>
<div class="gap-y-0 gap-y-0.5 gap-y-1 gap-y-1.5 gap-y-2 gap-y-2.5 gap-y-3 gap-y-3.5 gap-y-4 gap-y-4.5 gap-y-5 gap-y-5.5 gap-y-6 gap-y-6.5 gap-y-7 gap-y-7.5 gap-y-8 gap-y-8.5 gap-y-9 gap-y-9.5 gap-y-10 gap-y-11 gap-y-12 gap-y-14 gap-y-16 gap-y-18 gap-y-20 gap-y-24"></div>
<div class="@3xl:gap-0.5 @3xl:gap-1.5 @3xl:gap-2.5 @3xl:gap-3.5 @3xl:gap-4.5 @3xl:gap-5.5 @3xl:gap-6.5 @3xl:gap-7.5 @3xl:gap-8.5 @3xl:gap-9.5"></div>
<div class="@3xl:gap-y-0 @3xl:gap-y-0.5 @3xl:gap-y-1 @3xl:gap-y-1.5 @3xl:gap-y-2 @3xl:gap-y-2.5 @3xl:gap-y-3 @3xl:gap-y-3.5 @3xl:gap-y-4 @3xl:gap-y-4.5 @3xl:gap-y-5 @3xl:gap-y-5.5 @3xl:gap-y-6 @3xl:gap-y-6.5 @3xl:gap-y-7 @3xl:gap-y-7.5 @3xl:gap-y-8 @3xl:gap-y-8.5 @3xl:gap-y-9 @3xl:gap-y-9.5 @3xl:gap-y-10 @3xl:gap-y-11 @3xl:gap-y-12 @3xl:gap-y-14 @3xl:gap-y-16 @3xl:gap-y-18 @3xl:gap-y-20 @3xl:gap-y-24"></div>
<div class="@7xl:gap-0.5 @7xl:gap-1.5 @7xl:gap-2.5 @7xl:gap-3.5 @7xl:gap-4.5 @7xl:gap-5.5 @7xl:gap-6.5 @7xl:gap-7.5 @7xl:gap-8.5 @7xl:gap-9.5"></div>
<div class="@7xl:gap-y-0 @7xl:gap-y-0.5 @7xl:gap-y-1 @7xl:gap-y-1.5 @7xl:gap-y-2 @7xl:gap-y-2.5 @7xl:gap-y-3 @7xl:gap-y-3.5 @7xl:gap-y-4 @7xl:gap-y-4.5 @7xl:gap-y-5 @7xl:gap-y-5.5 @7xl:gap-y-6 @7xl:gap-y-6.5 @7xl:gap-y-7 @7xl:gap-y-7.5 @7xl:gap-y-8 @7xl:gap-y-8.5 @7xl:gap-y-9 @7xl:gap-y-9.5 @7xl:gap-y-10 @7xl:gap-y-11 @7xl:gap-y-12 @7xl:gap-y-14 @7xl:gap-y-16 @7xl:gap-y-18 @7xl:gap-y-20 @7xl:gap-y-24"></div>
<div class="rounded-[10px] rounded-[14px] rounded-[18px] rounded-[20px] rounded-[22px] rounded-[26px] rounded-[28px] rounded-[30px] rounded-[32px] rounded-[36px] rounded-[40px] rounded-[48px] overflow-hidden"></div>
{{-- Corner by corner (an arch: round top corners, the bottom ones at a size). --}}
<div class="rounded-tl-[10px] rounded-tl-[14px] rounded-tl-[18px] rounded-tl-[20px] rounded-tl-[22px] rounded-tl-[26px] rounded-tl-[28px] rounded-tl-[30px] rounded-tl-[32px] rounded-tl-[36px] rounded-tl-[40px] rounded-tl-[48px] rounded-tl-full"></div>
<div class="rounded-tr-[10px] rounded-tr-[14px] rounded-tr-[18px] rounded-tr-[20px] rounded-tr-[22px] rounded-tr-[26px] rounded-tr-[28px] rounded-tr-[30px] rounded-tr-[32px] rounded-tr-[36px] rounded-tr-[40px] rounded-tr-[48px] rounded-tr-full"></div>
<div class="rounded-bl-[10px] rounded-bl-[14px] rounded-bl-[18px] rounded-bl-[20px] rounded-bl-[22px] rounded-bl-[26px] rounded-bl-[28px] rounded-bl-[30px] rounded-bl-[32px] rounded-bl-[36px] rounded-bl-[40px] rounded-bl-[48px] rounded-bl-full"></div>
<div class="rounded-br-[10px] rounded-br-[14px] rounded-br-[18px] rounded-br-[20px] rounded-br-[22px] rounded-br-[26px] rounded-br-[28px] rounded-br-[30px] rounded-br-[32px] rounded-br-[36px] rounded-br-[40px] rounded-br-[48px] rounded-br-full"></div>
{{-- Share widths themes use beside the fractions. --}}
<div class="w-[26%] @3xl:w-[26%] @7xl:w-[26%] w-[74%] @3xl:w-[74%] @7xl:w-[74%]"></div>
{{-- Borders on the sides the words start and end at (Block borderStartWidth / borderEndWidth). --}}
<div class="border-s border-s-0 border-s-2 border-s-4 border-s-8 border-e border-e-0 border-e-2 border-e-4 border-e-8"></div>
{{-- Row wrapping (RowBlock::$flexWrap): built as "flex-{value}" in PHP, which a host's CSS build does not read. --}}
<div class="flex-wrap flex-nowrap flex-wrap-reverse"></div>
{{-- Line style (Block::$borderStyle). --}}
<div class="border-dashed border-dotted"></div>
