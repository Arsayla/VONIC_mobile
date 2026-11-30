@props([
  'value' => '',
  'placeholder' => 'DD/MM/YYYY',
])

<div x-data="{
       open: false,
       val: @js($value ?: ''),
       typed: '',
       viewYear: new Date().getFullYear(),
       viewMonth: new Date().getMonth(),
       monthNames: ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'],
       dayNames: ['Min','Sen','Sel','Rab','Kam','Jum','Sab'],
       init() {
         this.syncFromVal(this.val);
         this.$watch('val', (v) => this.syncFromVal(v));
       },
       syncFromVal(v) {
         if (v && /^\d{4}-\d{2}-\d{2}$/.test(v)) {
           const [y, m, d] = v.split('-').map(Number);
           this.viewYear = y;
           this.viewMonth = m - 1;
           this.typed = String(d).padStart(2, '0') + '/' + String(m).padStart(2, '0') + '/' + y;
         } else if (!v) {
           this.typed = '';
         }
       },
       onTypeInput(e) {
         const raw = e.target.value.trim();
         this.typed = e.target.value;
         let iso = null;
         const dmy = raw.match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/);
         const ymd = raw.match(/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})$/);
         if (dmy) {
           const d = Number(dmy[1]), m = Number(dmy[2]), y = Number(dmy[3]);
           if (m >= 1 && m <= 12 && d >= 1 && d <= 31) {
             iso = y + '-' + String(m).padStart(2, '0') + '-' + String(d).padStart(2, '0');
           }
         } else if (ymd) {
           const y = Number(ymd[1]), m = Number(ymd[2]), d = Number(ymd[3]);
           if (m >= 1 && m <= 12 && d >= 1 && d <= 31) {
             iso = y + '-' + String(m).padStart(2, '0') + '-' + String(d).padStart(2, '0');
           }
         }
         if (iso) {
           const test = new Date(iso + 'T00:00:00');
           if (!isNaN(test.getTime())) {
             this.val = iso;
           }
         }
       },
       get calendarDays() {
         const firstDay = new Date(this.viewYear, this.viewMonth, 1).getDay();
         const daysInMonth = new Date(this.viewYear, this.viewMonth + 1, 0).getDate();
         const cells = [];
         for (let i = 0; i < firstDay; i++) cells.push(null);
         for (let d = 1; d <= daysInMonth; d++) cells.push(d);
         return cells;
       },
       prevMonth() {
         if (this.viewMonth === 0) { this.viewMonth = 11; this.viewYear--; }
         else { this.viewMonth--; }
       },
       nextMonth() {
         if (this.viewMonth === 11) { this.viewMonth = 0; this.viewYear++; }
         else { this.viewMonth++; }
       },
       isSelected(day) {
         if (!day || !this.val) return false;
         const iso = this.viewYear + '-' + String(this.viewMonth + 1).padStart(2, '0') + '-' + String(day).padStart(2, '0');
         return this.val === iso;
       },
       isToday(day) {
         if (!day) return false;
         const now = new Date();
         return now.getFullYear() === this.viewYear && now.getMonth() === this.viewMonth && now.getDate() === day;
       },
       selectDay(day) {
         if (!day) return;
         this.val = this.viewYear + '-' + String(this.viewMonth + 1).padStart(2, '0') + '-' + String(day).padStart(2, '0');
         this.open = false;
       },
       selectToday() {
         const now = new Date();
         this.viewYear = now.getFullYear();
         this.viewMonth = now.getMonth();
         this.selectDay(now.getDate());
       }
     }"
     x-modelable="val"
     @click.outside="open = false"
     @keydown.escape.window="open = false"
     {{ $attributes->whereDoesntStartWith('class') }}
     class="relative w-full {{ $attributes->get('class') }}">

  {{-- Input Langsung + Trigger Kalender (ala Google Calendar) --}}
  <div class="flex h-10 w-full items-center rounded-xl border bg-white px-3 shadow-xs transition-all focus-within:border-primary-1 focus-within:ring-2 focus-within:ring-primary-1/15"
       :class="open ? 'border-primary-1 ring-2 ring-primary-1/15' : 'border-grey-1'">
    <button type="button" @click="open = !open" class="mr-2 shrink-0 text-primary-1 cursor-pointer" title="Buka kalender">
      <x-solar-calendar-linear class="h-4 w-4" />
    </button>
    <input type="text"
           x-model="typed"
           @focus="open = true"
           @input="onTypeInput($event)"
           placeholder="{{ $placeholder }}"
           maxlength="10"
           class="w-full bg-transparent text-xs font-semibold text-black placeholder:text-grey-2 placeholder:font-normal focus:outline-none">
    <button type="button" @click="open = !open" class="ml-1 shrink-0 text-grey-2 cursor-pointer" aria-label="Toggle kalender">
      <x-solar-alt-arrow-down-linear class="h-3.5 w-3.5 transition-transform duration-200" ::class="open ? 'rotate-180 text-primary-1' : ''" />
    </button>
  </div>

  {{-- Dropdown Kalender --}}
  <div x-show="open" x-cloak
       x-transition:enter="transition ease-out duration-150"
       x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
       x-transition:enter-end="opacity-100 translate-y-0 scale-100"
       x-transition:leave="transition ease-in duration-100"
       x-transition:leave-start="opacity-100 translate-y-0 scale-100"
       x-transition:leave-end="opacity-0 -translate-y-1 scale-95"
       class="absolute left-0 top-full z-50 mt-1.5 w-72 rounded-xl border border-grey-1 bg-white p-3 shadow-xl">

    <div class="mb-2.5 flex items-center justify-between">
      <button type="button" @click="prevMonth()"
              class="flex h-7 w-7 items-center justify-center rounded-lg border border-grey-1 text-grey-deep hover:border-primary-1 hover:text-primary-1 cursor-pointer">
        <x-solar-alt-arrow-left-linear class="h-3.5 w-3.5" />
      </button>
      <span class="text-xs font-bold text-black" x-text="monthNames[viewMonth] + ' ' + viewYear"></span>
      <button type="button" @click="nextMonth()"
              class="flex h-7 w-7 items-center justify-center rounded-lg border border-grey-1 text-grey-deep hover:border-primary-1 hover:text-primary-1 cursor-pointer">
        <x-solar-alt-arrow-right-linear class="h-3.5 w-3.5" />
      </button>
    </div>

    <div class="grid grid-cols-7 gap-1 text-center mb-1">
      <template x-for="d in dayNames" :key="d">
        <span class="text-[10px] font-bold text-grey-2 py-1" x-text="d"></span>
      </template>
    </div>

    <div class="grid grid-cols-7 gap-1 text-center">
      <template x-for="(day, idx) in calendarDays" :key="idx">
        <div>
          <template x-if="day !== null">
            <button type="button"
                    @click="selectDay(day)"
                    class="flex h-8 w-8 mx-auto items-center justify-center rounded-lg text-xs transition-colors cursor-pointer"
                    :class="isSelected(day)
                      ? 'bg-primary-1 text-white font-bold shadow-xs'
                      : (isToday(day) ? 'border border-primary-1 text-primary-1 font-bold hover:bg-primary-3/30' : 'text-black hover:bg-primary-3/40')">
              <span x-text="day"></span>
            </button>
          </template>
        </div>
      </template>
    </div>

    <div class="mt-2.5 flex items-center justify-between border-t border-gray-100 pt-2">
      <button type="button" @click="selectToday()" class="text-[11px] font-semibold text-primary-1 hover:underline cursor-pointer">
        Hari Ini
      </button>
      <button type="button" @click="val = ''; open = false" class="text-[11px] font-semibold text-grey-2 hover:text-danger cursor-pointer">
        Hapus
      </button>
    </div>
  </div>
</div>
