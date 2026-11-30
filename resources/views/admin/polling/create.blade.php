@extends('layouts.focus')

@section('title', 'Form Pembuatan Polling')
@section('page_title', 'Form Pembuatan Polling')
@section('max_width', 'max-w-[1400px]')

@section('content')
@php
  $input  = 'w-full rounded-xl bg-white px-4 py-2.5 text-xs text-black border border-grey-1 shadow-xs placeholder:text-grey-2 focus:outline-none focus:border-primary-1';
  $label  = 'block text-xs font-semibold text-black mb-1.5';
@endphp



<script>
  const registerPollForm = () => {
    if (typeof Alpine === 'undefined') return;
    Alpine.data('pollForm', () => ({
      step: 1,
      uid: 100,
      errors: [],
      action: 'draft',
      dirty: false,
      leaving: false,
      submitting: false,
      modal: null,
      customSizeInput: '',
      allSizes: ['XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL'],

      indonesiaProvinces: [
        'Aceh', 'Sumatera Utara', 'Sumatera Barat', 'Riau', 'Kepulauan Riau', 'Jambi', 'Sumatera Selatan', 'Kepulauan Bangka Belitung', 'Bengkulu', 'Lampung',
        'DKI Jakarta', 'Jawa Barat', 'Banten', 'Jawa Tengah', 'DI Yogyakarta', 'Jawa Timur',
        'Bali', 'Nusa Tenggara Barat', 'Nusa Tenggara Timur',
        'Kalimantan Barat', 'Kalimantan Tengah', 'Kalimantan Selatan', 'Kalimantan Timur', 'Kalimantan Utara',
        'Sulawesi Utara', 'Gorontalo', 'Sulawesi Tengah', 'Sulawesi Barat', 'Sulawesi Selatan', 'Sulawesi Tenggara',
        'Maluku', 'Maluku Utara',
        'Papua', 'Papua Barat', 'Papua Selatan', 'Papua Tengah', 'Papua Pegunungan', 'Papua Barat Daya'
      ],

      wisataCategories: [
        { value: '__custom__', label: '+ Tambahkan kategori lainnya' },
        { value: 'Wisata Pantai & Bahari', label: 'Wisata Pantai & Bahari' },
        { value: 'Wisata Pegunungan & Dataran Tinggi', label: 'Wisata Pegunungan & Dataran Tinggi' },
        { value: 'Wisata Air Terjun (Curug)', label: 'Wisata Air Terjun (Curug)' },
        { value: 'Taman Hiburan (Theme Park)', label: 'Taman Hiburan (Theme Park)' },
        { value: 'Wisata Air (Waterpark)', label: 'Wisata Air (Waterpark)' },
        { value: 'Wisata Sejarah & Cagar Budaya', label: 'Wisata Sejarah & Cagar Budaya' },
        { value: 'Wisata Kuliner', label: 'Wisata Kuliner' },
        { value: 'Wisata Belanja (Shopping Tourism)', label: 'Wisata Belanja (Shopping Tourism)' },
        { value: 'Wisata Desa Adat', label: 'Wisata Desa Adat' },
        { value: 'Wisata Edukasi & Museum', label: 'Wisata Edukasi & Museum' },
        { value: 'Wisata Satwa & Konservasi', label: 'Wisata Satwa & Konservasi' },
        { value: 'Wisata Agro (Agrowisata)', label: 'Wisata Agro (Agrowisata)' },
        { value: 'Wisata Petualangan (Adventure)', label: 'Wisata Petualangan (Adventure)' },
        { value: 'Wisata Religi', label: 'Wisata Religi' },
        { value: 'Wisata Kebugaran (Wellness Tourism)', label: 'Wisata Kebugaran (Wellness Tourism)' }
      ],
      
      selectWisataCategory(opt, catVal) {
        if (catVal === '__custom__') {
          opt.isCustom = true;
          opt.label = '';
          opt.openDropdown = false;
        } else {
          opt.isCustom = false;
          opt.label = catVal;
          opt.openDropdown = false;
        }
      },

      fileError: '',

      // Kondisi Awal Bersih & Netral (atau terisi dari Draft jika sedang edit draft)
      form: @if(!empty($draftData)) @js($draftData) @else {
        identity: {
          title: '',
          description: '',
          start: { time: '00:00', date: '' },
          end:   { time: '00:00', date: '' },
        },
        peserta: {
          question: '',
          description: '',
          options: [
            { uid: 1, label: '' }
          ]
        },
        wisata: {
          question: '',
          description: '',
          options: [
            {
              uid: 2,
              name: '',
              label: '',
              isCustom: false,
              openDropdown: false,
              openProvinsiDropdown: false,
              lokasi: '',
              provinsi: '',
              jarak: '',
              lama: '',
              biaya: '',
              rating: '',
              dikunjungi: 0,
              benefits: [],
              benefitInput: '',
              description: '',
              tags: [],
              tagInput: '',
              photos: [
                { preview: '' },
                { preview: '' },
                { preview: '' }
              ]
            }
          ],
        },
        kaos: {
          question: '',
          description: '',
          chart_mode: 'image',
          chart_image_preview: '',
          allow_custom_user_size: false,
          sizes: [],
          chart: {},
          options: [
            {
              uid: 3,
              name: '',
              photos: [
                { preview: '' },
                { preview: '' },
                { preview: '' }
              ]
            }
          ],
        },
      } @endif,

      init() {
        window.__pollFormScope = this.form;
        this.$watch('form', () => { this.dirty = true }, { deep: true });
        window.addEventListener('beforeunload', (e) => {
          if (this.dirty && !this.leaving) { e.preventDefault(); e.returnValue = ''; }
        });
      },

      payload() {
        return JSON.stringify(this.form, (k, v) => (k === 'preview' || k === 'tagInput' || k === 'benefitInput' || k === 'chart_image_preview') ? undefined : v);
      },

      // Dinamis Opsi Peserta (maks 5 opsi)
      addPeserta() {
        if (this.form.peserta.options.length >= 5) return;
        this.form.peserta.options.push({ uid: ++this.uid, label: '' });
      },
      removePeserta(i) {
        if (this.form.peserta.options.length > 1) {
          this.form.peserta.options.splice(i, 1);
        } else {
          this.form.peserta.options[0].label = '';
        }
      },

      // Wisata Dinamis
      addWisata() {
        this.form.wisata.options.push({
          uid: ++this.uid,
          name: '',
          label: '',
          isCustom: false,
          openDropdown: false,
          openProvinsiDropdown: false,
          lokasi: '',
          provinsi: '',
          jarak: '',
          lama: '',
          biaya: '',
          rating: '',
          dikunjungi: 0,
          benefits: [],
          benefitInput: '',
          description: '',
          tags: [],
          tagInput: '',
          photos: [
            { preview: '' },
            { preview: '' },
            { preview: '' }
          ]
        });
      },
      removeWisata(i) {
        if (this.form.wisata.options.length > 1) {
          this.form.wisata.options.splice(i, 1);
        } else {
          const opt = this.form.wisata.options[0];
          opt.name = ''; opt.label = ''; opt.lokasi = ''; opt.provinsi = '';
          opt.jarak = ''; opt.lama = ''; opt.biaya = ''; opt.benefits = [];
          opt.description = ''; opt.tags = [];
          opt.photos = [{ preview: '' }, { preview: '' }, { preview: '' }];
        }
      },
      addTag(o) {
        const t = o.tagInput ? o.tagInput.trim().replace(/^#/, '') : '';
        if (t && !o.tags.includes(t)) o.tags.push(t);
        o.tagInput = '';
      },
      addBenefit(o) {
        const b = o.benefitInput ? o.benefitInput.trim().slice(0, 50) : '';
        if (b && o.benefits.length < 10 && !o.benefits.includes(b)) o.benefits.push(b);
        o.benefitInput = '';
      },
      removeBenefit(o, idx) {
        o.benefits.splice(idx, 1);
      },

      validateImageFile(e, contextLabel = 'Gambar') {
        const f = e.target.files[0];
        if (!f) return null;
        this.fileError = '';
        const maxBytes = 2 * 1024 * 1024;
        if (f.size > maxBytes) {
          const mb = (f.size / (1024 * 1024)).toFixed(2);
          this.fileError = contextLabel + ': Ukuran file "' + f.name + '" (' + mb + ' MB) melebihi batas maksimal 2 MB.';
          e.target.value = '';
          return null;
        }
        if (!/^image\/(jpeg|jpg|png|webp)$/i.test(f.type) || !/\.(jpe?g|png|webp)$/i.test(f.name)) {
          this.fileError = contextLabel + ': Format file "' + f.name + '" tidak valid. Wajib menggunakan JPG, JPEG, PNG, atau WEBP.';
          e.target.value = '';
          return null;
        }
        return f;
      },

      // Foto Wisata (Maks 3 per destinasi, maks 2MB)
      pickWisataPhoto(o, pIdx, e) {
        const idx = this.form.wisata.options.indexOf(o) + 1;
        const f = this.validateImageFile(e, 'Foto Tempat Wisata (Opsi ' + idx + ', Slot ' + (pIdx + 1) + ')');
        if (f) {
          o.photos[pIdx].preview = URL.createObjectURL(f);
        } else {
          o.photos[pIdx].preview = '';
        }
      },
      removeWisataPhoto(o, pIdx) {
        o.photos[pIdx].preview = '';
        if (Array.isArray(o.existing_photos)) o.existing_photos[pIdx] = '';
      },

      // Kaos Dinamis & Foto (Maks 3 per desain)
      get activeSizes() { return this.allSizes.filter(s => this.form.kaos.sizes.includes(s)) },
      toggleSize(s) {
        const a = this.form.kaos.sizes;
        this.form.kaos.sizes = a.includes(s) ? a.filter(x => x !== s) : [...a, s];
      },
      addCustomSize() {
        const val = this.customSizeInput.trim().toUpperCase();
        if (val && !this.allSizes.includes(val)) {
          this.allSizes.push(val);
          this.form.kaos.sizes.push(val);
          this.form.kaos.chart[val] = { chest: '', length: '' };
        }
        this.customSizeInput = '';
      },
      addKaos() {
        this.form.kaos.options.push({
          uid: ++this.uid,
          name: '',
          photos: [
            { preview: '' },
            { preview: '' },
            { preview: '' }
          ]
        });
      },
      removeKaos(i) {
        if (this.form.kaos.options.length > 1) {
          this.form.kaos.options.splice(i, 1);
        } else {
          this.form.kaos.options[0].name = '';
          this.form.kaos.options[0].photos = [{ preview: '' }, { preview: '' }, { preview: '' }];
        }
      },
      pickKaosPhoto(o, pIdx, e) {
        const idx = this.form.kaos.options.indexOf(o) + 1;
        const f = this.validateImageFile(e, 'Foto Desain Kaos (Opsi ' + idx + ', Slot ' + (pIdx + 1) + ')');
        if (f) {
          o.photos[pIdx].preview = URL.createObjectURL(f);
        } else {
          o.photos[pIdx].preview = '';
        }
      },
      removeKaosPhoto(o, pIdx) {
        o.photos[pIdx].preview = '';
        if (Array.isArray(o.existing_photos)) o.existing_photos[pIdx] = '';
      },
      pickChartImage(e) {
        const f = this.validateImageFile(e, 'Gambar Size Chart');
        if (f) {
          this.form.kaos.chart_image_preview = URL.createObjectURL(f);
        } else {
          this.form.kaos.chart_image_preview = '';
        }
      },
      removeChartImage() {
        this.form.kaos.chart_image_preview = '';
        this.form.kaos.chart_image = '';
      },

      // Validasi Form (Semua field wajib kecuali deskripsi yang opsional)
      validate(mode) {
        const f = this.form, e = [];
        if (this.fileError) {
          e.push({ step: 2, msg: this.fileError });
        }
        if (!f.identity.title.trim()) e.push({ step: 1, msg: 'Judul kegiatan voting wajib diisi.' });
        else if (f.identity.title.trim().length > 100) e.push({ step: 1, msg: 'Judul kegiatan maksimal 100 karakter.' });
        if ((f.identity.description || '').length > 300) e.push({ step: 1, msg: 'Deskripsi kegiatan maksimal 300 karakter.' });

        if (f.identity.start.date && f.identity.end.date) {
          const startStr = f.identity.start.date + 'T' + (f.identity.start.time || '00:00') + ':00+07:00';
          const endStr   = f.identity.end.date + 'T' + (f.identity.end.time || '00:00') + ':00+07:00';
          const startDt  = new Date(startStr);
          const endDt    = new Date(endStr);
          if (isNaN(startDt.getTime()) || isNaN(endDt.getTime())) {
            e.push({ step: 1, msg: 'Format tanggal atau waktu mulai/selesai tidak valid.' });
          } else if (endDt.getTime() <= startDt.getTime()) {
            e.push({ step: 1, msg: 'Waktu selesai polling harus lebih lambat dari waktu mulai polling.' });
          }
        }

        if (mode === 'draft') return e;

        // Validasi strict waktu mulai & selesai saat Post Polling (harus > waktu saat ini)
        if (!f.identity.start.date || !f.identity.end.date) {
          e.push({ step: 1, msg: 'Tanggal mulai dan tanggal selesai voting wajib ditentukan.' });
        } else {
          const startTime = f.identity.start.time || '00:00';
          const endTime   = f.identity.end.time || '00:00';
          const startDt   = new Date(f.identity.start.date + 'T' + startTime + ':00+07:00');
          const endDt     = new Date(f.identity.end.date + 'T' + endTime + ':00+07:00');
          const nowMs     = Date.now();
          if (!isNaN(startDt.getTime()) && startDt.getTime() <= nowMs) {
            e.push({ step: 1, msg: 'Waktu mulai polling (' + f.identity.start.date + ' ' + startTime + ' WIB) sudah terlewat atau sama dengan waktu saat ini.' });
          }
          if (!isNaN(endDt.getTime()) && endDt.getTime() <= nowMs) {
            e.push({ step: 1, msg: 'Waktu selesai polling (' + f.identity.end.date + ' ' + endTime + ' WIB) sudah terlewat atau sama dengan waktu saat ini.' });
          }
        }

        // Validasi Kategori 1: Peserta
        if (!f.peserta.question.trim()) e.push({ step: 2, msg: 'Pertanyaan pada Kategori 1 (Rombongan Peserta) wajib diisi.' });
        if (!f.peserta.options.length || f.peserta.options.every(o => !o.label.trim())) {
          e.push({ step: 2, msg: 'Tentukan minimal 1 opsi pada Kategori 1 (Rombongan Peserta).' });
        } else {
          f.peserta.options.forEach((o, idx) => {
            if (!o.label || !o.label.trim()) {
              e.push({ step: 2, msg: 'Lengkapi nama pilihan pada Kategori 1 (Rombongan Peserta) Opsi ' + (idx + 1) + ' atau hapus baris yang kosong.' });
            }
          });
        }

        // Validasi Kategori 2: Tempat Wisata (semua field wajib kecuali deskripsi)
        if (!f.wisata.question.trim()) e.push({ step: 2, msg: 'Pertanyaan pada Kategori 2 (Tempat Wisata) wajib diisi.' });
        if (!f.wisata.options.length) {
          e.push({ step: 2, msg: 'Tentukan minimal 1 opsi pada Kategori 2 (Tempat Wisata).' });
        } else {
          f.wisata.options.forEach((o, idx) => {
            const no = idx + 1;
            if (!o.name || !o.name.trim()) e.push({ step: 2, msg: 'Lengkapi Nama Destinasi pada Tempat Wisata Opsi ' + no + '.' });
            if (!o.label || !o.label.trim()) e.push({ step: 2, msg: 'Pilih Kategori Wisata pada Tempat Wisata Opsi ' + no + '.' });
            if (!o.lokasi || !o.lokasi.trim()) e.push({ step: 2, msg: 'Lengkapi Alamat pada Tempat Wisata Opsi ' + no + '.' });
            if (!o.provinsi || !o.provinsi.trim()) e.push({ step: 2, msg: 'Pilih Provinsi pada Tempat Wisata Opsi ' + no + '.' });
            if (o.jarak === '' || o.jarak === null || o.jarak === undefined || Number(o.jarak) < 0) {
              e.push({ step: 2, msg: 'Lengkapi Jarak (Km) pada Tempat Wisata Opsi ' + no + '.' });
            }
            if (!o.lama || !o.lama.trim()) e.push({ step: 2, msg: 'Lengkapi Durasi Perjalanan pada Tempat Wisata Opsi ' + no + '.' });
            if (o.biaya === '' || o.biaya === null || o.biaya === undefined || Number(o.biaya) < 0) {
              e.push({ step: 2, msg: 'Lengkapi Cashback (Rp) pada Tempat Wisata Opsi ' + no + '.' });
            }
            if (!Array.isArray(o.benefits) || o.benefits.length < 1) {
              e.push({ step: 2, msg: 'Tambahkan minimal 1 Fasilitas pada Tempat Wisata Opsi ' + no + '.' });
            }
            const photoCount = Array.isArray(o.photos) ? o.photos.filter(p => p.preview).length : 0;
            if (photoCount < 1) {
              e.push({ step: 2, msg: 'Unggah minimal 1 foto (maks. 3) pada Tempat Wisata Opsi ' + no + '.' });
            }
          });
        }

        // Validasi Kategori 3: Desain Kaos (size chart gambar + min 1 ukuran + nama & foto tiap desain)
        if (!f.kaos.question.trim()) e.push({ step: 2, msg: 'Pertanyaan pada Kategori 3 (Desain Kaos) wajib diisi.' });
        if (!f.kaos.chart_image_preview) {
          e.push({ step: 2, msg: 'Gambar Panduan Ukuran (Size Chart) pada Kategori 3 (Desain Kaos) wajib diunggah.' });
        }
        if (!Array.isArray(f.kaos.sizes) || f.kaos.sizes.length < 1) {
          e.push({ step: 2, msg: 'Pilih minimal 1 ukuran kaos yang disediakan pada Kategori 3 (Desain Kaos).' });
        }
        if (!f.kaos.options.length) {
          e.push({ step: 2, msg: 'Tentukan minimal 1 pilihan pada Kategori 3 (Desain Kaos).' });
        } else {
          f.kaos.options.forEach((o, idx) => {
            const no = idx + 1;
            if (!o.name || !o.name.trim()) e.push({ step: 2, msg: 'Lengkapi Nama Desain pada Desain Kaos Opsi ' + no + '.' });
            const photoCount = Array.isArray(o.photos) ? o.photos.filter(p => p.preview).length : 0;
            if (photoCount < 1) {
              e.push({ step: 2, msg: 'Unggah minimal 1 foto (maks. 3) pada Desain Kaos Opsi ' + no + '.' });
            }
          });
        }
        return e;
      },

      async submit(mode) {
        this.modal = null;
        this.errors = this.validate(mode);
        if (this.errors.length) {
          this.step = this.errors[0].step;
          window.scrollTo({ top: 0, behavior: 'smooth' });
          return;
        }
        if (this.submitting) return;
        this.submitting = true;
        this.action = mode;
        if (this.$refs.actionInput) this.$refs.actionInput.value = mode;
        if (this.$refs.payloadInput) this.$refs.payloadInput.value = this.payload();

        try {
          const formEl = this.$refs.form || this.$root;
          const fd = new FormData(formEl);
          const postUrl = formEl.getAttribute('action') || '{{ route('admin.polling.store') }}';
          const res = await fetch(postUrl, {
            method: 'POST',
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin',
            body: fd
          });
          const json = await res.json().catch(() => ({}));
          if (res.ok && json.success) {
            this.leaving = true;
            window.location.href = json.redirect || (mode === 'publish' ? '/admin/polling/aktif' : '/admin/polling/arsip');
            return;
          }
          const msgs = [];
          if (json.errors && typeof json.errors === 'object') {
            Object.values(json.errors).flat().forEach(m => msgs.push({ step: this.step, msg: m }));
          } else if (json.message) {
            msgs.push({ step: this.step, msg: json.message });
          } else {
            msgs.push({ step: this.step, msg: 'Gagal menyimpan polling. Periksa kembali isian Anda.' });
          }
          this.errors = msgs;
          window.scrollTo({ top: 0, behavior: 'smooth' });
        } catch (err) {
          this.errors = [{ step: this.step, msg: 'Terjadi kesalahan jaringan saat mengirim data.' }];
          window.scrollTo({ top: 0, behavior: 'smooth' });
        } finally {
          this.submitting = false;
        }
      },

      askCancel() {
        this.modal = 'cancel';
      },
      resetForm() {
        this.modal = 'reset';
      },
      confirmResetForm() {
        this.modal = null;
        this.form = {
          identity: {
            title: '',
            description: '',
            start: { time: '00:00', date: '' },
            end:   { time: '00:00', date: '' },
          },
          peserta: {
            question: '',
            description: '',
            options: [
              { uid: ++this.uid, label: '' }
            ]
          },
          wisata: {
            question: '',
            description: '',
            options: [
              {
                uid: ++this.uid,
                name: '',
                label: '',
                isCustom: false,
                openDropdown: false,
                lokasi: '',
                provinsi: '',
                jarak: '',
                lama: '',
                biaya: '',
                rating: '',
                dikunjungi: 0,
                benefits: [],
                benefitInput: '',
                description: '',
                tags: [],
                tagInput: '',
                photos: [
                  { preview: '' },
                  { preview: '' },
                  { preview: '' }
                ]
              }
            ],
          },
          kaos: {
            question: '',
            description: '',
            chart_mode: 'image',
            chart_image_preview: '',
            allow_custom_user_size: false,
            sizes: [],
            chart: {},
            options: [
              {
                uid: ++this.uid,
                name: '',
                photos: [
                  { preview: '' },
                  { preview: '' },
                  { preview: '' }
                ]
              }
            ],
          },
        };
        this.step = 1;
        this.dirty = false;
        window.scrollTo({ top: 0, behavior: 'smooth' });
      },
      confirmCancel() {
        this.leaving = true;
        window.location.href = this.$root.dataset.cancelUrl;
      },
      askPublish() {
        this.errors = this.validate('publish');
        if (this.errors.length) {
          this.step = this.errors[0].step;
          window.scrollTo({ top: 0, behavior: 'smooth' });
          return;
        }
        this.modal = 'publish';
      },
    }));
  };

  if (window.Alpine) {
    registerPollForm();
  } else {
    document.addEventListener('alpine:init', registerPollForm);
  }

  document.addEventListener('turbo:load', () => {
    if (window.Alpine) registerPollForm();
  });
</script>

<form method="POST" action="{{ route('admin.polling.store') }}" enctype="multipart/form-data"
      data-cancel-url="{{ route('admin.polling.arsip') }}"
      x-data="pollForm" x-ref="form" x-on:submit.prevent>
  @csrf
  <input type="hidden" name="payload" x-ref="payloadInput" x-bind:value="payload()">
  <input type="hidden" name="action" x-ref="actionInput" x-bind:value="action">
  @if(!empty($draftId))
    <input type="hidden" name="draft_id" value="{{ $draftId }}">
  @endif

  {{-- Layout Grid: Sisi Kiri Form Utama, Sisi Kanan Action Sidebar Sticky --}}
  <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-[1fr_280px]">

    {{-- ============================================================
         KOLOM KIRI: FORM UTAMA
         ============================================================ --}}
    <div class="space-y-6">

      {{-- Header Konten & Segmentasi Step --}}
      <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 class="text-2xl font-bold tracking-tight text-black">Form Pembuatan Polling</h1>
        </div>

        {{-- Segmented Controller Step 1 & Step 2 --}}
        <div class="inline-flex rounded-xl bg-gray-100 p-1 border border-grey-1 shadow-xs shrink-0">
          <button type="button"
                  @click="step = 1"
                  :class="step === 1 ? 'bg-primary-1 text-white shadow-sm font-bold' : 'text-grey-deep hover:text-black font-semibold'"
                  class="flex h-9 items-center gap-2 rounded-lg px-4 text-xs transition-all cursor-pointer">
            <span class="flex h-5 w-5 items-center justify-center rounded-full text-xs"
                  :class="step === 1 ? 'bg-white/20 text-white' : 'bg-gray-200 text-grey-deep'">1</span>
            <span>Identitas Polling</span>
          </button>

          <button type="button"
                  @click="step = 2"
                  :class="step === 2 ? 'bg-primary-1 text-white shadow-sm font-bold' : 'text-grey-deep hover:text-black font-semibold'"
                  class="flex h-9 items-center gap-2 rounded-lg px-4 text-xs transition-all cursor-pointer">
            <span class="flex h-5 w-5 items-center justify-center rounded-full text-xs"
                  :class="step === 2 ? 'bg-white/20 text-white' : 'bg-gray-200 text-grey-deep'">2</span>
            <span>Kategori</span>
          </button>
        </div>
      </div>

      {{-- Alert Error --}}
      @if ($errors->any())
        <div class="rounded-xl border border-danger/30 bg-red-50 p-4 text-xs text-danger shadow-xs">
          <p class="font-bold mb-1">Periksa isian form:</p>
          <ul class="list-inside list-disc space-y-0.5">
            @foreach ($errors->all() as $err) <li>{{ $err }}</li> @endforeach
          </ul>
        </div>
      @endif
      <div x-show="errors.length" x-cloak class="rounded-xl border border-danger/30 bg-red-50 p-4 text-xs text-danger shadow-xs">
        <p class="font-bold mb-1">Periksa isian berikut sebelum melanjutkan:</p>
        <ul class="list-inside list-disc space-y-0.5">
          <template x-for="e in errors"><li x-text="e.msg"></li></template>
        </ul>
      </div>
      <div x-show="fileError" x-cloak class="rounded-xl border border-danger/30 bg-red-50 p-4 text-xs font-semibold text-danger shadow-xs flex items-center justify-between gap-2">
        <span x-text="fileError"></span>
        <button type="button" @click="fileError = ''" class="text-danger hover:opacity-70 cursor-pointer">&times;</button>
      </div>

      {{-- Floating Toast Error Gambar agar langsung terlihat saat berada di Step 2 --}}
      <div x-show="fileError" x-cloak
           x-transition
           class="fixed top-6 right-6 z-50 max-w-md rounded-xl border border-danger/30 bg-red-50 px-4 py-3 text-xs font-semibold text-danger shadow-toast flex items-start gap-2.5">
        <x-solar-danger-triangle-bold class="h-4 w-4 shrink-0 mt-0.5" />
        <span x-text="fileError" class="flex-1 leading-relaxed"></span>
        <button type="button" @click="fileError = ''" class="text-danger hover:opacity-70 cursor-pointer text-base leading-none">&times;</button>
      </div>

      {{-- ============================================================
           TAHAP 1: IDENTITAS & WAKTU POLLING
           ============================================================ --}}
      <div x-show="step === 1" x-cloak class="space-y-6">
        <x-card variant="panel" class="p-7">
          <div class="border-b border-grey-1 pb-4">
            <h2 class="text-base font-bold text-black">Informasi Umum Polling</h2>
            <p class="mt-0.5 text-xs text-grey-2">Tentukan judul kegiatan, petunjuk pemilih, dan rentang waktu pelaksanaan.</p>
          </div>

          <div class="mt-6 space-y-5">
            {{-- Judul Kegiatan --}}
            <div>
              <div class="flex items-center justify-between mb-1.5">
                <label class="{{ $label }} mb-0">Judul Kegiatan Polling</label>
                <span class="text-[11px] text-grey-2" x-text="(form.identity.title || '').length + '/100'"></span>
              </div>
              <input type="text" x-model="form.identity.title" maxlength="100" class="{{ $input }}"
                     placeholder="Tuliskan judul kegiatan (maks. 100 karakter)...">
            </div>

            {{-- Deskripsi Panduan --}}
            <div>
              <div class="flex items-center justify-between mb-1.5">
                <label class="{{ $label }} mb-0">Deskripsi dan Info Tambahan <span class="text-grey-2 font-normal">(opsional)</span></label>
                <span class="text-[11px] text-grey-2" x-text="(form.identity.description || '').length + '/300'"></span>
              </div>
              <textarea x-model="form.identity.description" maxlength="300" rows="3" class="{{ $input }} resize-none"
                        placeholder="Tuliskan latar belakang kegiatan, ketentuan pemilihan, atau catatan penting (maks. 300 karakter)..."></textarea>
            </div>

            {{-- Durasi Pelaksanaan --}}
            <div class="pt-2">
              <label class="{{ $label }}">Jadwal & Batas Waktu Pelaksanaan</label>
              <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                {{-- Waktu Mulai --}}
                <div class="rounded-xl border border-grey-1 bg-gray-50/60 p-4">
                  <div class="flex items-center gap-2 text-xs font-bold text-primary-1 mb-3">
                    <x-solar-calendar-linear class="h-4 w-4" />
                    <span>Waktu Mulai Voting</span>
                  </div>
                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div>
                      <span class="block text-xs text-grey-deep mb-1">Tanggal Mulai</span>
                      <x-datepicker x-model="form.identity.start.date" placeholder="Pilih tanggal mulai" />
                    </div>
                    <div>
                      <span class="block text-xs text-grey-deep mb-1">Jam (WIB)</span>
                      <x-timepicker x-model="form.identity.start.time" placeholder="00:00" />
                    </div>
                  </div>
                </div>

                {{-- Waktu Selesai --}}
                <div class="rounded-xl border border-grey-1 bg-gray-50/60 p-4">
                  <div class="flex items-center gap-2 text-xs font-bold text-danger mb-3">
                    <x-solar-clock-circle-linear class="h-4 w-4" />
                    <span>Waktu Selesai Voting</span>
                  </div>
                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div>
                      <span class="block text-xs text-grey-deep mb-1">Tanggal Selesai</span>
                      <x-datepicker x-model="form.identity.end.date" placeholder="Pilih tanggal selesai" />
                    </div>
                    <div>
                      <span class="block text-xs text-grey-deep mb-1">Jam (WIB)</span>
                      <x-timepicker x-model="form.identity.end.time" placeholder="00:00" />
                    </div>
                  </div>
                </div>
              </div>
            </div>

          </div>

          {{-- Navigasi Lanjut ke Tahap 2 --}}
          <div class="mt-8 flex justify-end border-t border-grey-1 pt-4">
            <button type="button" @click="step = 2" class="btn-primary h-10 px-6 text-xs font-semibold">
              <x-solar-arrow-right-linear class="h-4 w-4" />
              <span>Lanjut ke Kategori</span>
            </button>
          </div>
        </x-card>
      </div>

      {{-- ============================================================
           TAHAP 2: KATEGORI & OPSI JAWABAN
           ============================================================ --}}
      <div x-show="step === 2" x-cloak class="space-y-6">

        {{-- 1. KATEGORI ROMBONGAN PESERTA --}}
        <x-card variant="panel" class="p-6">
          <div class="border-b border-grey-1 pb-3">
            <span class="text-xs font-bold text-primary-1 uppercase tracking-wider">Kategori 1</span>
            <h2 class="text-base font-bold text-black mt-0.5">Rombongan Peserta</h2>
            <p class="text-xs text-grey-2 mt-0.5">Pengelompokan keberangkatan rombongan kegiatan.</p>
          </div>

          {{-- Pertanyaan & Deskripsi --}}
          <div class="mt-5 space-y-4">
            <div>
              <div class="flex items-center justify-between mb-1.5">
                <label class="{{ $label }} mb-0">Pertanyaan</label>
                <span class="text-[11px] text-grey-2" x-text="(form.peserta.question || '').length + '/150'"></span>
              </div>
              <input type="text" x-model="form.peserta.question" maxlength="150" class="{{ $input }}"
                     placeholder="Tuliskan pertanyaan (maks. 150 karakter)...">
            </div>

            <div>
              <div class="flex items-center justify-between mb-1.5">
                <label class="{{ $label }} mb-0">Deskripsi dan Info Tambahan <span class="text-grey-2 font-normal">(opsional)</span></label>
                <span class="text-[11px] text-grey-2" x-text="(form.peserta.description || '').length + '/250'"></span>
              </div>
              <textarea x-model="form.peserta.description" maxlength="250" rows="3" class="{{ $input }} resize-none"
                        placeholder="Tambahkan petunjuk khusus atau penjelasan detail jika ada (maks. 250 karakter)..."></textarea>
            </div>
          </div>

          {{-- Daftar Opsi Jawaban --}}
          <div class="mt-6 border-t border-grey-1 pt-5">
            <div class="flex items-center justify-between mb-1.5">
              <label class="{{ $label }} mb-0">Pilihan Opsi Jawaban</label>
              <span class="text-[11px] text-grey-2" x-text="form.peserta.options.length + '/5 opsi (maks. 80 karakter/opsi)'"></span>
            </div>
            <div class="space-y-3">
              <template x-for="(o, i) in form.peserta.options" :key="o.uid">
                <div class="flex items-center gap-2.5">
                  <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-primary-1 bg-primary-3/20 text-xs font-bold text-primary-1"
                        x-text="i + 1"></span>
                  <input type="text" x-model="o.label" maxlength="80" class="{{ $input }} h-10"
                         :placeholder="'Tuliskan opsi jawaban ke-' + (i + 1) + ' (maks. 80 karakter)'">
                  
                  {{-- Tombol Hapus Konsisten Icon Silang X --}}
                  <template x-if="o.label.trim() !== '' || form.peserta.options.length > 1">
                    <button type="button" @click="removePeserta(i)"
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-grey-1 text-grey-2 hover:border-danger hover:text-danger hover:bg-rose-50 transition-colors cursor-pointer"
                            title="Hapus opsi ini">
                      <x-solar-close-circle-linear class="h-4 w-4" />
                    </button>
                  </template>
                </div>
              </template>
            </div>

            {{-- Tombol Tambah Opsi CUKUP DI BAWAH --}}
            <div class="mt-3">
              <button type="button" @click="addPeserta()"
                      :disabled="form.peserta.options.length >= 5"
                      class="btn-secondary h-9 px-4 text-xs font-semibold disabled:opacity-40">
                <x-solar-add-circle-linear class="h-4 w-4 text-primary-1" />
                <span x-text="form.peserta.options.length >= 5 ? 'Maksimal 5 Opsi Tercapai' : '+ Tambah Opsi Peserta'"></span>
              </button>
            </div>
          </div>
        </x-card>

        {{-- 2. KATEGORI TEMPAT WISATA --}}
        <x-card variant="panel" class="p-6">
          <div class="border-b border-grey-1 pb-3">
            <span class="text-xs font-bold text-primary-1 uppercase tracking-wider">Kategori 2</span>
            <h2 class="text-base font-bold text-black mt-0.5">Destinasi Tempat Wisata</h2>
            <p class="text-xs text-grey-2 mt-0.5">Pilihan tujuan wisata dan rincian fasilitas kegiatan.</p>
          </div>

          {{-- Pertanyaan & Deskripsi --}}
          <div class="mt-5 space-y-4">
            <div>
              <div class="flex items-center justify-between mb-1.5">
                <label class="{{ $label }} mb-0">Pertanyaan</label>
                <span class="text-[11px] text-grey-2" x-text="(form.wisata.question || '').length + '/150'"></span>
              </div>
              <input type="text" x-model="form.wisata.question" maxlength="150" class="{{ $input }}"
                     placeholder="Tuliskan pertanyaan (maks. 150 karakter)...">
            </div>

            <div>
              <div class="flex items-center justify-between mb-1.5">
                <label class="{{ $label }} mb-0">Deskripsi dan Info Tambahan <span class="text-grey-2 font-normal">(opsional)</span></label>
                <span class="text-[11px] text-grey-2" x-text="(form.wisata.description || '').length + '/250'"></span>
              </div>
              <textarea x-model="form.wisata.description" maxlength="250" rows="3" class="{{ $input }} resize-none"
                        placeholder="Informasi tambahan mengenai destinasi, fasilitas, atau ketentuan perjalanan (maks. 250 karakter)..."></textarea>
            </div>
          </div>

          {{-- Daftar Opsi Tempat Wisata --}}
          <div class="mt-6 border-t border-grey-1 pt-5 space-y-4">
            <template x-for="(o, i) in form.wisata.options" :key="o.uid">
              <div class="rounded-xl border border-grey-1 bg-gray-50/50 p-5 shadow-xs">
                
                {{-- Header Opsi --}}
                <div class="flex items-center justify-between border-b border-grey-1 pb-3">
                  <div class="flex items-center gap-2">
                    <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-primary-1 text-white text-xs font-bold"
                          x-text="i + 1"></span>
                    <span class="text-xs font-bold text-black" x-text="o.name ? o.name : 'Opsi Destinasi ' + (i + 1)"></span>
                  </div>

                  {{-- Tombol Hapus Konsisten Icon Silang X --}}
                  <template x-if="o.name.trim() !== '' || form.wisata.options.length > 1">
                    <button type="button" @click="removeWisata(i)"
                            class="flex h-7 w-7 items-center justify-center rounded-lg border border-grey-1 text-grey-2 hover:border-danger hover:text-danger hover:bg-rose-50 transition-colors cursor-pointer"
                            title="Hapus opsi ini">
                      <x-solar-close-circle-linear class="h-4 w-4" />
                    </button>
                  </template>
                </div>

                {{-- Field Nama & Kategori --}}
                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                  <div>
                    <label class="{{ $label }}">Nama Destinasi Wisata</label>
                    <input type="text" x-model="o.name" maxlength="100" class="{{ $input }}"
                           placeholder="Nama tempat (maks. 100 karakter)">
                  </div>

                  <div>
                    <label class="{{ $label }}">Kategori Wisata</label>
                    <div class="relative">
                      <div x-show="!o.isCustom" class="relative" @click.outside="o.openDropdown = false">
                        <button type="button" @click="o.openDropdown = !o.openDropdown"
                                class="flex h-10 w-full items-center justify-between rounded-xl border border-grey-1 bg-white px-3 text-xs font-semibold text-black shadow-xs hover:border-primary-1 cursor-pointer">
                          <span x-text="o.label ? o.label : 'Pilih kategori wisata'"
                                :class="o.label ? 'text-black' : 'text-grey-2 font-normal'"
                                class="truncate"></span>
                          <x-solar-alt-arrow-down-linear class="h-3.5 w-3.5 shrink-0 text-grey-2 transition-transform duration-200"
                                                         ::class="o.openDropdown ? 'rotate-180 text-primary-1' : ''" />
                        </button>

                        <div x-show="o.openDropdown" x-cloak
                             class="absolute left-0 top-full z-40 mt-1 max-h-56 w-full overflow-y-auto rounded-xl border border-grey-1 bg-white p-1 shadow-lg">
                          <template x-for="cat in wisataCategories" :key="cat.value">
                            <button type="button" @click="selectWisataCategory(o, cat.value)"
                                    class="flex w-full items-center rounded-lg px-3 py-2 text-xs font-medium text-left transition-colors cursor-pointer"
                                    :class="o.label === cat.value ? 'bg-primary-1 text-white font-bold' : 'text-black hover:bg-gray-100'">
                              <span x-text="cat.label" class="truncate"></span>
                            </button>
                          </template>
                        </div>
                      </div>

                      <div x-show="o.isCustom" x-cloak class="relative flex items-center">
                        <input type="text" x-model="o.label" maxlength="60" class="{{ $input }} pr-16"
                               placeholder="Ketik kategori manual (maks. 60 karakter)...">
                        <button type="button" @click="o.isCustom = false; o.label = ''; o.openDropdown = true"
                                class="absolute right-2 text-xs font-bold text-primary-1 hover:underline cursor-pointer">
                          Pilih
                        </button>
                      </div>
                    </div>
                  </div>
                </div>

                {{-- Detail Lokasi, Daerah / Provinsi, Jarak, Waktu Tempuh, Estimasi Biaya/Cashback --}}
                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                  <div>
                    <label class="{{ $label }}">Alamat</label>
                    <input type="text" x-model="o.lokasi" maxlength="200" class="{{ $input }}"
                           placeholder="Alamat Tempat Wisata (maks. 200 karakter)">
                  </div>
                  <div>
                    <label class="{{ $label }}">Provinsi</label>
                    <div class="relative" @click.outside="o.openProvinsiDropdown = false">
                      <button type="button" @click="o.openProvinsiDropdown = !o.openProvinsiDropdown"
                              class="flex h-10 w-full items-center justify-between rounded-xl border border-grey-1 bg-white px-3 text-xs font-semibold text-black shadow-xs hover:border-primary-1 cursor-pointer">
                        <span x-text="o.provinsi ? o.provinsi : 'Pilih provinsi'"
                              :class="o.provinsi ? 'text-black' : 'text-grey-2 font-normal'"
                              class="truncate"></span>
                        <x-solar-alt-arrow-down-linear class="h-3.5 w-3.5 shrink-0 text-grey-2 transition-transform duration-200"
                                                       ::class="o.openProvinsiDropdown ? 'rotate-180 text-primary-1' : ''" />
                      </button>

                      <div x-show="o.openProvinsiDropdown" x-cloak
                           class="absolute left-0 top-full z-40 mt-1 max-h-56 w-full overflow-y-auto rounded-xl border border-grey-1 bg-white p-1 shadow-lg">
                        <template x-for="prov in indonesiaProvinces" :key="prov">
                          <button type="button" @click="o.provinsi = prov; o.openProvinsiDropdown = false"
                                  class="flex w-full items-center rounded-lg px-3 py-2 text-xs font-medium text-left transition-colors cursor-pointer"
                                  :class="o.provinsi === prov ? 'bg-primary-1 text-white font-bold' : 'text-black hover:bg-gray-100'">
                            <span x-text="prov" class="truncate"></span>
                          </button>
                        </template>
                      </div>
                    </div>
                  </div>
                </div>

                {{--Info Jarak, Durasi & Cashback--}}
                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                  <div>
                    <label class="{{ $label }}">Jarak(Km)</label>
                    <input type="number" min="0" max="9999" x-model="o.jarak" class="{{ $input }}" placeholder="Contoh: 120 (maks. 9999)">
                  </div>
                  <div>
                    <label class="{{ $label }}">Durasi Perjalanan</label>
                    <input type="text" x-model="o.lama" maxlength="50" class="{{ $input }}" placeholder="Contoh: 2 Hari (maks. 50 karakter)">
                  </div>
                  <div>
                    <label class="{{ $label }}">Cashback (Rp)</label>
                    <input type="number" min="0" max="100000000" x-model="o.biaya" class="{{ $input }}" placeholder="Contoh: 500000">
                  </div>
                </div>

                {{-- Fasilitas Paket --}}
                <div class="mt-3">
                  <div class="flex items-center justify-between mb-1.5">
                    <label class="{{ $label }} mb-0">Fasilitas yang diberikan kepada Peserta</label>
                    <span class="text-xs text-grey-deep" x-text="(o.benefits?.length || 0) + '/10 fasilitas (maks. 50 karakter/item)'"></span>
                  </div>
                  <div class="flex flex-wrap items-center gap-1.5 rounded-xl border border-grey-1 bg-white p-2">
                    <template x-for="(b, bi) in o.benefits" :key="bi">
                      <span class="inline-flex items-center gap-1 rounded-md bg-primary-3/40 px-2.5 py-1 text-xs font-semibold text-primary-1">
                        <span x-text="b"></span>
                        <button type="button" @click="removeBenefit(o, bi)" class="text-danger hover:text-red-700 cursor-pointer ml-1">
                          &times;
                        </button>
                      </span>
                    </template>
                    <input type="text" x-model="o.benefitInput" maxlength="50"
                           :disabled="o.benefits.length >= 10"
                           @keydown.enter.prevent="addBenefit(o)" @blur="addBenefit(o)"
                           class="min-w-[200px] flex-1 bg-transparent text-xs p-1 focus:outline-none disabled:opacity-50"
                           :placeholder="o.benefits.length >= 10 ? 'Maksimal 10 fasilitas tercapai' : 'Ketik fasilitas lalu tekan Enter...'">
                  </div>
                </div>

                {{-- UPLOAD FOTO  (MAKSIMAL 3 FOTO) --}}
                <div class="mt-4 pt-3 border-t border-grey-1">
                  <div class="flex items-center justify-between mb-2">
                    <label class="{{ $label }} mb-0">Foto Destinasi Wisata <span class="text-danger">*</span> <span class="text-grey-2 font-normal">(JPG/PNG maks 2 MB, wajib min. 1 foto)</span></label>
                  </div>

                  <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <template x-for="(p, pIdx) in o.photos" :key="pIdx">
                      <div class="relative">
                        <label class="flex h-28 cursor-pointer items-center justify-center rounded-xl border border-dashed border-primary-1 bg-white hover:bg-primary-3/10 transition-colors overflow-hidden">
                          <template x-if="p.preview">
                            <img :src="p.preview" class="h-full w-full object-cover" alt="Foto Wisata">
                          </template>
                          <div x-show="!p.preview" class="text-center p-2 text-grey-2">
                            <x-solar-camera-linear class="mx-auto h-5 w-5 text-primary-1 mb-1" />
                            <span class="block text-xs font-semibold text-primary-1" x-text="'Foto ' + (pIdx + 1)"></span>
                            <span class="text-xs text-grey-2">Klik untuk unggah</span>
                          </div>
                          <input type="file" accept="image/*" class="hidden"
                                 :name="'wisata_image_' + o.uid + '_' + pIdx"
                                 @change="pickWisataPhoto(o, pIdx, $event)">
                        </label>
                        {{-- Hapus foto --}}
                        <template x-if="p.preview">
                          <button type="button" @click="removeWisataPhoto(o, pIdx)"
                                  class="absolute -top-1.5 -right-1.5 flex h-6 w-6 items-center justify-center rounded-full bg-white border border-danger/40 text-danger shadow-xs hover:bg-rose-50 cursor-pointer"
                                  title="Hapus foto ini">
                            <x-solar-close-circle-linear class="h-4 w-4" />
                          </button>
                        </template>
                      </div>
                    </template>
                  </div>
                </div>

              </div>
            </template>
          </div>

          {{-- Tombol Tambah Opsi CUKUP DI BAWAH --}}
          <div class="mt-4">
            <button type="button" @click="addWisata()"
                    class="btn-secondary h-9 px-4 text-xs font-semibold">
              <x-solar-add-circle-linear class="h-4 w-4 text-primary-1" />
              <span>+ Tambah Opsi Tempat Wisata</span>
            </button>
          </div>
        </x-card>

        {{-- 3. KATEGORI DESAIN KAOS & SIZE CHART --}}
        <x-card variant="panel" class="p-6">
          <div class="border-b border-grey-1 pb-3">
            <span class="text-xs font-bold text-primary-1 uppercase tracking-wider">Kategori 3</span>
            <h2 class="text-base font-bold text-black mt-0.5">Desain Kaos & Panduan Ukuran</h2>
            <p class="text-xs text-grey-2 mt-0.5">Pilihan desain baju seragam kegiatan.</p>
          </div>

          {{-- Pertanyaan & Deskripsi --}}
          <div class="mt-5 space-y-4">
            <div>
              <div class="flex items-center justify-between mb-1.5">
                <label class="{{ $label }} mb-0">Pertanyaan Kategori</label>
                <span class="text-[11px] text-grey-2" x-text="(form.kaos.question || '').length + '/150'"></span>
              </div>
              <input type="text" x-model="form.kaos.question" maxlength="150" class="{{ $input }}"
                     placeholder="Tuliskan pertanyaan (maks. 150 karakter)...">
            </div>

            <div>
              <div class="flex items-center justify-between mb-1.5">
                <label class="{{ $label }} mb-0">Deskripsi dan Info Tambahan <span class="text-grey-2 font-normal">(opsional)</span></label>
                <span class="text-[11px] text-grey-2" x-text="(form.kaos.description || '').length + '/250'"></span>
              </div>
              <textarea x-model="form.kaos.description" maxlength="250" rows="3" class="{{ $input }} resize-none"
                        placeholder="Informasi jenis bahan kain kaos, ketentuan pembagian ukuran, atau catatan ukuran keluarga (maks. 250 karakter)..."></textarea>
            </div>
          </div>

          {{-- Panduan Ukuran (Upload Gambar Size Chart) & Pilihan Ukuran Tersedia --}}
          <div class="mt-5 rounded-xl border border-grey-1 bg-gray-50/60 p-4 space-y-4">
            <div>
              <label class="{{ $label }}">Berkas Gambar Panduan Ukuran (Size Chart) <span class="text-danger">*</span> <span class="text-grey-2 font-normal">(JPG/PNG maks 2 MB)</span></label>
              <div class="relative">
                <label class="flex h-40 cursor-pointer items-center justify-center rounded-xl border border-dashed border-primary-1 bg-white hover:bg-primary-3/10 transition-colors overflow-hidden">
                  <template x-if="form.kaos.chart_image_preview">
                    <img :src="form.kaos.chart_image_preview" class="h-full w-full object-contain p-2" alt="Preview Chart">
                  </template>
                  <div x-show="!form.kaos.chart_image_preview" class="text-center p-3">
                    <x-solar-gallery-add-linear class="mx-auto h-6 w-6 text-primary-1 mb-1" />
                    <span class="block text-xs font-semibold text-primary-1">Pilih gambar panduan ukuran (JPG/PNG maks 2 MB, wajib)</span>
                  </div>
                  <input type="file" name="kaos_chart_image" accept="image/*" class="hidden" @change="pickChartImage($event)">
                </label>
                <template x-if="form.kaos.chart_image_preview">
                  <button type="button" @click="removeChartImage()"
                          class="absolute top-2 right-2 flex h-7 w-7 items-center justify-center rounded-full bg-white border border-danger/40 text-danger shadow-xs hover:bg-rose-50 cursor-pointer"
                          title="Hapus gambar size chart">
                    <x-solar-close-circle-linear class="h-4 w-4" />
                  </button>
                </template>
              </div>
            </div>

            <div class="pt-3 border-t border-grey-1/60">
              <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-2">
                <label class="{{ $label }} mb-0">Ukuran Kaos yang Disediakan</label>
                <div class="flex items-center gap-2">
                  <input type="text" x-model="customSizeInput"
                         @keydown.enter.prevent="addCustomSize()"
                         placeholder="Tambah size lain (mis: 4XL/Anak-S)"
                         class="h-8 rounded-lg border border-grey-1 bg-white px-2.5 text-xs focus:border-primary-1 focus:outline-none w-48">
                  <button type="button" @click="addCustomSize()" class="btn-secondary h-8 px-2.5 text-xs font-semibold">
                    + Tambah
                  </button>
                </div>
              </div>

              <div class="flex flex-wrap gap-2">
                <template x-for="s in allSizes" :key="s">
                  <button type="button" @click="toggleSize(s)"
                          class="h-8 min-w-[36px] px-3 rounded-xl text-xs font-bold transition-all cursor-pointer"
                          :class="form.kaos.sizes.includes(s) ? 'btn-primary' : 'btn-secondary'"
                          x-text="s"></button>
                </template>
              </div>

              <div class="mt-3.5 flex items-center gap-2 bg-white p-2.5 rounded-xl border border-grey-1">
                <input type="checkbox" id="allow_custom_size_img" x-model="form.kaos.allow_custom_user_size" class="h-4 w-4 accent-primary-1 cursor-pointer">
                <label for="allow_custom_size_img" class="text-xs font-semibold text-black cursor-pointer select-none">
                  Izinkan peserta menambahkan ukuran kustom sendiri saat voting jika ukuran yang dicari tidak tersedia
                </label>
              </div>
            </div>
          </div>

          {{-- Daftar Opsi Desain Kaos --}}
          <div class="mt-6 border-t border-grey-1 pt-5">
            <label class="{{ $label }}">Pilihan Desain Kaos</label>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
              <template x-for="(o, i) in form.kaos.options" :key="o.uid">
                <div class="rounded-xl border border-grey-1 bg-gray-50/50 p-4 shadow-xs">
                  <div class="flex items-center justify-between border-b border-grey-1 pb-2">
                    <span class="text-xs font-bold text-black" x-text="'Pilihan Desain ' + (i + 1)"></span>
                    
                    {{-- Tombol Hapus Konsisten Icon Silang X --}}
                    <template x-if="o.name.trim() !== '' || form.kaos.options.length > 1">
                      <button type="button" @click="removeKaos(i)"
                              class="flex h-7 w-7 items-center justify-center rounded-lg border border-grey-1 text-grey-2 hover:border-danger hover:text-danger hover:bg-rose-50 transition-colors cursor-pointer"
                              title="Hapus desain ini">
                        <x-solar-close-circle-linear class="h-4 w-4" />
                      </button>
                    </template>
                  </div>

                  <div class="mt-3">
                    <label class="{{ $label }}">Nama Desain</label>
                    <input type="text" x-model="o.name" maxlength="100" class="{{ $input }}"
                           placeholder="Nama desain (maks. 100 karakter)">
                  </div>

                  {{-- UPLOAD FOTO DESAIN KAOS (MAKSIMAL 3 FOTO) --}}
                  <div class="mt-3 pt-2">
                    <div class="flex items-center justify-between mb-1.5">
                      <label class="{{ $label }} mb-0">Foto Desain <span class="text-danger">*</span> <span class="text-grey-2 font-normal">(Maks 2 MB, wajib min. 1 foto)</span></label>
                    </div>

                    <div class="grid grid-cols-3 gap-2">
                      <template x-for="(kp, kpIdx) in o.photos" :key="kpIdx">
                        <div class="relative">
                          <label class="flex h-24 cursor-pointer items-center justify-center rounded-xl border border-dashed border-primary-1 bg-white hover:bg-primary-3/10 transition-colors overflow-hidden">
                            <template x-if="kp.preview">
                              <img :src="kp.preview" class="h-full w-full object-cover" alt="Mockup Kaos">
                            </template>
                            <div x-show="!kp.preview" class="text-center p-1 text-grey-2">
                              <x-solar-camera-linear class="mx-auto h-4 w-4 text-primary-1 mb-0.5" />
                              <span class="block text-xs font-semibold text-primary-1" x-text="'Foto ' + (kpIdx + 1)"></span>
                            </div>
                            <input type="file" accept="image/*" class="hidden"
                                   :name="'kaos_image_' + o.uid + '_' + kpIdx"
                                   @change="pickKaosPhoto(o, kpIdx, $event)">
                          </label>
                          {{-- Tombol Hapus Foto X --}}
                          <template x-if="kp.preview">
                            <button type="button" @click="removeKaosPhoto(o, kpIdx)"
                                    class="absolute -top-1 -right-1 flex h-5 w-5 items-center justify-center rounded-full bg-white border border-danger/40 text-danger shadow-xs hover:bg-rose-50 cursor-pointer"
                                    title="Hapus foto ini">
                              <x-solar-close-circle-linear class="h-3.5 w-3.5" />
                            </button>
                          </template>
                        </div>
                      </template>
                    </div>
                  </div>

                </div>
              </template>
            </div>

            {{-- Tombol Tambah Opsi CUKUP DI BAWAH --}}
            <div class="mt-4">
              <button type="button" @click="addKaos()"
                      class="btn-secondary h-9 px-4 text-xs font-semibold">
                <x-solar-add-circle-linear class="h-4 w-4 text-primary-1" />
                <span>+ Tambah Desain Kaos</span>
              </button>
            </div>
          </div>
        </x-card>

        {{-- Navigasi Kembali ke Tahap 1 --}}
        <div class="flex justify-between items-center pt-2">
          <button type="button" @click="step = 1" class="btn-secondary h-10 px-5 text-sm font-semibold">
            <x-solar-arrow-left-linear class="h-4 w-4" />
            <span>Kembali ke Tahap 1</span>
          </button>
        </div>

      </div>

    </div>

    {{-- ============================================================
         KOLOM KANAN: SIDEBAR AKSI STICKY
         ============================================================ --}}
    <aside class="sticky top-[100px] space-y-4">
      {{-- Tombol Kembali di Atas Sidebar Aksi --}}
      <button type="button"
              @click="askCancel()"
              class="btn-secondary h-11 w-full text-sm font-semibold justify-center">
        <x-solar-arrow-left-linear class="h-4 w-4" />
        <span>Kembali</span>
      </button>

      <x-card variant="panel" class="p-5">
        <h3 class="text-xs font-bold uppercase tracking-wider text-black border-b border-grey-1 pb-3">
          Aksi Polling
        </h3>

        <div class="mt-4 space-y-2.5">
          <button type="button"
                  @click="askPublish()"
                  class="btn-primary h-11 w-full text-sm font-bold shadow-primary-glow">
            <x-solar-upload-linear class="h-4 w-4" />
            <span>Post Polling Sekarang</span>
          </button>

          <button type="button"
                  @click="submit('draft')"
                  class="btn-secondary h-11 w-full text-sm font-semibold">
            <x-solar-diskette-linear class="h-4 w-4 text-primary-1" />
            <span>Simpan sebagai Draft</span>
          </button>

          <button type="button"
                  @click="resetForm()"
                  class="btn-danger h-10 w-full text-xs font-semibold">
            <x-solar-restart-linear class="h-4 w-4" />
            <span>Reset Form Ulang</span>
          </button>
        </div>

        <div class="mt-4 pt-3 border-t border-grey-1 text-xs text-grey-2 leading-relaxed">
          <p><span class="font-bold text-black">Catatan:</span> Polling yang diposting akan langsung dapat dilihat dan dipilih oleh sivitas sesuai jadwal yang ditentukan.</p>
        </div>
      </x-card>

      {{-- Ringkasan Status Tahapan --}}
      <x-card variant="panel" class="p-4 bg-gray-50/60">
        <span class="text-xs font-bold text-grey-deep uppercase tracking-wider block mb-2">Progres Form:</span>
        <div class="space-y-2 text-xs">
          <div class="flex items-center justify-between">
            <span class="text-black">1. Identitas & Waktu</span>
          <span class="font-bold" :class="(form.identity.title && form.identity.start.date && form.identity.end.date) ? 'text-emerald-600' : (form.identity.title ? 'text-amber-500' : 'text-grey-2')"
                  x-text="(form.identity.title && form.identity.start.date && form.identity.end.date) ? 'Lengkap' : (form.identity.title ? 'Belum ada jadwal' : 'Kosong')"></span>
          </div>
          <div class="flex items-center justify-between">
            <span class="text-black">2. Kategori Peserta</span>
            <span class="font-bold" :class="form.peserta.options.some(o => o.label) ? 'text-emerald-600' : 'text-grey-2'"
                  x-text="form.peserta.options.filter(o => o.label).length + ' Opsi'"></span>
          </div>
          <div class="flex items-center justify-between">
            <span class="text-black">3. Tempat Wisata</span>
            <span class="font-bold" :class="form.wisata.options.some(o => o.name) ? 'text-emerald-600' : 'text-grey-2'"
                  x-text="form.wisata.options.filter(o => o.name).length + ' Opsi'"></span>
          </div>
          <div class="flex items-center justify-between">
            <span class="text-black">4. Desain Kaos</span>
            <span class="font-bold" :class="form.kaos.options.some(o => o.name) ? 'text-emerald-600' : 'text-grey-2'"
                  x-text="form.kaos.options.filter(o => o.name).length + ' Opsi'"></span>
          </div>
        </div>
      </x-card>
    </aside>

  </div>

  {{-- ================= MODAL KONFIRMASI ================= --}}
  <div x-show="modal" x-cloak
       class="fixed inset-0 z-50 flex items-center justify-center p-4"
       style="background-color: rgba(0,0,0,0.18); backdrop-filter: blur(3px); -webkit-backdrop-filter: blur(3px);"
       x-on:keydown.escape.window="modal = null">
    <div class="w-full max-w-[380px] rounded-2xl bg-white p-6"
         style="box-shadow: 0 8px 40px 0 rgba(0,0,0,.12), 0 2px 8px 0 rgba(0,0,0,.08);"
         x-on:click.outside="modal = null">

      {{-- Modal: Batalkan Perubahan --}}
      <template x-if="modal === 'cancel'">
        <div>
          <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-rose-50 border border-danger/20">
            <x-solar-close-circle-linear class="h-6 w-6 text-danger" />
          </div>
          <h3 class="text-center text-sm font-bold text-black">Batalkan Pembuatan Polling?</h3>
          <p class="mt-2 text-center text-xs text-grey-deep leading-relaxed">Anda akan diarahkan kembali ke halaman daftar polling. Semua isian yang belum disimpan akan hilang.</p>
          <div class="mt-3 rounded-xl bg-amber-50 border border-amber-200 px-3 py-2.5">
            <p class="text-center text-xs text-amber-700 font-medium"> Simpan sebagai Draft agar data tidak hilang dan bisa dilanjutkan nanti.</p>
          </div>
          <div class="mt-5 flex justify-center gap-2">
            <button type="button" class="btn-secondary h-9 px-4 text-xs font-semibold" x-on:click="modal = null">Kembali</button>
            <button type="button" class="btn-secondary h-9 px-4 text-xs font-semibold" x-on:click="submit('draft')">Simpan Draft</button>
            <button type="button" class="btn-danger h-9 px-4 text-xs font-semibold" x-on:click="confirmCancel()">Ya, Batalkan</button>
          </div>
        </div>
      </template>

      {{-- Modal: Reset Form --}}
      <template x-if="modal === 'reset'">
        <div>
          <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-rose-50 border border-rose-200">
            <x-solar-refresh-linear class="h-6 w-6 text-danger" />
          </div>
          <h3 class="text-center text-sm font-bold text-black">Reset Form Pembuatan Polling?</h3>
          <p class="mt-2 text-center text-xs text-grey-deep leading-relaxed">Seluruh isian yang sudah Anda ketik akan dikosongkan dan kembali ke kondisi awal.</p>
          <div class="mt-5 flex justify-center gap-2">
            <button type="button" class="btn-secondary h-9 px-4 text-xs font-semibold" x-on:click="modal = null">Batal</button>
            <button type="button" class="btn-danger h-9 px-4 text-xs font-semibold" x-on:click="confirmResetForm()">Ya, Reset Form</button>
          </div>
        </div>
      </template>

      {{-- Modal: Post Polling --}}
      <template x-if="modal === 'publish'">
        <div>
          <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-primary-3/30 border border-primary-1/20">
            <x-solar-upload-linear class="h-6 w-6 text-primary-1" />
          </div>
          <h3 class="text-center text-sm font-bold text-black">Publikasikan Polling Ini?</h3>
          <p class="mt-2 text-center text-xs text-grey-deep leading-relaxed">Polling akan resmi diterbitkan dan dapat diikuti oleh seluruh sivitas sesuai jadwal yang ditentukan.</p>
          <div class="mt-3 rounded-xl bg-primary-3/20 border border-primary-1/20 px-3 py-2.5">
            <p class="text-center text-xs text-primary-1 font-medium"> Pastikan semua data sudah benar — polling aktif tidak dapat diubah.</p>
          </div>
          <div class="mt-5 flex justify-center gap-2">
            <button type="button" class="btn-secondary h-9 px-4 text-xs font-semibold" x-on:click="modal = null">Periksa Lagi</button>
            <button type="button" class="btn-primary h-9 px-5 text-xs font-semibold" x-on:click="submit('publish')">Ya, Publikasikan</button>
          </div>
        </div>
      </template>

    </div>
  </div>

</form>
@endsection
