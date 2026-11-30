@extends('layouts.focus')

@section('title', 'Notifikasi Admin - Vonic')
@section('page_title', 'Notifikasi Admin')
@section('max_width', 'max-w-[1200px]')

@section('content')
<script>
function adminNotifPage() {
  return {
    loading: true,
    filter: 'semua',
    page: 1,
    perPage: 10,
    notifications: [],
    unreadCount: 0,
    selectedIds: [],
    confirmDeleteAll: false,
    init() {
      this.fetchAll();
    },
    async fetchAll() {
      this.loading = true;
      try {
        const res = await fetch('{{ route('admin.notifikasi.data') }}', {
          headers: { 'Accept': 'application/json' },
          credentials: 'same-origin'
        });
        if (res.ok) {
          const json = await res.json();
          if (json?.success) {
            const raw = json.data;
            this.notifications = Array.isArray(raw) ? raw : (Array.isArray(raw?.data) ? raw.data : []);
            this.unreadCount = Number(json.unread_count ?? this.notifications.filter(n => !n.read).length);
          }
        }
      } catch (e) {
        this.notifications = [];
        this.unreadCount = 0;
      } finally {
        this.loading = false;
      }
    },
    get filtered() {
      if (this.filter === 'unread') {
        return this.notifications.filter(n => !n.read);
      }
      return this.notifications;
    },
    get totalPages() {
      return Math.max(1, Math.ceil(this.filtered.length / this.perPage));
    },
    get paginated() {
      const start = (this.page - 1) * this.perPage;
      return this.filtered.slice(start, start + this.perPage);
    },
    get allOnPageSelected() {
      return this.paginated.length > 0 && this.paginated.every(n => this.selectedIds.includes(n.id));
    },
    toggleSelectAll() {
      const pageIds = this.paginated.map(n => n.id);
      if (this.allOnPageSelected) {
        this.selectedIds = this.selectedIds.filter(id => !pageIds.includes(id));
      } else {
        this.selectedIds = [...new Set([...this.selectedIds, ...pageIds])];
      }
    },
    toggleSelect(id) {
      if (this.selectedIds.includes(id)) {
        this.selectedIds = this.selectedIds.filter(i => i !== id);
      } else {
        this.selectedIds.push(id);
      }
    },
    setFilter(val) {
      this.filter = val;
      this.page = 1;
      this.selectedIds = [];
    },
    async openNotif(notif) {
      if (!notif.read) {
        notif.read = true;
        this.unreadCount = Math.max(0, this.unreadCount - 1);
        await fetch('/admin/notifikasi/' + notif.id + '/read', {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
          },
          credentials: 'same-origin'
        }).catch(() => {});
        window.dispatchEvent(new CustomEvent('vonic-admin-notif-updated'));
      }
    },
    async markAllAsRead() {
      this.notifications.forEach(n => n.read = true);
      this.unreadCount = 0;
      await fetch('{{ route('admin.notifikasi.read-all') }}', {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        credentials: 'same-origin'
      }).catch(() => {});
      window.dispatchEvent(new CustomEvent('vonic-admin-notif-updated'));
    },
    async deleteOne(notif) {
      this.notifications = this.notifications.filter(n => n.id !== notif.id);
      this.selectedIds = this.selectedIds.filter(id => id !== notif.id);
      this.unreadCount = this.notifications.filter(n => !n.read).length;
      if (this.page > this.totalPages) this.page = this.totalPages;
      await fetch('/admin/notifikasi/' + notif.id, {
        method: 'DELETE',
        headers: {
          'Accept': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        credentials: 'same-origin'
      }).catch(() => {});
      window.dispatchEvent(new CustomEvent('vonic-admin-notif-updated'));
    },
    async deleteSelected() {
      if (this.selectedIds.length === 0) return;
      const ids = [...this.selectedIds];
      this.notifications = this.notifications.filter(n => !ids.includes(n.id));
      this.selectedIds = [];
      this.unreadCount = this.notifications.filter(n => !n.read).length;
      if (this.page > this.totalPages) this.page = this.totalPages;
      await fetch('{{ route('admin.notifikasi.bulk-delete') }}', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        credentials: 'same-origin',
        body: JSON.stringify({ ids })
      }).catch(() => {});
      window.dispatchEvent(new CustomEvent('vonic-admin-notif-updated'));
    },
    async deleteAll() {
      this.confirmDeleteAll = false;
      this.notifications = [];
      this.selectedIds = [];
      this.unreadCount = 0;
      this.page = 1;
      await fetch('{{ route('admin.notifikasi.destroy-all') }}', {
        method: 'DELETE',
        headers: {
          'Accept': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        credentials: 'same-origin'
      }).catch(() => {});
      window.dispatchEvent(new CustomEvent('vonic-admin-notif-updated'));
    }
  };
}
</script>

