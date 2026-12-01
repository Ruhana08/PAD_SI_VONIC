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
      step: {{ Js::from(!empty($isContentLocked) ? 3 : 1) }},
      isContentLocked: {{ Js::from((bool) ($isContentLocked ?? false)) }},
      editStatusTampil: {{ Js::from($editStatusTampil ?? 'Draft') }},
      isEditingPublished: {{ Js::from(in_array($editStatusTampil ?? 'Draft', ['Terjadwal', 'Aktif'], true)) }},
      occupiedRanges: {{ Js::from($occupiedRanges ?? []) }},
      todayStr: {{ Js::from(now('Asia/Jakarta')->toDateString()) }},
      startDateInput: '',
      endDateInput: '',
      calendarError: '',
      initialSnapshot: '',
      hasFileChanges: false,
      _fp: null,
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
          end:   { time: '23:59', date: '' },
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
        this.startDateInput = this.formatDisplayDate(this.form.identity.start.date);
        this.endDateInput   = this.formatDisplayDate(this.form.identity.end.date);
        this.initialSnapshot = this.payload();
        this.$watch('form', () => { this.dirty = true }, { deep: true });
        this.$watch('step', (val) => {
          if (val === 3) {
            this.$nextTick(() => this.initCalendar());
          }
        });
        if (this.step === 3) {
          this.$nextTick(() => this.initCalendar());
        }
        window.addEventListener('beforeunload', (e) => {
          if (this.hasChanges && !this.leaving) { e.preventDefault(); e.returnValue = ''; }
        });
      },

      get hasChanges() {
        return this.hasFileChanges || (this.initialSnapshot !== '' && this.payload() !== this.initialSnapshot);
      },

      onDateInputType() {
        const sVal = this.startDateInput.trim();
        const eVal = this.endDateInput.trim();
        const sParsed = this.parseTypedDate(sVal);
        const eParsed = this.parseTypedDate(eVal);
        if ((!sVal || sParsed) && (!eVal || eParsed)) {
          this.syncCalendarFromInputs();
        } else if (sParsed && !eVal) {
          this.syncCalendarFromInputs();
        }
      },

      formatDisplayDate(ymd) {
        if (!ymd || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return '';
        const [y, m, d] = ymd.split('-');
        return `${d}/${m}/${y}`;
      },

      parseTypedDate(raw) {
        const s = String(raw || '').trim();
        if (!s) return null;
        let y, m, d;
        if (/^\d{4}-\d{2}-\d{2}$/.test(s)) {
          [y, m, d] = s.split('-').map(Number);
        } else if (/^\d{1,2}[\/\-]\d{1,2}[\/\-]\d{4}$/.test(s)) {
          const parts = s.split(/[\/\-]/).map(Number);
          d = parts[0]; m = parts[1]; y = parts[2];
        } else {
          return null;
        }
        const dt = new Date(y, m - 1, d);
        if (dt.getFullYear() !== y || dt.getMonth() !== m - 1 || dt.getDate() !== d) return null;
        return `${String(y).padStart(4, '0')}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
      },

      hasDateConflict(startYmd, endYmd) {
        if (!startYmd || !endYmd) return null;
        return this.occupiedRanges.find(r => r.from <= endYmd && r.to >= startYmd) || null;
      },

      syncCalendarFromInputs() {
        this.calendarError = '';
        const s = this.isContentLocked ? this.form.identity.start.date : this.parseTypedDate(this.startDateInput);
        const e = this.parseTypedDate(this.endDateInput);

        if (!this.isContentLocked && this.startDateInput.trim() && !s) {
          this.calendarError = 'Format Tanggal Mulai tidak valid. Gunakan DD/MM/YYYY (contoh: 05/12/2026).';
          return;
        }
        if (this.endDateInput.trim() && !e) {
          this.calendarError = 'Format Tanggal Selesai tidak valid. Gunakan DD/MM/YYYY (contoh: 07/12/2026).';
          return;
        }
        if (!this.isContentLocked && s && s < this.todayStr) {
          this.calendarError = 'Tanggal mulai tidak boleh berada di masa lalu.';
          return;
        }
        if (s && e && e < s) {
          this.calendarError = 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.';
          return;
        }
        if (s && e) {
          const conflict = this.hasDateConflict(s, e);
          if (conflict) {
            this.calendarError = `Rentang tanggal bertabrakan dengan "${conflict.title}" (${this.formatDisplayDate(conflict.from)} - ${this.formatDisplayDate(conflict.to)}).`;
            return;
          }
          this.form.identity.start.date = s;
          this.form.identity.end.date   = e;
          if (this._fp) {
            this._fp.setDate([s, e], false);
          }
        } else if (s && !this.endDateInput.trim()) {
          this.form.identity.start.date = s;
          this.form.identity.end.date   = '';
          if (this._fp) {
            this._fp.setDate([s], false);
          }
        }
      },

      initCalendar() {
        const el = this.$refs.calendarContainer;
        if (!el) return;
        if (typeof window.flatpickr !== 'function') {
          setTimeout(() => this.initCalendar(), 60);
          return;
        }
        if (this._fp) {
          this._fp.destroy();
          this._fp = null;
        }
        const initialDates = [];
        if (this.form.identity.start.date) initialDates.push(this.form.identity.start.date);
        if (this.form.identity.end.date)   initialDates.push(this.form.identity.end.date);

        this._fp = window.flatpickr(el, {
          inline: true,
          mode: 'range',
          dateFormat: 'Y-m-d',
          locale: window.FlatpickrIndonesian || 'default',
          minDate: this.isContentLocked ? (this.form.identity.start.date || this.todayStr) : this.todayStr,
          disable: this.occupiedRanges.map(r => ({ from: r.from, to: r.to })),
          defaultDate: initialDates,
          onChange: (selectedDates, _dateStr, instance) => {
            this.calendarError = '';
            if (this.isContentLocked) {
              const picked = selectedDates[selectedDates.length - 1];
              if (!picked) return;
              const pickedYmd = instance.formatDate(picked, 'Y-m-d');
              const fixedStart = this.form.identity.start.date;
              if (pickedYmd < this.todayStr || pickedYmd < fixedStart) {
                this.calendarError = 'Tanggal selesai tidak boleh lebih awal dari hari ini atau tanggal mulai.';
                instance.setDate([fixedStart, this.form.identity.end.date || fixedStart], false);
                return;
              }
              const conflict = this.hasDateConflict(fixedStart, pickedYmd);
              if (conflict) {
                this.calendarError = `Rentang tanggal bertabrakan dengan "${conflict.title}".`;
                instance.setDate([fixedStart, this.form.identity.end.date || fixedStart], false);
                return;
              }
              this.form.identity.end.date = pickedYmd;
              this.endDateInput = this.formatDisplayDate(pickedYmd);
              instance.setDate([fixedStart, pickedYmd], false);
              return;
            }

            if (selectedDates.length === 1) {
              const sYmd = instance.formatDate(selectedDates[0], 'Y-m-d');
              this.form.identity.start.date = sYmd;
              this.form.identity.end.date   = sYmd;
              this.startDateInput = this.formatDisplayDate(sYmd);
              this.endDateInput   = this.formatDisplayDate(sYmd);
            } else if (selectedDates.length === 2) {
              const sYmd = instance.formatDate(selectedDates[0], 'Y-m-d');
              const eYmd = instance.formatDate(selectedDates[1], 'Y-m-d');
              const conflict = this.hasDateConflict(sYmd, eYmd);
              if (conflict) {
                this.calendarError = `Rentang tanggal melewati jadwal "${conflict.title}" (${this.formatDisplayDate(conflict.from)} - ${this.formatDisplayDate(conflict.to)}).`;
                instance.clear();
                this.form.identity.start.date = '';
                this.form.identity.end.date   = '';
                this.startDateInput = '';
                this.endDateInput   = '';
                return;
              }
              this.form.identity.start.date = sYmd;
              this.form.identity.end.date   = eYmd;
              this.startDateInput = this.formatDisplayDate(sYmd);
              this.endDateInput   = this.formatDisplayDate(eYmd);
            }
          }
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

      dropFileToInput(dropEvent, inputEl, callback) {
        const file = dropEvent.dataTransfer?.files?.[0];
        if (!file || !inputEl) return;
        try {
          const dt = new DataTransfer();
          dt.items.add(file);
          inputEl.files = dt.files;
        } catch (err) {}
        callback({ target: inputEl });
      },

      // Foto Wisata (Maks 3 per destinasi, maks 2MB)
      pickWisataPhoto(o, pIdx, e) {
        const idx = this.form.wisata.options.indexOf(o) + 1;
        const f = this.validateImageFile(e, 'Foto Tempat Wisata (Opsi ' + idx + ', Slot ' + (pIdx + 1) + ')');
        if (f) {
          o.photos[pIdx].preview = URL.createObjectURL(f);
          this.hasFileChanges = true;
        } else {
          o.photos[pIdx].preview = '';
        }
      },
      removeWisataPhoto(o, pIdx) {
        o.photos[pIdx].preview = '';
        if (Array.isArray(o.existing_photos)) o.existing_photos[pIdx] = '';
        this.hasFileChanges = true;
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
          this.hasFileChanges = true;
        } else {
          o.photos[pIdx].preview = '';
        }
      },
      removeKaosPhoto(o, pIdx) {
        o.photos[pIdx].preview = '';
        if (Array.isArray(o.existing_photos)) o.existing_photos[pIdx] = '';
        this.hasFileChanges = true;
      },
      pickChartImage(e) {
        const f = this.validateImageFile(e, 'Gambar Size Chart');
        if (f) {
          this.form.kaos.chart_image_preview = URL.createObjectURL(f);
          this.hasFileChanges = true;
        } else {
          this.form.kaos.chart_image_preview = '';
        }
      },
      removeChartImage() {
        this.form.kaos.chart_image_preview = '';
        this.form.kaos.chart_image = '';
        this.hasFileChanges = true;
      },

      // Validasi Form (Semua field wajib kecuali deskripsi yang opsional)
      validate(mode) {
        const f = this.form, e = [];

        if (this.calendarError) {
          e.push({ step: 3, msg: this.calendarError });
        }

        // Khusus edit polling Aktif: hanya validasi batas waktu selesai
        if (this.isContentLocked) {
          if (!f.identity.end.date) {
            e.push({ step: 3, msg: 'Tanggal selesai voting wajib ditentukan.' });
          } else {
            const endTime = f.identity.end.time || '23:59';
            const endDt   = new Date(f.identity.end.date + 'T' + endTime + ':00+07:00');
            if (isNaN(endDt.getTime()) || endDt.getTime() <= Date.now()) {
              e.push({ step: 3, msg: 'Waktu selesai polling harus lebih lambat dari waktu saat ini.' });
            }
            const conflict = this.hasDateConflict(f.identity.start.date, f.identity.end.date);
            if (conflict) {
              e.push({ step: 3, msg: `Rentang tanggal bertabrakan dengan "${conflict.title}".` });
            }
          }
          return e;
        }

        if (this.fileError) {
          e.push({ step: 2, msg: this.fileError });
        }
        if (!f.identity.title.trim()) e.push({ step: 1, msg: 'Judul kegiatan voting wajib diisi.' });
        else if (f.identity.title.trim().length > 100) e.push({ step: 1, msg: 'Judul kegiatan maksimal 100 karakter.' });
        if ((f.identity.description || '').length > 300) e.push({ step: 1, msg: 'Deskripsi kegiatan maksimal 300 karakter.' });

        if (f.identity.start.date && f.identity.end.date) {
          const startStr = f.identity.start.date + 'T' + (f.identity.start.time || '00:00') + ':00+07:00';
          const endStr   = f.identity.end.date + 'T' + (f.identity.end.time || '23:59') + ':00+07:00';
          const startDt  = new Date(startStr);
          const endDt    = new Date(endStr);
          if (isNaN(startDt.getTime()) || isNaN(endDt.getTime())) {
            e.push({ step: 3, msg: 'Format tanggal atau waktu mulai/selesai tidak valid.' });
          } else if (endDt.getTime() <= startDt.getTime()) {
            e.push({ step: 3, msg: 'Waktu selesai polling harus lebih lambat dari waktu mulai polling.' });
          }
        }

        if (mode === 'draft') return e;

        // Validasi strict waktu mulai & selesai saat Jadwalkan (Tahap 3)
        if (!f.identity.start.date || !f.identity.end.date) {
          e.push({ step: 3, msg: 'Tanggal mulai dan tanggal selesai voting wajib dipilih pada Tahap 3 (Waktu & Jadwal).' });
        } else {
          if (f.identity.start.date < this.todayStr) {
            e.push({ step: 3, msg: 'Tanggal mulai tidak boleh berada di masa lalu.' });
          }
          const endTime = f.identity.end.time || '23:59';
          const endDt   = new Date(f.identity.end.date + 'T' + endTime + ':00+07:00');
          if (!isNaN(endDt.getTime()) && endDt.getTime() <= Date.now()) {
            e.push({ step: 3, msg: 'Waktu selesai polling (' + this.formatDisplayDate(f.identity.end.date) + ' ' + endTime + ' WIB) sudah terlewat atau sama dengan waktu saat ini.' });
          }
          const conflict = this.hasDateConflict(f.identity.start.date, f.identity.end.date);
          if (conflict) {
            e.push({ step: 3, msg: `Rentang tanggal bertabrakan dengan "${conflict.title}". Pilih tanggal lain.` });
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
            const jarakVal = String(o.jarak ?? '').trim();
            const jarakRegex = /^(\d+(?:[.,]\d{1,2})?)\s*(km|kilometer|m|meter)?$/i;
            if (!jarakVal) {
              e.push({ step: 2, msg: 'Lengkapi Jarak pada Tempat Wisata Opsi ' + no + '.' });
            } else if (!jarakRegex.test(jarakVal)) {
              e.push({ step: 2, msg: 'Format Jarak pada Tempat Wisata Opsi ' + no + ' harus berupa angka + satuan m/meter atau km/kilometer (contoh: 120 Km atau 500 m).' });
            } else {
              const jm = jarakVal.match(jarakRegex);
              const jNum = parseFloat(jm[1].replace(',', '.'));
              const jUnit = (jm[2] || 'km').toLowerCase();
              const jInKm = (jUnit === 'm' || jUnit === 'meter') ? (jNum / 1000) : jNum;
              if (jInKm > 9999) {
                e.push({ step: 2, msg: 'Jarak pada Tempat Wisata Opsi ' + no + ' maksimal 9999 Km.' });
              }
            }
            const lamaVal = String(o.lama ?? '').trim();
            if (!lamaVal || !/^\d+$/.test(lamaVal)) {
              e.push({ step: 2, msg: 'Lengkapi Lama Perjalanan (Hari) dengan angka bulat pada Tempat Wisata Opsi ' + no + '.' });
            } else if (Number(lamaVal) < 1 || Number(lamaVal) > 365) {
              e.push({ step: 2, msg: 'Lama Perjalanan pada Tempat Wisata Opsi ' + no + ' harus antara 1 sampai 365 Hari.' });
            }
            if (o.biaya === '' || o.biaya === null || o.biaya === undefined || !/^\d+$/.test(String(o.biaya).trim())) {
              e.push({ step: 2, msg: 'Lengkapi Cashback (Rp) dengan angka bulat pada Tempat Wisata Opsi ' + no + '.' });
            } else if (Number(o.biaya) > 100000000) {
              e.push({ step: 2, msg: 'Cashback (Rp) pada Tempat Wisata Opsi ' + no + ' maksimal Rp 100.000.000.' });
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
        if (!this.hasChanges) {
          this.confirmCancel();
          return;
        }
        this.modal = 'cancel';
      },
      resetForm() {
        this.modal = 'reset';
      },
      confirmResetForm() {
        this.modal = null;
        this.startDateInput = '';
        this.endDateInput = '';
        this.calendarError = '';
        if (this._fp) this._fp.clear();
        this.form = {
          identity: {
            title: '',
            description: '',
            start: { time: '00:00', date: '' },
            end:   { time: '23:59', date: '' },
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

        {{-- Segmented Controller Step 1, Step 2 & Step 3 --}}
        <div class="inline-flex flex-wrap rounded-xl bg-gray-100 p-1 border border-grey-1 shadow-xs shrink-0">
          <button type="button"
                  @click="step = 1"
                  :class="step === 1 ? 'bg-primary-1 text-white shadow-sm font-bold' : 'text-grey-deep hover:text-black font-semibold'"
                  class="flex h-9 items-center gap-2 rounded-lg px-3.5 text-xs transition-all cursor-pointer">
            <span class="flex h-5 w-5 items-center justify-center rounded-full text-xs"
                  :class="step === 1 ? 'bg-white/20 text-white' : 'bg-gray-200 text-grey-deep'">1</span>
            <span>Identitas Polling</span>
          </button>

          <button type="button"
                  @click="step = 2"
                  :class="step === 2 ? 'bg-primary-1 text-white shadow-sm font-bold' : 'text-grey-deep hover:text-black font-semibold'"
                  class="flex h-9 items-center gap-2 rounded-lg px-3.5 text-xs transition-all cursor-pointer">
            <span class="flex h-5 w-5 items-center justify-center rounded-full text-xs"
                  :class="step === 2 ? 'bg-white/20 text-white' : 'bg-gray-200 text-grey-deep'">2</span>
            <span>Kategori</span>
          </button>

          <button type="button"
                  @click="step = 3"
                  :class="step === 3 ? 'bg-primary-1 text-white shadow-sm font-bold' : 'text-grey-deep hover:text-black font-semibold'"
                  class="flex h-9 items-center gap-2 rounded-lg px-3.5 text-xs transition-all cursor-pointer">
            <span class="flex h-5 w-5 items-center justify-center rounded-full text-xs"
                  :class="step === 3 ? 'bg-white/20 text-white' : 'bg-gray-200 text-grey-deep'">3</span>
            <span>Waktu &amp; Jadwal</span>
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
           class="fixed top-6 right-6 z-50 max-w-md rounded-xl border border-danger/30 bg-red-50 px-4 py-3 text-xs font-semibold text-danger shadow-modal flex items-start gap-2.5">
        <x-solar-danger-triangle-bold class="h-4 w-4 shrink-0 mt-0.5" />
        <span x-text="fileError" class="flex-1 leading-relaxed"></span>
        <button type="button" @click="fileError = ''" class="text-danger hover:opacity-70 cursor-pointer text-base leading-none">&times;</button>
      </div>

      {{-- ============================================================
           TAHAP 1: IDENTITAS POLLING
           ============================================================ --}}
      <div x-show="step === 1" x-cloak class="space-y-6">
        <template x-if="isContentLocked">
          <div class="rounded-xl border border-primary-1/20 bg-primary-3/40 p-4 text-xs text-primary-1 font-medium">
            Polling ini sedang <strong>Aktif</strong>. Judul, deskripsi, dan seluruh opsi dikunci agar suara yang masuk tetap valid. Silakan buka <strong>Tahap 3 (Waktu &amp; Jadwal)</strong> untuk memperpanjang batas waktu selesai.
          </div>
        </template>

        <x-card variant="panel" class="p-7">
          <div class="border-b border-grey-1 pb-4">
            <h2 class="text-base font-bold text-black">Informasi Umum Polling</h2>
            <p class="mt-0.5 text-xs text-grey-2">Tentukan judul kegiatan dan petunjuk singkat untuk pemilih.</p>
          </div>

          <div class="mt-6 space-y-5">
            {{-- Judul Kegiatan --}}
            <div>
              <div class="flex items-center justify-between mb-1.5">
                <label class="{{ $label }} mb-0">Judul Kegiatan Polling</label>
                <span class="text-[11px] text-grey-2" x-text="(form.identity.title || '').length + '/100'"></span>
              </div>
              <input type="text" x-model="form.identity.title" maxlength="100" :disabled="isContentLocked"
                     class="{{ $input }} disabled:bg-gray-100 disabled:text-grey-deep"
                     placeholder="Tuliskan judul kegiatan (maks. 100 karakter)...">
            </div>

            {{-- Deskripsi Panduan --}}
            <div>
              <div class="flex items-center justify-between mb-1.5">
                <label class="{{ $label }} mb-0">Deskripsi dan Info Tambahan <span class="text-grey-2 font-normal">(opsional)</span></label>
                <span class="text-[11px] text-grey-2" x-text="(form.identity.description || '').length + '/300'"></span>
              </div>
              <textarea x-model="form.identity.description" maxlength="300" rows="3" :disabled="isContentLocked"
                        class="{{ $input }} resize-none disabled:bg-gray-100 disabled:text-grey-deep"
                        placeholder="Tuliskan latar belakang kegiatan, ketentuan pemilihan, atau catatan penting (maks. 300 karakter)..."></textarea>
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
        <template x-if="isContentLocked">
          <div class="rounded-xl border border-primary-1/20 bg-primary-3/40 p-4 text-xs text-primary-1 font-medium">
            Polling ini sedang <strong>Aktif</strong>. Seluruh kategori dan opsi pilihan dikunci agar suara yang masuk tetap valid.
          </div>
        </template>

        <div class="space-y-6" :class="isContentLocked ? 'opacity-65 pointer-events-none select-none' : ''">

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

                {{--Info Jarak, Lama Perjalanan & Cashback--}}
                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                  <div>
                    <label class="{{ $label }}">Jarak</label>
                    <input type="text" maxlength="30" x-model="o.jarak" class="{{ $input }}" placeholder="Contoh: 120 Km atau 500 m">
                  </div>
                  <div>
                    <label class="{{ $label }}">Lama Perjalanan (Hari)</label>
                    <input type="text" inputmode="numeric" maxlength="3" x-model="o.lama"
                           @input="o.lama = String(o.lama || '').replace(/\D/g, '').slice(0, 3);"
                           class="{{ $input }}" placeholder="Contoh: 2 (dalam Hari)">
                  </div>
                  <div>
                    <label class="{{ $label }}">Cashback (Rp)</label>
                    <input type="text" inputmode="numeric" maxlength="14"
                           :value="o.biaya !== '' && o.biaya !== null && o.biaya !== undefined ? 'Rp ' + Number(o.biaya).toLocaleString('id-ID') : ''"
                           x-on:input="let v = $event.target.value.replace(/\D/g, '').slice(0, 9); if (Number(v) > 100000000) v = '100000000'; o.biaya = v; $event.target.value = v !== '' ? 'Rp ' + Number(v).toLocaleString('id-ID') : '';"
                           class="{{ $input }}" placeholder="Contoh: Rp 500.000 (maks. Rp 100.000.000)">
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
                    <label class="{{ $label }} mb-0">Foto Destinasi Wisata <span class="text-danger">*</span> <span class="text-grey-2 font-normal">(JPG/JPEG/PNG/WEBP maks. 2 MB, wajib min. 1 foto)</span></label>
                  </div>

                  <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <template x-for="(p, pIdx) in o.photos" :key="pIdx">
                      <div class="relative">
                        <label x-data="{ dragging: false }"
                               @dragover.prevent="dragging = true"
                               @dragleave.prevent="dragging = false"
                               @drop.prevent="dragging = false; dropFileToInput($event, $el.querySelector('input[type=file]'), (ev) => pickWisataPhoto(o, pIdx, ev))"
                               :class="dragging ? 'bg-primary-3/30 ring-2 ring-primary-1/30' : 'bg-white'"
                               class="flex h-28 cursor-pointer items-center justify-center rounded-xl border border-dashed border-primary-1 hover:bg-primary-3/10 transition-colors overflow-hidden">
                          <template x-if="p.preview">
                            <img :src="p.preview" class="h-full w-full object-cover" alt="Foto Wisata">
                          </template>
                          <div x-show="!p.preview" class="text-center p-2 text-grey-2">
                            <x-solar-camera-linear class="mx-auto h-5 w-5 text-primary-1 mb-1" />
                            <span class="block text-xs font-semibold text-primary-1" x-text="'Foto ' + (pIdx + 1)"></span>
                            <span class="text-xs text-grey-2">Klik atau seret foto</span>
                          </div>
                          <input type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="hidden"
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
              <label class="{{ $label }}">Berkas Gambar Panduan Ukuran (Size Chart) <span class="text-danger">*</span> <span class="text-grey-2 font-normal">(JPG/JPEG/PNG/WEBP maks. 2 MB)</span></label>
              <div class="relative">
                <label x-data="{ dragging: false }"
                       @dragover.prevent="dragging = true"
                       @dragleave.prevent="dragging = false"
                       @drop.prevent="dragging = false; dropFileToInput($event, $el.querySelector('input[type=file]'), (ev) => pickChartImage(ev))"
                       :class="dragging ? 'bg-primary-3/30 ring-2 ring-primary-1/30' : 'bg-white'"
                       class="flex h-40 cursor-pointer items-center justify-center rounded-xl border border-dashed border-primary-1 hover:bg-primary-3/10 transition-colors overflow-hidden">
                  <template x-if="form.kaos.chart_image_preview">
                    <img :src="form.kaos.chart_image_preview" class="h-full w-full object-contain p-2" alt="Preview Chart">
                  </template>
                  <div x-show="!form.kaos.chart_image_preview" class="text-center p-3">
                    <x-solar-gallery-add-linear class="mx-auto h-6 w-6 text-primary-1 mb-1" />
                    <span class="block text-xs font-semibold text-primary-1">Pilih gambar panduan ukuran (JPG/JPEG/PNG/WEBP maks. 2 MB, wajib)</span>
                  </div>
                  <input type="file" name="kaos_chart_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="hidden" @change="pickChartImage($event)">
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
                          <label x-data="{ dragging: false }"
                                 @dragover.prevent="dragging = true"
                                 @dragleave.prevent="dragging = false"
                                 @drop.prevent="dragging = false; dropFileToInput($event, $el.querySelector('input[type=file]'), (ev) => pickKaosPhoto(o, kpIdx, ev))"
                                 :class="dragging ? 'bg-primary-3/30 ring-2 ring-primary-1/30' : 'bg-white'"
                                 class="flex h-24 cursor-pointer items-center justify-center rounded-xl border border-dashed border-primary-1 hover:bg-primary-3/10 transition-colors overflow-hidden">
                            <template x-if="kp.preview">
                              <img :src="kp.preview" class="h-full w-full object-cover" alt="Mockup Kaos">
                            </template>
                            <div x-show="!kp.preview" class="text-center p-1 text-grey-2">
                              <x-solar-camera-linear class="mx-auto h-4 w-4 text-primary-1 mb-0.5" />
                              <span class="block text-xs font-semibold text-primary-1" x-text="'Foto ' + (kpIdx + 1)"></span>
                            </div>
                            <input type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="hidden"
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
        </div>

        {{-- Navigasi Tahap 2 --}}
        <div class="flex justify-between items-center pt-2">
          <button type="button" @click="step = 1" class="btn-secondary h-10 px-5 text-sm font-semibold">
            <x-solar-arrow-left-linear class="h-4 w-4" />
            <span>Kembali ke Identitas</span>
          </button>
          <button type="button" @click="step = 3" class="btn-primary h-10 px-6 text-xs font-semibold">
            <x-solar-arrow-right-linear class="h-4 w-4" />
            <span>Lanjut ke Waktu &amp; Jadwal</span>
          </button>
        </div>

      </div>

      {{-- ============================================================
           TAHAP 3: WAKTU & JADWAL (KALENDER TERJADWAL)
           ============================================================ --}}
      <div x-show="step === 3" x-cloak class="space-y-6">
        <template x-if="isContentLocked">
          <div class="rounded-xl border border-primary-1/20 bg-primary-3/40 p-4 text-xs text-primary-1 font-medium">
            Polling ini sedang <strong>Aktif</strong>. Tanggal mulai dan jam mulai dikunci — Anda hanya dapat memperpanjang <strong>Tanggal Selesai</strong> dan <strong>Jam Selesai</strong>.
          </div>
        </template>

        <x-card variant="panel" class="p-7 space-y-6">
          <div class="border-b border-grey-1 pb-4">
            <h2 class="text-base font-bold text-black">Waktu &amp; Jadwal Pelaksanaan</h2>
            <p class="mt-0.5 text-xs text-grey-2">Ketik rentang tanggal secara langsung atau klik rentang tanggal pada kalender. Tanggal yang sudah dipakai polling lain otomatis dinonaktifkan.</p>
          </div>

          {{-- 1. Kolom Input Tanggal Mulai & Selesai (Bisa diketik langsung & sinkron dengan kalender) --}}
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="{{ $label }}">Tanggal Mulai <span class="text-grey-2 font-normal">(DD/MM/YYYY)</span></label>
              <input type="text"
                     x-model="startDateInput"
                     :disabled="isContentLocked"
                     @input="onDateInputType()"
                     @change="syncCalendarFromInputs()"
                     @blur="syncCalendarFromInputs()"
                     placeholder="Contoh: 05/12/2026"
                     class="{{ $input }} disabled:bg-gray-100 disabled:text-grey-deep">
            </div>
            <div>
              <label class="{{ $label }}">Tanggal Selesai <span class="text-grey-2 font-normal">(DD/MM/YYYY)</span></label>
              <input type="text"
                     x-model="endDateInput"
                     @input="onDateInputType()"
                     @change="syncCalendarFromInputs()"
                     @blur="syncCalendarFromInputs()"
                     placeholder="Contoh: 07/12/2026"
                     class="{{ $input }}">
            </div>
          </div>

          <div x-show="calendarError" x-cloak class="rounded-xl border border-danger/30 bg-red-50 px-4 py-3 text-xs font-medium text-danger" x-text="calendarError"></div>

          {{-- 2. Kalender Visual Inline (Flatpickr Range) --}}
          <div class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <span class="text-xs font-semibold text-black">Pilih Rentang Tanggal di Kalender</span>
              <div class="flex flex-wrap items-center gap-3 text-[11px] text-grey-deep">
                <span class="inline-flex items-center gap-1.5">
                  <span class="h-2.5 w-2.5 rounded-xs bg-primary-1 inline-block"></span>
                  Dipilih
                </span>
                <span class="inline-flex items-center gap-1.5">
                  <span class="h-2.5 w-2.5 rounded-xs bg-red-100 border border-red-300 inline-block"></span>
                  Sudah Terpakai
                </span>
              </div>
            </div>

            <div x-ref="calendarContainer" class="vonic-calendar-wrap"></div>

            <template x-if="occupiedRanges.length > 0">
              <div class="rounded-xl bg-gray-50/80 border border-grey-1/70 p-3.5 text-[11px] text-grey-deep space-y-1">
                <p class="font-semibold text-black">Jadwal polling yang sudah terisi:</p>
                <div class="flex flex-wrap gap-2 pt-1">
                  <template x-for="r in occupiedRanges" :key="r.id">
                    <span class="inline-flex items-center gap-1.5 rounded-md bg-white border border-grey-1 px-2.5 py-1 text-[11px] text-grey-dark">
                      <span class="font-semibold text-black" x-text="r.title"></span>
                      <span x-text="'(' + formatDisplayDate(r.from) + ' - ' + formatDisplayDate(r.to) + ')'"></span>
                    </span>
                  </template>
                </div>
              </div>
            </template>
          </div>

          {{-- 3. Jam Mulai & Jam Selesai (Model UI Disederhanakan) --}}
          <div class="border-t border-grey-1 pt-5">
            <label class="{{ $label }}">Pengaturan Jam Operasional (WIB)</label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div :class="isContentLocked ? 'opacity-60 pointer-events-none' : ''">
                <span class="block text-xs text-grey-deep mb-1">Jam Mulai (WIB)</span>
                <x-timepicker x-model="form.identity.start.time" placeholder="00:00" />
              </div>
              <div>
                <span class="block text-xs text-grey-deep mb-1">Jam Selesai (WIB)</span>
                <x-timepicker x-model="form.identity.end.time" placeholder="23:59" />
              </div>
            </div>
          </div>
        </x-card>

        {{-- Navigasi Kembali ke Tahap 2 --}}
        <div class="flex justify-between items-center pt-2">
          <button type="button" @click="step = 2" class="btn-secondary h-10 px-5 text-sm font-semibold">
            <x-solar-arrow-left-linear class="h-4 w-4" />
            <span>Kembali ke Kategori</span>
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
          <template x-if="isEditingPublished">
            <button type="button"
                    @click="submit('publish')"
                    :disabled="!hasChanges || submitting"
                    class="btn-primary h-11 w-full text-sm font-bold shadow-primary-glow disabled:opacity-50 disabled:cursor-not-allowed">
              <x-solar-diskette-linear class="h-4 w-4" />
              <span x-text="submitting ? 'Menyimpan...' : 'Simpan Perubahan'">Simpan Perubahan</span>
            </button>
          </template>
          <template x-if="!isEditingPublished">
            <button type="button"
                    @click="askPublish()"
                    :disabled="submitting"
                    class="btn-primary h-11 w-full text-sm font-bold shadow-primary-glow disabled:opacity-50 disabled:cursor-not-allowed">
              <x-solar-upload-linear class="h-4 w-4" />
              <span x-text="form.identity.start.date === todayStr ? 'Jadwalkan & Aktifkan Hari Ini' : 'Jadwalkan Polling'">Jadwalkan Polling</span>
            </button>
          </template>

          <button type="button"
                  x-show="!isEditingPublished"
                  @click="submit('draft')"
                  class="btn-secondary h-11 w-full text-sm font-semibold">
            <x-solar-diskette-linear class="h-4 w-4 text-primary-1" />
            <span>Simpan sebagai Draft</span>
          </button>

          <button type="button"
                  x-show="!isEditingPublished"
                  @click="resetForm()"
                  class="btn-danger h-10 w-full text-xs font-semibold">
            <x-solar-restart-linear class="h-4 w-4" />
            <span>Reset Form Ulang</span>
          </button>
        </div>

        <div class="mt-4 pt-3 border-t border-grey-1 text-xs text-grey-2 leading-relaxed">
          <p><span class="font-bold text-black">Catatan:</span> Polling akan otomatis aktif sesuai tanggal mulai dan jam yang Anda jadwalkan.</p>
        </div>
      </x-card>

      {{-- Ringkasan Status Tahapan --}}
      <x-card variant="panel" class="p-4 bg-gray-50/60">
        <span class="text-xs font-bold text-grey-deep uppercase tracking-wider block mb-2">Progres Form:</span>
        <div class="space-y-2 text-xs">
          <div class="flex items-center justify-between">
            <span class="text-black">1. Identitas Polling</span>
            <span class="font-bold" :class="form.identity.title ? 'text-emerald-600' : 'text-grey-2'"
                  x-text="form.identity.title ? 'Lengkap' : 'Kosong'"></span>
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
          <div class="flex items-center justify-between">
            <span class="text-black">5. Waktu &amp; Jadwal</span>
            <span class="font-bold" :class="(form.identity.start.date && form.identity.end.date) ? 'text-emerald-600' : 'text-amber-500'"
                  x-text="(form.identity.start.date && form.identity.end.date) ? 'Terjadwal' : 'Belum dipilih'"></span>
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
    <div class="w-full max-w-[380px] rounded-lg bg-white p-6 shadow-modal"
         x-on:click.outside="modal = null">

      {{-- Modal: Batalkan / Keluar --}}
      <template x-if="modal === 'cancel'">
        <div>
          <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-sm bg-rose-50 border border-danger/20">
            <x-solar-close-circle-linear class="h-6 w-6 text-danger" />
          </div>
          <h3 class="text-center text-sm font-bold text-black"
              x-text="isEditingPublished ? 'Keluar Tanpa Menyimpan Perubahan?' : 'Batalkan Pembuatan Polling?'">Batalkan Pembuatan Polling?</h3>
          <p class="mt-2 text-center text-xs text-grey-deep leading-relaxed"
             x-text="isEditingPublished
               ? 'Perubahan yang belum disimpan akan diabaikan. Data polling yang sudah tersimpan tetap aman.'
               : 'Anda akan diarahkan kembali ke halaman daftar polling. Semua isian yang belum disimpan akan hilang.'"></p>
          <div class="mt-5 flex justify-center gap-2">
            <button type="button" class="btn-secondary h-9 px-4 text-xs font-semibold" x-on:click="modal = null"
                    x-text="isEditingPublished ? 'Tetap di Halaman' : 'Kembali'">Kembali</button>
            <button type="button" class="btn-danger h-9 px-4 text-xs font-semibold" x-on:click="confirmCancel()"
                    x-text="isEditingPublished ? 'Ya, Keluar' : 'Ya, Batalkan'">Ya, Batalkan</button>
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

      {{-- Modal: Jadwalkan / Perpanjang Polling --}}
      <template x-if="modal === 'publish'">
        <div>
          <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-primary-3/30 border border-primary-1/20">
            <x-solar-upload-linear class="h-6 w-6 text-primary-1" />
          </div>
          <h3 class="text-center text-sm font-bold text-black"
              x-text="isContentLocked ? 'Perpanjang Batas Waktu Polling?' : (form.identity.start.date === todayStr ? 'Jadwalkan &amp; Aktifkan Hari Ini?' : 'Jadwalkan Polling Ini?')">Jadwalkan Polling Ini?</h3>
          <p class="mt-2 text-center text-xs text-grey-deep leading-relaxed"
             x-text="isContentLocked
               ? ('Batas waktu selesai akan diperpanjang hingga ' + formatDisplayDate(form.identity.end.date) + ' pukul ' + (form.identity.end.time || '23:59') + ' WIB.')
               : (form.identity.start.date === todayStr
                 ? ('Polling akan langsung aktif dan tampil ke peserta hari ini sampai ' + formatDisplayDate(form.identity.end.date) + ' pukul ' + (form.identity.end.time || '23:59') + ' WIB.')
                 : ('Polling akan tampil ke peserta mulai ' + (formatDisplayDate(form.identity.start.date) || '-') + ' pukul ' + (form.identity.start.time || '00:00') + ' WIB hingga ' + (formatDisplayDate(form.identity.end.date) || '-') + ' pukul ' + (form.identity.end.time || '23:59') + ' WIB.'))"></p>
          <div class="mt-3 rounded-xl bg-primary-3/20 border border-primary-1/20 px-3 py-2.5">
            <p class="text-center text-xs text-primary-1 font-medium"
               x-text="form.identity.start.date === todayStr && !isContentLocked
                 ? 'Catatan: Polling hari ini berjalan hingga jam selesai yang Anda tentukan (mis. 23:59 WIB).'
                 : 'Polling Terjadwal masih dapat diedit sebelum waktu mulai tiba; setelah Aktif, opsi akan dikunci.'"></p>
          </div>
          <div class="mt-5 flex justify-center gap-2">
            <button type="button" class="btn-secondary h-9 px-4 text-xs font-semibold" x-on:click="modal = null">Periksa Lagi</button>
            <button type="button" class="btn-primary h-9 px-5 text-xs font-semibold" x-on:click="submit('publish')"
                    x-text="isContentLocked ? 'Ya, Perpanjang' : (form.identity.start.date === todayStr ? 'Ya, Aktifkan Hari Ini' : 'Ya, Jadwalkan')">Ya, Jadwalkan</button>
          </div>
        </div>
      </template>

    </div>
  </div>

</form>
@endsection


