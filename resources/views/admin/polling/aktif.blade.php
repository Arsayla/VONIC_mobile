@extends('layouts.admin')

@section('title', 'Polling Aktif - Piknik DTEDI Periode 2026')

@section('content')
@php
  $th = 'py-3.5 px-3 text-center text-xs font-bold text-white tracking-wider';
  $td = 'py-3 px-3 text-center text-xs text-black';
@endphp

<div class="space-y-6" x-data="{
  modalRekap: false,
  modalAnnounce: false,
  isAnnounced: false,
  announceSel: {
    peserta: @js($announceCandidates['peserta']['selected'] ?? ''),
    wisata: @js($announceCandidates['wisata']['selected'] ?? ''),
    kaos: @js($announceCandidates['kaos']['selected'] ?? '')
  },
  get canSubmitAnnounce() {
    return Boolean(this.announceSel.peserta && this.announceSel.wisata && this.announceSel.kaos);
  }
}">

  {{-- Section Atas: Judul Polling & Grid (Partisipasi Polling + Waktu Tersisa) --}}
  <div class="space-y-6">
    {{-- Baris Judul Polling & Tombol Aksi --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
      <h1 class="text-2xl font-bold tracking-tight text-black">{{ $title }}</h1>

      <div class="flex items-center gap-3">
        @php
          $canAnnounceBtn = ($hasActivePolling ?? false) && ($canAnnounce ?? false);
          $announceTitle = !($hasActivePolling ?? false)
              ? 'Belum ada polling aktif'
              : (!($canAnnounce ?? false) ? 'Tombol aktif setelah periode polling selesai' : 'Umumkan hasil resmi polling ke sivitas');
        @endphp
        <template x-if="!isAnnounced">
          <button type="button"
                  @if($canAnnounceBtn) @click="modalAnnounce = true" @endif
                  @disabled(!$canAnnounceBtn)
                  title="{{ $announceTitle }}"
                  class="inline-flex items-center gap-2 rounded-xl px-5 py-2.5 text-xs font-semibold transition-all {{ $canAnnounceBtn ? 'bg-gradient-to-r from-primary-1 to-secondary-1 text-white shadow-primary-glow hover:opacity-95 cursor-pointer' : 'bg-gray-200 text-grey-2 cursor-not-allowed opacity-70' }}">
            <x-solar-cup-star-linear class="h-4 w-4" />
            <span>Umumkan Hasil Voting</span>
          </button>
        </template>

        <template x-if="isAnnounced">
          <span class="inline-flex items-center gap-2 rounded-xl bg-success-soft border border-success/40 px-4 py-2 text-xs font-bold text-success">
            <x-solar-check-circle-bold class="h-4 w-4" />
            <span>Hasil Telah Diumumkan</span>
          </span>
        </template>
      </div>
    </div>

    {{-- Grid 2 Kolom: Kiri Partisipasi Polling, Kanan Waktu Tersisa --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 items-stretch">
      {{-- Kolom Kiri: Partisipasi Polling (8/12 atau 65% width) --}}
      <x-card class="p-6 lg:col-span-8 flex flex-col justify-between">
        <div>
          <h2 class="text-xl font-bold text-black">Partisipasi Polling</h2>
          <p class="text-xs text-primary-1 mt-1 font-medium">Ringkasan keterlibatan peserta selama pemungutan suara berlangsung.</p>
        </div>

        @if (!($hasActivePolling ?? false))
          <div class="mt-5 flex flex-1 flex-col items-center justify-center rounded-xl border border-dashed border-grey-1 bg-gray-50/50 p-8 text-center">
            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-primary-3/50 text-primary-1 mb-3">
              <x-solar-chart-square-linear class="h-6 w-6" />
            </div>
            <p class="text-sm font-bold text-black">Belum Ada Polling Aktif</p>
            <p class="mt-1 text-xs text-grey-deep max-w-sm">
              Data partisipasi pemilih akan muncul di sini saat ada sesi pemungutan suara yang sedang berlangsung.
            </p>
          </div>
        @else
          {{-- 3 Box: Partisipasi, Suara Masuk, Belum Memilih --}}
          <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-3">
            {{-- 1. Partisipasi --}}
            <x-card variant="stat" class="p-5">
              <p class="text-xs font-semibold text-black">Partisipasi</p>
              <p class="mt-2 text-3xl font-bold text-primary-1">{{ $totalVote['percent'] }}%</p>
              <p class="mt-2 text-xs text-grey-2">{{ $totalVote['received'] }} suara diterima</p>
            </x-card>

            {{-- 2. Suara Masuk --}}
            <x-card variant="stat" class="p-5">
              <p class="text-xs font-semibold text-black">Suara Masuk</p>
              <p class="mt-2 text-3xl font-bold text-primary-1">{{ $totalVote['received'] }}</p>
              <p class="mt-2 text-xs text-grey-2">Dari {{ $totalVote['received'] + $totalVote['pending'] }} peserta</p>
            </x-card>

            {{-- 3. Belum Memilih --}}
            <x-card variant="stat" class="p-5">
              <p class="text-xs font-semibold text-black">Belum Memilih</p>
              <p class="mt-2 text-3xl font-bold text-danger">{{ $totalVote['pending'] }}</p>
              <p class="mt-2 text-xs text-grey-2">{{ round(($totalVote['pending'] / max(1, $totalVote['received'] + $totalVote['pending'])) * 100) }}% peserta belum memilih</p>
            </x-card>
          </div>
        @endif
      </x-card>

      {{-- Kolom Kanan: Waktu Tersisa Card (4/12 width) --}}
      <x-card class="p-6 lg:col-span-4 flex flex-col justify-between">
        <div>
          <div class="flex items-center gap-2 text-xs font-bold text-primary-1">
            <x-solar-clock-circle-linear class="h-4 w-4" />
            <span>Waktu Tersisa</span>
          </div>

          @if (!($hasActivePolling ?? false))
            <div class="mt-4 flex flex-col items-center justify-center rounded-xl border border-dashed border-grey-1 bg-gray-50/50 p-6 text-center">
              <p class="text-xs font-bold text-black">Belum Ada Polling Aktif</p>
              <p class="mt-1 text-[11px] text-grey-deep">Timer akan tampil saat ada polling berjalan.</p>
            </div>
          @else
            <div class="mt-4">
              <x-countdown :countdown="$countdown" />
            </div>
          @endif
        </div>

        @if ($hasActivePolling ?? false)
          <div class="mt-4 border-t border-grey-1/30 pt-3">
            <p class="text-xs text-grey-2 uppercase tracking-wider font-semibold">Penutupan:</p>
            <p class="mt-0.5 text-xs font-bold text-black">
              @if (($deadline[0] ?? '-') === '-' || ($countdown['days'] == 0 && $countdown['hours'] == 0 && $countdown['minutes'] == 0))
                <span class="text-grey-deep">Tanggal Tidak Aktif</span>
              @else
                {{ $deadline[0] ?? 'Jumat, 16 Okt 2026' }}, {{ $deadline[1] ?? '18.00 WIB' }}
              @endif
            </p>
          </div>
        @endif
      </x-card>
    </div>
  </div>

  {{-- Card Mandiri Rekapitulasi Suara (Border Stroke Biru Paling Luar Sesuai Figma) --}}
  <x-card id="rekapitulasi-suara" class="p-6">
    <div x-data="{
            selectedKategori: @js($kategori),
            expandedCats: {},
            toggleCat(key) {
              this.expandedCats[key] = !this.expandedCats[key];
            },
            isExpanded(key) {
              return !!this.expandedCats[key];
            }
          }">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b-2 border-gray-100 pb-3">
      <h3 class="text-xl font-bold text-black">Rekapitulasi Suara</h3>
      @if (!empty($categories))
        <div class="flex flex-wrap gap-2">
          <button type="button"
                  @click="selectedKategori = 'semua'"
                  :class="selectedKategori === 'semua' ? 'bg-primary-1 text-white shadow-sm' : 'bg-white text-grey-deep border border-grey-1 hover:bg-gray-50'"
                  class="rounded-xl px-5 py-2 text-xs font-semibold transition-colors cursor-pointer">
            Semua kategori
          </button>
          @foreach (['peserta' => 'Peserta', 'wisata' => 'Tempat wisata', 'kaos' => 'Desain kaos'] as $key => $label)
            <button type="button"
                    @click="selectedKategori = '{{ $key }}'"
                    :class="selectedKategori === '{{ $key }}' ? 'bg-primary-1 text-white shadow-sm' : 'bg-white text-grey-deep border border-grey-1 hover:bg-gray-50'"
                    class="rounded-xl px-5 py-2 text-xs font-semibold transition-colors cursor-pointer">
              {{ $label }}
            </button>
          @endforeach
        </div>
      @endif
    </div>

    @if (empty($categories))
      <div class="mt-4 py-8">
        <x-empty-state
          icon="solar-chart-linear"
          title="Belum Ada Polling Aktif"
          message="Data rekapitulasi perolehan suara akan muncul di sini setelah ada pemungutan suara yang sedang berlangsung." />
      </div>
    @else
      <div class="mt-4 overflow-x-auto">
        <table class="w-full min-w-[850px] border-separate border-spacing-0 text-xs">
          {{-- Header Kolom Ringan (Teks Biru) --}}
          <thead>
            <tr class="text-xs font-bold text-primary-1 text-center">
              <th class="py-3 px-4 text-center w-px whitespace-nowrap">No.</th>
              <th class="py-3 px-4 text-center min-w-[240px]">Pilihan</th>
              <th class="py-3 px-4 text-center w-px whitespace-nowrap">Dosen</th>
              <th class="py-3 px-4 text-center w-px whitespace-nowrap">Tendik</th>
              <th class="py-3 px-4 text-center w-px whitespace-nowrap">Total suara</th>
              <th class="py-3 px-4 text-center min-w-[160px]">Proporsi</th>
            </tr>
          </thead>

          @foreach ($categories as $key => $cat)
            @php
              $totalOpts = $cat['options']->count();
            @endphp
            <tbody x-show="selectedKategori === 'semua' || selectedKategori === '{{ $key }}'" x-cloak>
              {{-- Banner Pembatas Kategori (Sub-judul Kategori: Bebas Hover) --}}
              <tr class="no-hover">
                <td colspan="6" class="pt-3 pb-1 !bg-transparent">
                  <div class="flex items-center justify-between rounded-xl bg-[#EAF2FF] px-4 py-2.5">
                    <span class="text-xs font-bold text-black">{{ $cat['label'] }}</span>
                    
                    {{-- Jika opsi lebih dari 5: Ada tombol toggle Lihat Semua / Tutup --}}
                    @if ($totalOpts > 5)
                      <button type="button"
                              @click="toggleCat('{{ $key }}')"
                              class="text-xs font-semibold text-primary-1 hover:underline cursor-pointer flex items-center gap-1">
                        <span x-text="isExpanded('{{ $key }}') ? 'Tutup' : 'Lihat Semua'"></span>
                        <x-solar-alt-arrow-down-linear class="h-3.5 w-3.5 transition-transform duration-200"
                                                       ::class="isExpanded('{{ $key }}') ? 'rotate-180' : ''" />
                      </button>
                    @else
                      <span></span>
                    @endif
                  </div>
                </td>
              </tr>

              {{-- Baris Pilihan: Default maks 5 baris, atau tampilkan semua bila expanded --}}
              @foreach ($cat['options'] as $idx => $opt)
                @php $isTopRank = ((int) ($opt['rank'] ?? 0)) === 1 && ($opt['total'] ?? 0) > 0; @endphp
                <tr class="border-b border-gray-100 transition-colors duration-150 hover:bg-[#F3F7FF] {{ $isTopRank ? 'bg-[#F9FBFF]' : '' }}"
                    @if ($idx >= 5)
                      x-show="isExpanded('{{ $key }}')"
                      x-cloak
                    @endif>
                  <td class="py-3.5 px-4 text-left font-semibold {{ $isTopRank ? 'text-primary-1' : 'text-grey-deep' }}">
                    {{ str_pad($opt['rank'] ?? $loop->iteration, 2, '0', STR_PAD_LEFT) }}
                  </td>
                  <td class="py-3.5 px-4 text-left font-semibold text-black">
                    <span>{{ $opt['name'] }}</span>
                  </td>
                  <td class="py-3.5 px-4 text-left font-medium text-black">{{ $opt['dosen_pct'] }}%</td>
                  <td class="py-3.5 px-4 text-left font-medium text-black">{{ $opt['tendik_pct'] }}%</td>
                  <td class="py-3.5 px-4 text-left font-bold text-black">{{ $opt['total'] }} suara</td>
                  <td class="py-3.5 px-4 text-left font-bold text-primary-1">{{ $opt['proporsi'] }}%</td>
                </tr>
              @endforeach
            </tbody>
          @endforeach
        </table>
      </div>
    @endif
    </div>
  </x-card>

  {{-- Aktivitas Terbaru & Pengelolaan Kaos Card dengan Border Stroke Biru Sesuai Desain Figma --}}
  <x-card id="aktivitas-terbaru" class="mt-4 p-6">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b-2 border-gray-100 pb-3">
      <div>
        <h3 class="text-xl font-bold text-black">Aktivitas Terbaru</h3>
        <p class="text-xs text-grey-deep mt-1">Data suara masuk dan rincian ukuran pakaian keluarga peserta.</p>
      </div>

      {{-- Tombol Aksi Unduh Data Kaos --}}
      <div class="flex flex-wrap items-center gap-2">
        @if ($hasActivePolling ?? false)
          <a href="{{ route('admin.polling.aktif.export-kaos') }}" data-turbo="false"
             class="inline-flex items-center gap-2 rounded-xl bg-primary-1 px-4 py-2.5 text-xs font-semibold text-white shadow-primary-glow hover:bg-primary-4 transition-all cursor-pointer">
            <x-solar-download-square-linear class="h-4 w-4" />
            <span>Unduh Data Ukuran Kaos (CSV)</span>
          </a>
        @else
          <button type="button" disabled
                  title="Belum ada polling aktif"
                  class="inline-flex items-center gap-2 rounded-xl bg-gray-200 px-4 py-2.5 text-xs font-semibold text-grey-2 cursor-not-allowed opacity-70">
            <x-solar-download-square-linear class="h-4 w-4" />
            <span>Unduh Data Ukuran Kaos (CSV)</span>
          </button>
        @endif
      </div>
    </div>

    <x-table-pagination :paginator="$activities" class="mt-4" />

    {{-- Tabel Aktivitas dengan Header Biru Gelap (bg-secondary-1) Sesuai Permintaan --}}
    <div class="mt-4 overflow-x-auto">
      <table class="w-full min-w-[1100px] border-separate border-spacing-y-2 text-xs">
        <thead>
          <tr class="bg-secondary-1 text-white text-xs font-bold tracking-wider text-center">
            <th class="rounded-l-sm py-3 px-3 text-center w-px whitespace-nowrap">NO.</th>
            <th class="py-3 px-4 text-center min-w-[180px]">DOSEN</th>
            <th class="py-3 px-4 text-center min-w-[200px]">EMAIL</th>
            <th class="py-3 px-3 text-center w-px whitespace-nowrap">PESERTA</th>
            <th class="py-3 px-3 text-center min-w-[180px]">TEMPAT WISATA</th>
            <th class="py-3 px-4 text-center min-w-[160px]">DESAIN KAOS</th>
            <th class="py-3 px-4 text-center w-px whitespace-nowrap">UKURAN</th>
            <th class="rounded-r-sm py-3 px-3 text-center w-px whitespace-nowrap">STATUS</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($activities as $a)
            <tr class="transition-colors duration-150 hover:bg-[#F3F7FF] bg-white">
              {{-- No. --}}
              <td class="border-b border-gray-100 py-3 px-3 text-left">
                <span class="inline-flex h-7 w-7 items-center justify-center rounded-xl border border-grey-1 bg-white text-xs font-semibold text-black shadow-xs">
                  {{ str_pad($activities->firstItem() + $loop->index, 2, '0', STR_PAD_LEFT) }}
                </span>
              </td>

              {{-- Dosen / Nama --}}
              <td class="border-b border-gray-100 py-3 px-4 font-semibold text-black text-left">
                {{ $a['name'] }}
              </td>

              {{-- Email --}}
              <td class="border-b border-gray-100 py-3 px-4 text-xs text-grey-deep text-left">
                {{ $a['email'] }}
              </td>

              {{-- Pilihan Peserta --}}
              <td class="border-b border-gray-100 py-3 px-3 text-left font-medium text-black">
                {{ $a['peserta'] }}
              </td>

              {{-- Pilihan Wisata --}}
              <td class="border-b border-gray-100 py-3 px-3 text-left font-medium text-black">
                {{ $a['wisata'] }}
              </td>

              {{-- Kolom Desain Kaos --}}
              <td class="border-b border-gray-100 py-3 px-4 text-left font-semibold text-primary-1">
                {{ $a['kaos'] }}
              </td>

              {{-- Kolom Ukuran (Badge Stroke + Kuantitas) --}}
              <td class="border-b border-gray-100 py-3 px-4 text-left">
                <div class="flex flex-wrap items-center justify-start gap-2">
                  @foreach ($a['kaos_items'] as $item)
                    <div class="inline-flex items-center gap-1.5 bg-transparent py-0.5">
                      <span class="inline-flex h-7 min-w-[28px] px-1.5 items-center justify-center rounded-xl border border-primary-1 text-xs font-bold text-primary-1 bg-white shadow-xs">
                        {{ $item['size'] }}
                      </span>
                      <span class="text-xs font-semibold text-black">
                        {{ $item['jumlah'] }}
                      </span>
                    </div>
                  @endforeach
                </div>
              </td>

              {{-- Status Pill --}}
              <td class="border-b border-gray-100 py-3 px-3 text-left">
                <span class="inline-flex h-7 w-24 items-center justify-center rounded-full bg-success-soft text-xs font-semibold text-success">
                  {{ $a['status'] }}
                </span>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" class="py-12 bg-white">
                <x-empty-state 
                  icon="solar-user-cross-linear"
                  title="Belum Ada Suara yang Masuk"
                  message="Belum ada civitas yang memberikan suara pada sesi polling ini. Rekapitulasi pilihan akan otomatis muncul begitu peserta mulai memilih." />
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </x-card>

  {{-- Modal Ringkasan Produksi Kaos untuk Vendor --}}
  <x-modal show="modalRekap" close="modalRekap = false" maxWidth="lg">
    <div class="p-6">
      <div class="flex items-center justify-between border-b border-grey-1 pb-3">
        <div>
          <h3 class="text-lg font-bold text-black">Ringkasan Total Ukuran Kaos</h3>
          <p class="text-xs text-grey-2">Total kebutuhan kaos per ukuran untuk vendor konveksi.</p>
        </div>
        <button type="button" @click="modalRekap = false" aria-label="Tutup" class="shrink-0 rounded-lg p-1.5 text-grey-2 hover:text-danger hover:bg-red-50 transition-colors cursor-pointer"><x-solar-close-circle-linear class="h-5 w-5" /></button>
      </div>

      <div class="mt-4">
        <table class="w-full text-xs border border-grey-1 rounded-xl overflow-hidden text-left">
          <thead>
            <tr class="bg-secondary-1 text-white text-left">
              <th class="py-2.5 px-4 text-left font-semibold">UKURAN KAOS</th>
              <th class="py-2.5 px-4 text-left font-semibold">JUMLAH (PCS)</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($rekapKaos as $size => $qty)
              <tr class="border-b border-gray-100 {{ $loop->even ? 'bg-gray-50' : 'bg-white' }}">
                <td class="py-2.5 px-4 font-bold text-primary-1 text-left">{{ $size }}</td>
                <td class="py-2.5 px-4 text-left font-semibold text-black">{{ $qty }} helai</td>
              </tr>
            @endforeach
            <tr class="bg-primary-3 font-bold text-primary-1">
              <td class="py-3 px-4 text-left">TOTAL KESELURUHAN</td>
              <td class="py-3 px-4 text-left text-sm">{{ $totalKaos }} helai</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="mt-5 flex justify-end gap-2">
        <a href="{{ route('admin.polling.aktif.export-kaos', ['type' => 'vendor']) }}"
           class="rounded-xl bg-primary-1 px-4 py-2 text-xs font-semibold text-white hover:bg-primary-4">
          Unduh Rekap Vendor (CSV)
        </a>
      </div>
    </div>
  </x-modal>

  {{-- Modal Konfirmasi & Publikasi Pengumuman Hasil Voting --}}
  <x-modal show="modalAnnounce" close="modalAnnounce = false" maxWidth="820px" overflow="overflow-visible">
    <div class="p-8">
      {{-- Header Modal --}}
      <div class="flex items-center justify-between border-b border-grey-1 pb-4">
        <div class="flex items-center gap-3">
          <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-primary-3/60 text-primary-1">
            <x-solar-cup-star-linear class="h-6 w-6" />
          </div>
          <div>
            <h2 class="text-xl font-bold text-primary-1">Umumkan Hasil Resmi Voting</h2>
            <p class="text-xs text-grey-deep mt-0.5">Tetapkan dan umumkan pemenang dari 3 kategori ke seluruh sivitas DTEDI.</p>
          </div>
        </div>
        <button type="button" @click="modalAnnounce = false" aria-label="Tutup" class="shrink-0 rounded-lg p-1.5 text-grey-2 hover:text-danger hover:bg-red-50 transition-colors cursor-pointer"><x-solar-close-circle-linear class="h-5 w-5" /></button>
      </div>

      {{-- Form Penetapan & Pengumuman Hasil Resmi --}}
      <form method="POST" action="{{ route('admin.polling.aktif.announce') }}" data-turbo="false" class="mt-5 space-y-5">
        @csrf

        @if (!empty($tieCategories))
          <x-alert type="info" class="items-start">
            <span>
              Hasil seri ditemukan pada kategori <strong>{{ implode(', ', $tieCategories) }}</strong>. Diskusikan terlebih dahulu lalu pilih 1 pemenang resmi per kategori sebelum mengumumkan hasil.
            </span>
          </x-alert>
        @else
          <x-alert type="info">
            <span>Setelah diumumkan, sesi polling akan ditutup dan hasil resmi dikirim ke seluruh sivitas.</span>
          </x-alert>
        @endif

        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-3">
          @foreach ([
            'peserta' => ['title' => 'Peserta',       'model' => 'peserta', 'field' => 'winner_peserta'],
            'wisata'  => ['title' => 'Tempat Wisata', 'model' => 'wisata',  'field' => 'winner_wisata_id'],
            'kaos'    => ['title' => 'Desain Kaos',   'model' => 'kaos',    'field' => 'winner_kaos_id'],
          ] as $cKey => $meta)
            @php
              $cand = $announceCandidates[$cKey] ?? ['options' => [], 'is_tie' => false, 'selected' => ''];
              $dropdownOpts = collect($cand['options'])->map(fn ($o) => [
                'value' => (string) $o['id'],
                'label' => '#' . $o['rank'] . ' ' . $o['name'] . ' (' . $o['votes'] . ' / ' . $o['percent'] . '%)',
              ])->values()->all();
            @endphp
            <x-card variant="info-box" class="p-4 flex flex-col gap-3">
              <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold text-black truncate">{{ $meta['title'] }}</span>
                @if ($cand['is_tie'])
                  <x-badge tone="danger">Seri</x-badge>
                @else
                  <x-badge tone="primary">Teratas</x-badge>
                @endif
              </div>

              <x-dropdown-select
                :name="$meta['field']"
                :value="$cand['selected'] ?? ''"
                :options="$dropdownOpts"
                placeholder="Pilih pemenang"
                variant="primary"
                class="w-full"
                @change="announceSel.{{ $meta['model'] }} = $event.detail"
              />
            </x-card>
          @endforeach
        </div>

        {{-- Tombol Aksi Batal & Konfirmasi --}}
        <div class="flex items-center justify-end gap-3 pt-4 border-t border-grey-1">
          <button type="button" @click="modalAnnounce = false"
                  class="btn-secondary h-10 px-5 text-xs font-semibold">
            Batal
          </button>

          <button type="submit"
                  :disabled="!canSubmitAnnounce"
                  :class="canSubmitAnnounce ? 'btn-gradient cursor-pointer' : 'rounded-xl bg-gray-200 text-grey-2 cursor-not-allowed opacity-70 inline-flex items-center gap-2'"
                  class="h-10 px-6 text-xs font-semibold">
            <x-solar-check-circle-bold class="h-4 w-4" />
            <span>Konfirmasi & Umumkan</span>
          </button>
        </div>
      </form>
    </div>
  </x-modal>

</div>
@endsection
