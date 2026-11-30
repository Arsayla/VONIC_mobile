@props([
  'title',
  'options' => [],
])

@php
  $sorted = collect($options)->sortByDesc('percent')->values();

  $rank = 0;
  $prevVal = null;
  $rankedOptions = $sorted->map(function ($opt) use (&$rank, &$prevVal) {
    $val = $opt['percent'] ?? 0;
    if ($prevVal === null || $val !== $prevVal) {
      $rank++;
      $prevVal = $val;
    }
    return $opt + ['rank' => $rank];
  });

  $rank1Options = $rankedOptions->where('rank', 1)->values();
  $otherRanks   = $rankedOptions->where('rank', '>', 1)->values();
  $rank1Count   = $rank1Options->count();
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-col gap-4 rounded-md bg-primary-3 p-5']) }}>
  {{-- Header Kategori --}}
  <h3 class="text-base font-bold text-black">{{ $title }}</h3>

  {{-- Peringkat 01 Hero Card (Jika kembar di posisi 1, tampil horizontal) --}}
  @if ($rank1Count === 1)
    @php $r1 = $rank1Options->first(); @endphp
    <div class="flex flex-col gap-3 rounded-xl bg-white p-4 shadow-control">
      <span class="text-3xl font-bold leading-none text-primary-1">01</span>
      <p class="text-sm font-semibold leading-snug text-black">{{ $r1['name'] }}</p>

      <div class="space-y-2">
        <p class="text-2xl font-bold text-primary-1">{{ $r1['percent'] }}%</p>
        <div class="h-2 w-full overflow-hidden rounded-full bg-primary-track">
          <div class="h-full rounded-full bg-primary-1 transition-all duration-300" style="width: {{ $r1['percent'] }}%"></div>
        </div>
      </div>
    </div>
  @elseif ($rank1Count > 1)
    <div class="grid gap-2.5 {{ $rank1Count === 2 ? 'grid-cols-2' : 'grid-cols-1 sm:grid-cols-2 xl:grid-cols-3' }}">
      @foreach ($rank1Options as $r1)
        <div class="flex flex-col justify-between gap-2.5 rounded-xl bg-white p-3.5 shadow-control">
          <div class="space-y-1.5">
            <span class="text-2xl font-bold leading-none text-primary-1">01</span>
            <p class="text-xs font-semibold leading-snug text-black break-words">{{ $r1['name'] }}</p>
          </div>

          <div class="space-y-1.5">
            <p class="text-lg font-bold text-primary-1">{{ $r1['percent'] }}%</p>
            <div class="h-1.5 w-full overflow-hidden rounded-full bg-primary-track">
              <div class="h-full rounded-full bg-primary-1 transition-all duration-300" style="width: {{ $r1['percent'] }}%"></div>
            </div>
          </div>
        </div>
      @endforeach
    </div>
  @endif

  {{-- Peringkat 02, 03, dst (Dense ranking: 1, 1, 2) --}}
  @foreach ($otherRanks as $opt)
    <div class="flex flex-col gap-2 rounded-xl bg-white p-4 shadow-control">
      <div class="flex items-center justify-between">
        <span class="text-xl font-semibold text-grey-deep">{{ str_pad($opt['rank'], 2, '0', STR_PAD_LEFT) }}</span>
        <span class="text-base font-bold text-black">{{ $opt['percent'] }}%</span>
      </div>
      <p class="text-sm font-medium text-black">{{ $opt['name'] }}</p>
    </div>
  @endforeach
</div>
