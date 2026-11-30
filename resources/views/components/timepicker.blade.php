@props([
  'value' => '00:00',
  'placeholder' => 'HH:MM',
])

<div x-data="{
       open: false,
       val: @js($value ?: '00:00'),
       typed: @js($value ?: '00:00'),
       presets: (() => {
         const list = [];
         for (let h = 0; h < 24; h++) {
           const hh = String(h).padStart(2, '0');
           list.push(hh + ':00', hh + ':30');
         }
         return list;
       })(),
       init() {
         this.$watch('val', (v) => {
           if (v && /^([01]\d|2[0-3]):([0-5]\d)$/.test(v)) {
             this.typed = v;
           }
         });
       },
       onTypeInput(e) {
         this.typed = e.target.value;
         const v = e.target.value.trim();
         if (/^([01]?\d|2[0-3]):([0-5]\d)$/.test(v)) {
           const [h, m] = v.split(':');
           this.val = String(h).padStart(2, '0') + ':' + m;
         }
       },
       onBlur() {
         if (/^([01]?\d|2[0-3]):([0-5]\d)$/.test(this.typed.trim())) {
           const [h, m] = this.typed.trim().split(':');
           this.val = String(h).padStart(2, '0') + ':' + m;
           this.typed = this.val;
         } else {
           this.typed = this.val || '08:00';
         }
       },
       pickTime(t) {
         this.val = t;
         this.typed = t;
         this.open = false;
       }
     }"
     x-modelable="val"
     @click.outside="open = false"
     @keydown.escape.window="open = false"
     {{ $attributes->whereDoesntStartWith('class') }}
     class="relative w-full {{ $attributes->get('class') }}">

  {{-- Input Langsung + Dropdown Waktu (ala Google Calendar, 24 Jam) --}}
  <div class="flex h-10 w-full items-center rounded-xl border bg-white px-3 shadow-xs transition-all focus-within:border-primary-1 focus-within:ring-2 focus-within:ring-primary-1/15"
       :class="open ? 'border-primary-1 ring-2 ring-primary-1/15' : 'border-grey-1'">
    <button type="button" @click="open = !open" class="mr-2 shrink-0 text-primary-1 cursor-pointer" title="Pilih jam">
      <x-solar-clock-circle-linear class="h-4 w-4" />
    </button>
    <input type="text"
           x-model="typed"
           @focus="open = true"
           @input="onTypeInput($event)"
           @blur="onBlur()"
           maxlength="5"
           placeholder="{{ $placeholder }}"
           class="w-full bg-transparent text-xs font-semibold text-black placeholder:text-grey-2 placeholder:font-normal focus:outline-none">
    <span class="ml-1 shrink-0 text-[11px] font-medium text-grey-2">WIB</span>
  </div>

  {{-- Dropdown List Jam ala Google Calendar (00:00 - 23:30, bisa ketik menit bebas) --}}
  <div x-show="open" x-cloak
       x-transition:enter="transition ease-out duration-150"
       x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
       x-transition:enter-end="opacity-100 translate-y-0 scale-100"
       x-transition:leave="transition ease-in duration-100"
       x-transition:leave-start="opacity-100 translate-y-0 scale-100"
       x-transition:leave-end="opacity-0 -translate-y-1 scale-95"
       class="absolute left-0 top-full z-50 mt-1.5 w-full min-w-[150px] max-h-52 overflow-y-auto rounded-xl border border-grey-1 bg-white p-1.5 shadow-xl">
    <template x-for="t in presets" :key="t">
      <button type="button"
              @click="pickTime(t)"
              class="flex w-full items-center justify-between rounded-lg px-3 py-1.5 text-xs transition-colors cursor-pointer"
              :class="val === t ? 'bg-primary-1 text-white font-bold' : 'text-black hover:bg-primary-3/40'">
        <span x-text="t"></span>
        <span class="text-[10px]" :class="val === t ? 'text-white/80' : 'text-grey-2'">WIB</span>
      </button>
    </template>
  </div>
</div>