<div class="space-y-5" x-data="adminNotifPage()">

  {{-- Top Bar --}}
  <div class="space-y-3">
    <div>
      <a href="{{ route('admin.dashboard') }}" class="btn-secondary inline-flex h-10 px-4 text-xs font-semibold">
        <x-solar-alt-arrow-left-linear class="h-4 w-4" />
        <span>Kembali</span>
      </a>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h1 class="text-xl sm:text-2xl font-bold text-black">Notifikasi Admin</h1>
        <p class="text-xs text-grey-deep mt-0.5"
           x-text="unreadCount > 0 ? unreadCount + ' notifikasi admin belum dibaca' : 'Semua notifikasi admin sudah dibaca'"></p>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <button type="button"
                @click="markAllAsRead()"
                :disabled="unreadCount === 0"
                class="btn-secondary h-10 px-4 text-xs font-semibold disabled:opacity-40 cursor-pointer">
          <x-solar-check-circle-linear class="h-4 w-4" />
          <span>Tandai semua dibaca</span>
        </button>

        <button type="button"
                @click="selectedIds.length === notifications.length ? (confirmDeleteAll = true) : deleteSelected()"
                :disabled="selectedIds.length === 0"
                class="btn-danger h-10 px-4 text-xs font-semibold disabled:opacity-40 cursor-pointer">
          <x-solar-trash-bin-trash-linear class="h-4 w-4" />
          <span x-text="selectedIds.length > 0 ? 'Hapus (' + selectedIds.length + ')' : 'Hapus'"></span>
        </button>
      </div>
    </div>
  </div>

  {{-- Filter Tabs --}}
  <div class="flex items-center gap-2">
    <button type="button"
            @click="setFilter('semua')"
            :class="filter === 'semua' ? 'bg-primary-1 text-white' : 'bg-white text-grey-deep border border-grey-1 hover:border-primary-1'"
            class="rounded-full px-4 py-1.5 text-xs font-semibold transition-colors cursor-pointer">
      Semua (<span x-text="notifications.length"></span>)
    </button>
    <button type="button"
            @click="setFilter('unread')"
            :class="filter === 'unread' ? 'bg-primary-1 text-white' : 'bg-white text-grey-deep border border-grey-1 hover:border-primary-1'"
            class="rounded-full px-4 py-1.5 text-xs font-semibold transition-colors cursor-pointer">
      Belum Dibaca (<span x-text="unreadCount"></span>)
    </button>
  </div>

  {{-- Tabel Sistem Notifikasi Admin (Simple ala Gmail) --}}
  <x-card class="p-6 shadow-sm">
    <div x-show="loading" class="py-12 text-center text-xs text-grey-2">
      Memuat tabel notifikasi admin...
    </div>

    <div x-show="!loading && filtered.length === 0" x-cloak class="py-12 text-center">
      <x-solar-bell-linear class="mx-auto h-10 w-10 text-grey-2 mb-3 opacity-60" />
      <p class="text-sm font-bold text-black">Belum ada notifikasi admin</p>
      <p class="text-xs text-grey-deep mt-1"
         x-text="filter === 'unread' ? 'Tidak ada notifikasi admin yang belum dibaca.' : 'Notifikasi aktivitas voting dan sistem admin akan tampil di sini.'"></p>
    </div>

    <div x-show="!loading && filtered.length > 0" x-cloak class="overflow-x-auto">
      <table class="w-full min-w-[680px] border-separate border-spacing-y-2 text-xs">
        <thead>
          <tr class="bg-secondary-1 text-white text-xs font-bold tracking-wider">
            <th class="rounded-l-sm py-3 px-3 w-10 text-center">
              <input type="checkbox"
                     class="size-4 cursor-pointer accent-white"
                     :checked="allOnPageSelected"
                     @change="toggleSelectAll()"
                     aria-label="Pilih semua notifikasi di halaman ini">
            </th>
            <th class="py-3 px-3 w-12 text-center">NO.</th>
            <th class="py-3 px-4 text-left">NOTIFIKASI</th>
            <th class="rounded-r-sm py-3 px-4 text-center whitespace-nowrap w-40">WAKTU</th>
          </tr>
        </thead>
        <tbody>
          <template x-for="(notif, idx) in paginated" :key="notif.id">
            <tr class="transition-colors duration-150 hover:bg-[#F3F7FF] cursor-pointer"
                :class="notif.read ? 'bg-white opacity-80' : 'bg-primary-3/20'"
                @click="openNotif(notif)">
              <td class="border-b border-gray-100 py-3.5 px-3 text-center" @click.stop>
                <input type="checkbox"
                       class="size-4 cursor-pointer accent-[#196BEF]"
                       :checked="selectedIds.includes(notif.id)"
                       @change="toggleSelect(notif.id)"
                       aria-label="Pilih notifikasi">
              </td>
              <td class="border-b border-gray-100 py-3.5 px-3 text-center">
                <span class="inline-flex h-7 w-7 items-center justify-center rounded-xl border border-grey-1 bg-white text-xs font-semibold text-black shadow-xs"
                      x-text="String((page - 1) * perPage + idx + 1).padStart(2, '0')"></span>
              </td>
              <td class="border-b border-gray-100 py-3.5 px-4">
                <div class="flex items-start gap-2.5">
                  <span x-show="!notif.read" class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-primary-1"></span>
                  <div class="min-w-0">
                    <p class="text-xs text-black" :class="notif.read ? 'font-semibold' : 'font-bold'" x-text="notif.title"></p>
                    <p class="text-xs text-grey-deep mt-0.5 leading-relaxed" x-text="notif.message"></p>
                  </div>
                </div>
              </td>
              <td class="border-b border-gray-100 py-3.5 px-4 text-center whitespace-nowrap text-grey-2"
                  x-text="notif.created_at || notif.time || '—'"></td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>

    {{-- Pagination --}}
    <div x-show="!loading && totalPages > 1" x-cloak
         class="mt-4 pt-4 border-t border-gray-100 flex items-center justify-between gap-3">
      <span class="text-xs text-grey-deep"
            x-text="'Halaman ' + page + ' dari ' + totalPages"></span>
      <div class="flex items-center gap-2">
        <button type="button"
                @click="if (page > 1) page--"
                :disabled="page <= 1"
                class="btn-secondary h-9 px-3 text-xs font-semibold disabled:opacity-40 cursor-pointer">
          <x-solar-alt-arrow-left-linear class="h-4 w-4" />
          <span>Sebelumnya</span>
        </button>
        <button type="button"
                @click="if (page < totalPages) page++"
                :disabled="page >= totalPages"
                class="btn-secondary h-9 px-3 text-xs font-semibold disabled:opacity-40 cursor-pointer">
          <span>Berikutnya</span>
          <x-solar-alt-arrow-right-linear class="h-4 w-4" />
        </button>
      </div>
    </div>
  </x-card>

  {{-- Modal Konfirmasi Hapus Semua --}}
  <div x-show="confirmDeleteAll" x-cloak
       class="fixed inset-0 z-50 flex items-center justify-center p-4"
       style="background-color: rgba(0,0,0,0.22); backdrop-filter: blur(3px);"
       @keydown.escape.window="confirmDeleteAll = false">
    <div class="w-full max-w-[380px] rounded-2xl bg-white p-6 text-center shadow-2xl" @click.outside="confirmDeleteAll = false">
      <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-rose-50 border border-danger/20">
        <x-solar-trash-bin-trash-linear class="h-6 w-6 text-danger" />
      </div>
      <h3 class="text-sm font-bold text-black">Hapus Semua Notifikasi?</h3>
      <p class="mt-1.5 text-xs text-grey-deep leading-relaxed">
        Seluruh riwayat notifikasi admin akan dihapus permanen dan tidak dapat dikembalikan.
      </p>
      <div class="mt-5 flex justify-center gap-2">
        <button type="button" @click="confirmDeleteAll = false" class="btn-secondary h-9 px-4 text-xs font-semibold">Batal</button>
        <button type="button" @click="deleteAll()" class="btn-danger h-9 px-5 text-xs font-semibold">Ya, Hapus Semua</button>
      </div>
    </div>
  </div>
</div>
@endsection
