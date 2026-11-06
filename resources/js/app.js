/*
 * Modal & bottom sheet: focus moves into the panel, Tab is trapped, Esc closes,
 * and focus returns to the element that opened it (docs/04-DESIGN.md §7, §11).
 *
 * Satu instance Alpine untuk seluruh situs, disediakan Livewire (skripnya
 * selalu dimuat lewat `@livewireScripts` di layout). Menyalakan Alpine sendiri
 * membuat `$wire`, `wire:model`, dan `@entangle` mati, jadi komponen kita
 * cukup didaftarkan pada `alpine:init`.
 */
document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine;

    /*
     * Daftar isi halaman dokumen: sorot bab yang sedang dibaca.
     * IntersectionObserver dipakai supaya tidak ada listener scroll per piksel.
     */
    Alpine.data('docToc', (ids) => ({
        active: Array.isArray(ids) && ids.length > 0 ? ids[0] : null,

        init() {
            const sections = (ids ?? [])
                .map((id) => document.getElementById(id))
                .filter((element) => element !== null);

            if (sections.length === 0 || !('IntersectionObserver' in window)) {
                return;
            }

            const observer = new IntersectionObserver(
                (entries) => {
                    const visible = entries
                        .filter((entry) => entry.isIntersecting)
                        .sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);

                    if (visible.length > 0) {
                        this.active = visible[0].target.id;
                    }
                },
                { rootMargin: '-96px 0px -62% 0px', threshold: 0 },
            );

            sections.forEach((section) => observer.observe(section));
        },
    }));

    Alpine.data('modal', () => ({
        open: false,
        trigger: null,

        show() {
            this.trigger = document.activeElement;
            this.open = true;
            document.documentElement.style.overflow = 'hidden';
            this.$nextTick(() => this.$refs.panel?.focus());
        },

        close() {
            this.open = false;
            document.documentElement.style.overflow = '';
            this.trigger?.focus?.();
        },

        trapTab(event) {
            const panel = this.$refs.panel;

            if (!panel) {
                return;
            }

            const focusable = panel.querySelectorAll(
                'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])',
            );

            if (focusable.length === 0) {
                return;
            }

            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },
    }));

    /*
     * Toast: dismissible and self-hiding, 5 s by default (docs/04-DESIGN.md §7).
     */
    Alpine.data('toast', (duration = 5000) => ({
        open: true,

        init() {
            if (duration > 0) {
                setTimeout(() => (this.open = false), duration);
            }
        },

        dismiss() {
            this.open = false;
        },
    }));

    /*
     * Tabs: role="tablist" with roving focus and arrow-key navigation
     * (docs/04-DESIGN.md §7). Panels are rendered by x-tabs.panel.
     */
    Alpine.data('tabs', (initial) => ({
        active: initial,

        select(id) {
            this.active = id;
        },

        onKeydown(event) {
            const tabs = [...this.$el.querySelectorAll('[role="tab"]')];
            const current = tabs.indexOf(document.activeElement);

            if (current < 0) {
                return;
            }

            const moves = {
                ArrowRight: (current + 1) % tabs.length,
                ArrowLeft: (current - 1 + tabs.length) % tabs.length,
                Home: 0,
                End: tabs.length - 1,
            };

            if (!(event.key in moves)) {
                return;
            }

            event.preventDefault();
            tabs[moves[event.key]].focus();
            this.active = tabs[moves[event.key]].dataset.tab;
        },
    }));

    /*
     * Kolom password (F-01, F-02): tombol tampil/sembunyi dan syarat kekuatan
     * yang berubah saat diketik. Dipakai x-password-input.
     */
    Alpine.data('passwordField', (value = '') => ({
        show: false,
        value,

        get hasLength() {
            return this.value.length >= 8;
        },

        get hasLetter() {
            return /[a-zA-Z]/.test(this.value);
        },

        get hasNumber() {
            return /\d/.test(this.value);
        },
    }));

    /*
     * Pemilih tanggal & waktu elegan (Kalender TemuKampus):
     * UI kalender modern, simpel, dan rapi dalam bahasa Indonesia
     * dengan pemilih jam/menit, preset waktu cepat, navigasi bulan/tahun,
     * serta sinkronisasi otomatis ke form wizard acara.
     */
    Alpine.data('datetimePicker', ({ field = '', initialValue = '' } = {}) => ({
        open: false,
        hourMenuOpen: false,
        minuteMenuOpen: false,
        field,
        value: initialValue || '',
        viewYear: new Date().getFullYear(),
        viewMonth: new Date().getMonth(),
        selectedDate: '',
        selectedHour: '09',
        selectedMinute: '00',
        monthNames: [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ],

        init() {
            if (this.form && this.field && this.form[this.field]) {
                this.value = this.form[this.field];
            }

            if (this.value) {
                this.parseValue(this.value);
            } else {
                const now = new Date();
                this.viewYear = now.getFullYear();
                this.viewMonth = now.getMonth();
            }

            if (this.form && this.field) {
                this.$watch(`form.${this.field}`, (newVal) => {
                    if (newVal !== this.value) {
                        this.value = newVal || '';
                        if (this.value) {
                            this.parseValue(this.value);
                        } else {
                            this.selectedDate = '';
                        }
                    }
                });
            }
        },

        parseValue(val) {
            if (!val || typeof val !== 'string') return;
            const parts = val.replace(' ', 'T').split('T');
            if (parts[0]) {
                const dateParts = parts[0].split('-');
                if (dateParts.length === 3) {
                    this.selectedDate = parts[0];
                    const y = parseInt(dateParts[0], 10);
                    const m = parseInt(dateParts[1], 10) - 1;
                    if (!Number.isNaN(y) && !Number.isNaN(m)) {
                        this.viewYear = y;
                        this.viewMonth = m;
                    }
                }
            }
            if (parts[1]) {
                const timeParts = parts[1].split(':');
                this.selectedHour = timeParts[0] ? timeParts[0].padStart(2, '0') : '09';
                this.selectedMinute = timeParts[1] ? timeParts[1].padStart(2, '0') : '00';
            }
        },

        toggle() {
            this.open = !this.open;
            this.hourMenuOpen = false;
            this.minuteMenuOpen = false;
            if (this.open && this.selectedDate) {
                const parts = this.selectedDate.split('-');
                if (parts.length === 3) {
                    this.viewYear = parseInt(parts[0], 10);
                    this.viewMonth = parseInt(parts[1], 10) - 1;
                }
            }
        },

        get formattedDate() {
            if (!this.selectedDate) return '';
            const parts = this.selectedDate.split('-');
            if (parts.length !== 3) return '';
            const y = parseInt(parts[0], 10);
            const m = parseInt(parts[1], 10) - 1;
            const d = parseInt(parts[2], 10);
            const dt = new Date(y, m, d);
            if (Number.isNaN(dt.getTime())) return '';
            const dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
            return `${dayNames[dt.getDay()]}, ${d} ${this.monthNames[m]} ${y}`;
        },

        get formattedTime() {
            return `${this.selectedHour}:${this.selectedMinute}`;
        },

        get monthYearLabel() {
            return `${this.monthNames[this.viewMonth]} ${this.viewYear}`;
        },

        get availableYears() {
            const currentYear = new Date().getFullYear();
            const years = [];
            for (let y = currentYear - 1; y <= currentYear + 6; y++) {
                years.push(y);
            }
            return years;
        },

        get calendarDays() {
            const days = [];
            const firstDayOfMonth = new Date(this.viewYear, this.viewMonth, 1);
            const lastDayOfMonth = new Date(this.viewYear, this.viewMonth + 1, 0);

            const startDay = firstDayOfMonth.getDay();
            const prevDaysCount = (startDay + 6) % 7;

            const prevMonthLastDate = new Date(this.viewYear, this.viewMonth, 0).getDate();
            const prevMonth = this.viewMonth === 0 ? 11 : this.viewMonth - 1;
            const prevYear = this.viewMonth === 0 ? this.viewYear - 1 : this.viewYear;

            for (let i = prevDaysCount - 1; i >= 0; i--) {
                const dayNum = prevMonthLastDate - i;
                const iso = `${prevYear}-${String(prevMonth + 1).padStart(2, '0')}-${String(dayNum).padStart(2, '0')}`;
                days.push({
                    day: dayNum,
                    iso,
                    isCurrentMonth: false,
                    isToday: this.isTodayIso(iso),
                    isSelected: this.selectedDate === iso,
                });
            }

            const todayIso = this.getTodayIso();
            for (let d = 1; d <= lastDayOfMonth.getDate(); d++) {
                const iso = `${this.viewYear}-${String(this.viewMonth + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
                days.push({
                    day: d,
                    iso,
                    isCurrentMonth: true,
                    isToday: iso === todayIso,
                    isSelected: this.selectedDate === iso,
                });
            }

            const totalCells = days.length > 35 ? 42 : 35;
            const nextDaysCount = totalCells - days.length;
            const nextMonth = this.viewMonth === 11 ? 0 : this.viewMonth + 1;
            const nextYear = this.viewMonth === 11 ? this.viewYear + 1 : this.viewYear;

            for (let d = 1; d <= nextDaysCount; d++) {
                const iso = `${nextYear}-${String(nextMonth + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
                days.push({
                    day: d,
                    iso,
                    isCurrentMonth: false,
                    isToday: this.isTodayIso(iso),
                    isSelected: this.selectedDate === iso,
                });
            }

            return days;
        },

        getTodayIso() {
            const now = new Date();
            return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
        },

        isTodayIso(iso) {
            return iso === this.getTodayIso();
        },

        prevMonth() {
            if (this.viewMonth === 0) {
                this.viewMonth = 11;
                this.viewYear--;
            } else {
                this.viewMonth--;
            }
        },

        nextMonth() {
            if (this.viewMonth === 11) {
                this.viewMonth = 0;
                this.viewYear++;
            } else {
                this.viewMonth++;
            }
        },

        selectDate(iso) {
            this.selectedDate = iso;
            const parts = iso.split('-');
            this.viewYear = parseInt(parts[0], 10);
            this.viewMonth = parseInt(parts[1], 10) - 1;
            this.commit();
        },

        setTime(hour, minute) {
            this.selectedHour = String(hour).padStart(2, '0');
            this.selectedMinute = String(minute).padStart(2, '0');
            if (!this.selectedDate) {
                this.selectedDate = this.getTodayIso();
            }
            this.commit();
        },

        updateTime() {
            if (!this.selectedDate) {
                this.selectedDate = this.getTodayIso();
            }
            this.commit();
        },

        commit() {
            if (!this.selectedDate) {
                this.value = '';
            } else {
                this.value = `${this.selectedDate}T${this.selectedHour}:${this.selectedMinute}`;
            }

            if (this.form && this.field) {
                this.form[this.field] = this.value;
                if (typeof this.clearError === 'function') {
                    this.clearError(this.field);
                }
            }

            this.$dispatch('input', this.value);
            this.$dispatch('change', this.value);
        },

        selectToday() {
            const now = new Date();
            this.viewYear = now.getFullYear();
            this.viewMonth = now.getMonth();
            this.selectedDate = this.getTodayIso();
            this.selectedHour = String(now.getHours()).padStart(2, '0');
            this.selectedMinute = String(Math.floor(now.getMinutes() / 5) * 5).padStart(2, '0');
            this.commit();
        },

        clear() {
            this.selectedDate = '';
            this.value = '';
            if (this.form && this.field) {
                this.form[this.field] = '';
            }
            this.$dispatch('input', '');
            this.$dispatch('change', '');
        },

        stepHour(delta) {
            let h = parseInt(this.selectedHour, 10) + delta;
            if (h < 0) h = 23;
            if (h > 23) h = 0;
            this.selectedHour = String(h).padStart(2, '0');
            this.updateTime();
        },

        stepMinute(delta) {
            let m = parseInt(this.selectedMinute, 10) + delta;
            if (m < 0) m = 55;
            if (m > 55) m = 0;
            this.selectedMinute = String(m).padStart(2, '0');
            this.updateTime();
        },

        setHour(h) {
            this.selectedHour = String(h).padStart(2, '0');
            this.hourMenuOpen = false;
            this.updateTime();
        },

        setMinute(m) {
            this.selectedMinute = String(m).padStart(2, '0');
            this.minuteMenuOpen = false;
            this.updateTime();
        },

        get allHours() {
            return Array.from({ length: 24 }, (_, i) => String(i).padStart(2, '0'));
        },

        get allMinutes() {
            return ['00', '05', '10', '15', '20', '25', '30', '35', '40', '45', '50', '55'];
        },

        apply() {
            this.commit();
            this.hourMenuOpen = false;
            this.minuteMenuOpen = false;
            this.open = false;
        },
    }));

        /*
         * Pemotong foto profil (F-05) dengan angka / zoom slider, geser untuk
         * mengatur posisi, ekspor persegi 512×512 WebP ke POST /profil/avatar.
         * Klien tidak menahan data: hanya gambar hasil crop yang dikirim.
         */
        Alpine.data('avatarCropper', (i18n = {}, hasAvatar = false) => ({
                src: null,
                img: null,
                boxW: 0,
                boxH: 0,
                zoom: 1,
                panX: 0,
                panY: 0,
                drag: null,
                saving: false,
                error: null,
                hasCurrentAvatar: hasAvatar,

            get coverScale() {
                if (!this.img || !this.boxW || !this.boxH) {
                    return 1;
                }

                return Math.max(this.boxW / this.img.naturalWidth, this.boxH / this.img.naturalHeight);
            },

            get maxPanX() {
                return Math.max(0, (this.boxW / 2) * (this.zoom - 1));
            },

            get maxPanY() {
                return Math.max(0, (this.boxH / 2) * (this.zoom - 1));
            },

            get transform() {
                return `translate(${this.panX}px, ${this.panY}px) scale(${this.zoom})`;
            },

            measure() {
                const box = this.$refs.preview;
                if (box) {
                    this.boxW = box.clientWidth;
                    this.boxH = box.clientHeight;
                }
                this.clampPan();
            },

            clampPan() {
                this.panX = Math.min(this.maxPanX, Math.max(-this.maxPanX, this.panX));
                this.panY = Math.min(this.maxPanY, Math.max(-this.maxPanY, this.panY));
            },

            pick(event) {
                const file = event.target.files && event.target.files[0];
                if (!file) {
                    return;
                }

                this.error = null;

                if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
                    this.error = i18n.invalid || 'File harus gambar JPG, PNG, atau WebP.';

                    return;
                }

                if (file.size > 4 * 1024 * 1024) {
                    this.error = i18n.tooLarge || 'Foto maksimal 4 MB.';

                    return;
                }

                const reader = new FileReader();
                reader.onload = (ev) => {
                    const image = new Image();
                    image.onload = () => {
                        this.img = image;
                        this.zoom = 1;
                        this.panX = 0;
                        this.panY = 0;
                        this.src = ev.target.result;
                        this.$nextTick(() => {
                            this.measure();
                            this.$refs.preview.focus();
                        });
                    };
                    image.src = ev.target.result;
                };
                reader.readAsDataURL(file);
                event.target.value = '';
            },

            startDrag(event) {
                if (!this.img) {
                    return;
                }

                this.drag = {
                    x: event.clientX - this.panX,
                    y: event.clientY - this.panY,
                };
                event.currentTarget.setPointerCapture(event.pointerId);
            },

            moveDrag(event) {
                if (!this.drag) {
                    return;
                }

                this.panX = event.clientX - this.drag.x;
                this.panY = event.clientY - this.drag.y;
                this.clampPan();
            },

            endDrag() {
                this.drag = null;
            },

            save() {
                if (!this.img || this.saving) {
                    return;
                }

                this.saving = true;
                this.error = null;

                const size = 512;
                const canvas = document.createElement('canvas');
                canvas.width = size;
                canvas.height = size;

                const ctx = canvas.getContext('2d');
                const scale = this.coverScale;
                const zoom = this.zoom;

                // Wilayah sumber yang terlihat di kotak pratinjau (piksel asli).
                const sw = Math.min(this.boxW / (zoom * scale), this.img.naturalWidth);
                const sh = Math.min(this.boxH / (zoom * scale), this.img.naturalHeight);
                const sx = this.img.naturalWidth / 2 - (this.boxW / 2 - this.panX) / (zoom * scale);
                const sy = this.img.naturalHeight / 2 - (this.boxH / 2 - this.panY) / (zoom * scale);
                const clampedX = Math.min(Math.max(sx, 0), this.img.naturalWidth - sw);
                const clampedY = Math.min(Math.max(sy, 0), this.img.naturalHeight - sh);

                ctx.drawImage(this.img, clampedX, clampedY, sw, sh, 0, 0, size, size);

                canvas.toBlob((blob) => {
                    if (!blob) {
                        this.saving = false;
                        this.error = i18n.failed || 'Gagal memproses foto.';

                        return;
                    }

                    const fd = new FormData();
                    fd.append('avatar', blob, 'avatar.webp');

                    fetch(this.$el.dataset.action || '/profil/avatar', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                            Accept: 'application/json',
                        },
                        body: fd,
                    })
                        .then((res) => {
                            if (res.ok) {
                                window.location.reload();

                                return;
                            }

                            return res.json().then((data) => {
                                throw Object.assign(new Error('upload-failed'), { body: data });
                            });
                        })
                        .catch((err) => {
                            const msg = err.body?.errors?.avatar?.[0]
                                || err.body?.message
                                || i18n.failed
                                || 'Gagal menyimpan foto.';
                            this.error = msg;
                            this.saving = false;
                        });
                }, 'image/webp', 0.9);
            },
        }));

        /*
         * Pratinjau NIM (F-01): tiga digit pertama = kode prodi, digit 4-5 = angkatan.
         * Hanya tampilan; validasi sebenarnya di server (Fase 4).
         */
        Alpine.data('nimPreview', (programs = {}, messages = {}, initial = '') => ({
        value: initial || '',

        init() {
            if (!this.value) {
                const input = this.$el.querySelector('input[name="nim"]');
                if (input && input.value) {
                    this.value = input.value;
                }
            }
        },

        get digits() {
            return String(this.value).replace(/\D+/g, '').slice(0, 11);
        },

        get year() {
            return this.digits.length >= 5 ? 2000 + Number(this.digits.slice(3, 5)) : null;
        },

        get program() {
            return this.digits.length >= 3 ? (programs[this.digits.slice(0, 3)] ?? null) : null;
        },

        get state() {
            if (this.digits.length < 5) {
                return 'idle';
            }

            if (this.year > new Date().getFullYear()) {
                return 'future';
            }

            return this.program ? 'known' : 'unknown';
        },

        get preview() {
            if (this.state === 'known') {
                return String(messages.preview ?? ':program, angkatan :year')
                    .replace(':program', this.program)
                    .replace(':year', this.year);
            }

            return this.state === 'future'
                ? (messages.future ?? '')
                : (messages.unknown ?? '');
        },
    }));
    /*
     * Wizard event panitia (F-10): empat langkah dalam satu halaman, validasi
     * klien ringan per langkah, pratinjau kartu hidup, dan peringatan
     * meninggalkan halaman dengan perubahan belum disimpan.
     */
    // Bubble chat maskot: buka 3,4 dtk -> tutup -> jeda 2,4 dtk -> kalimat
// berikutnya. Teks hanya berganti saat bubble tertutup (tidak menabrak),
// lalu maskot kembali 'bicara'. Reduced motion: bubble tetap terbuka.
Alpine.data('talkBubble', () => ({
    phrases: (window.__mascotPhrases && window.__mascotPhrases.length > 0) ? window.__mascotPhrases : ['Nyari event?'],
    i: 0,
    speaking: false,
    _t: null,

    init() {
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            this.speaking = true;
            return;
        }
        this._open(0);
    },

    destroy() {
        clearTimeout(this._t);
    },

    _open(index) {
        this.i = index % this.phrases.length;
        this.speaking = true;
        this._t = setTimeout(() => {
            this.speaking = false;
            this._t = setTimeout(() => this._open(index + 1), 2400);
        }, 3400);
    },
}));

// Demo "cara kerja": animasi browser mockup 3 langkah.
// Auto-advance 6 dtk per step. Hanya jalan saat section terlihat di viewport.
Alpine.data('howDemo', () => ({
    step: 0,
    running: false,
    uploadText: 'Unggah file',
    _t: null,

    start() {
        if (this.running) return;
        this.running = true;
        this._advance();
    },

    stop() {
        this.running = false;
        clearTimeout(this._t);
    },

    goTo(s) {
        clearTimeout(this._t);
        this.step = s;
        this._updateUpload();
        if (this.running) this._advance();
    },

    _advance() {
        this._t = setTimeout(() => {
            this.step = (this.step + 1) % 3;
            this._updateUpload();
            if (this.running) this._advance();
        }, 6000);
    },

    _updateUpload() {
        this.uploadText = 'Unggah file';
        if (this.step === 1) {
            setTimeout(() => { this.uploadText = 'bukti_tf.jpg'; }, 2600);
        }
    },

    destroy() {
        clearTimeout(this._t);
    },
}));

Alpine.data('eventWizard', (initial = {}, i18n = {}) => ({
        step: 0,
        dirty: false,
        errors: {},
        // Flag dari server (mode edit) — diekspos sebagai properti karena
        // `initial` adalah parameter closure, tidak bisa dipakai langsung
        // di ekspresi template Alpine.
        hasActiveRegistrations: !!(initial && initial.has_active_registrations),
        initialAudience: (initial && initial.audience) || 'public',

        /* ---------------- State Pemotongan Poster (4:5 Cropper) ---------------- */
        cropModalOpen: false,
        cropImageSrc: null,
        cropOriginalFile: null,
        cropNaturalWidth: 0,
        cropNaturalHeight: 0,
        cropZoom: 1,
        cropPanX: 0,
        cropPanY: 0,
        cropIsDragging: false,
        cropDragStartX: 0,
        cropDragStartY: 0,
        cropInitialPanX: 0,
        cropInitialPanY: 0,
        cropProcessing: false,

        form: {
            title: '',
            slug: '',
            slugTouched: false,
            category: '',
            summary: '',
            description: '',
            posterUrl: null,
            posterName: '',
            posterRemoved: false,
            format: 'offline',
            location_name: '',
            location_address: '',
            online_url: '',
            start_at: '',
            end_at: '',
            registration_open_at: '',
            registration_close_at: '',
            audience: 'umb_only',
            faculties: [],
            faculty_ids: [],
            programs: [],
            program_ids: [],
            cohort_min: '',
            cohort_max: '',
            quota: '',
            skp_points: '',
            certificate_provided: false,
            wa_group_link: '',
            is_paid: false,
            price: '',
            use_unique_code: true,
            payment_bank_name: '',
            payment_account_number: '',
            payment_account_name: '',
            payment_instructions: '',
            qrisName: '',
            qrisUrl: null,
            qrisRemoved: false,
            copiedPaymentPreview: false,
            is_published: false,
            ...initial,
        },

        init() {
            this.$watch('form', () => {
                this.dirty = true;
            }, { deep: true });

            // Simpan referensi handler terikat (bind) agar removeEventListener
            // mendapat fungsi yang sama; tanpa bind, `this` di dalam handler
            // = window dan guard tidak pernah aktif.
            this._leaveGuard = this.warnBeforeLeaving.bind(this);
            window.addEventListener('beforeunload', this._leaveGuard);

            // Menyimpan lewat tombol submit bukan "meninggalkan halaman":
            // bersihkan dirty sebelum submit agar dialog tidak muncul.
            const form = this.$el.querySelector('form');
            form?.addEventListener('submit', () => {
                this.dirty = false;
            });
        },

        destroy() {
            window.removeEventListener('beforeunload', this._leaveGuard);
        },

        warnBeforeLeaving(event) {
            if (this.dirty) {
                event.preventDefault();
                event.returnValue = '';
            }
        },

        /* ---------------- Navigasi langkah ---------------- */

        get steps() {
            return i18n.steps ?? ['Info', 'Waktu & tempat', 'Peserta & kuota', 'Pembayaran'];
        },

        goTo(index) {
            if (index >= 0 && index <= 3) {
                this.step = index;
            }
        },

        next() {
            if (this.validateStep(this.step)) {
                this.goTo(this.step + 1);
            }
        },

        back() {
            this.goTo(this.step - 1);
        },

        stepHasError(index) {
            return Object.keys(this.errors).some((key) => key.startsWith('s' + index + '.'));
        },

        /* ---------------- Validasi klien ringan ---------------- */

        validateStep(index) {
            this.clearStepErrors(index);
            const f = this.form;
            const fail = (field, message) => {
                this.errors['s' + index + '.' + field] = message;
            };

            if (index === 0) {
                if (f.title.trim().length < 5) {
                    fail('title', i18n.title_rule);
                }
                if (this.slug.length < 3) {
                    fail('slug', i18n.slug_rule);
                }
                if (!f.category) {
                    fail('category', i18n.required);
                }
            }

            if (index === 1) {
                if (f.format !== 'online' && !f.location_name.trim()) {
                    fail('location_name', i18n.required);
                }
                if (f.format !== 'offline' && !/^https:\/\/\S+/.test(f.online_url)) {
                    fail('online_url', i18n.online_rule);
                }
                if (!f.start_at) {
                    fail('start_at', i18n.required);
                }
                if (!f.end_at) {
                    fail('end_at', i18n.required);
                } else if (f.start_at && new Date(f.end_at) <= new Date(f.start_at)) {
                    fail('end_at', i18n.end_rule);
                } else if (f.start_at && new Date(f.end_at) - new Date(f.start_at) > 14 * 24 * 60 * 60 * 1000) {
                    fail('end_at', i18n.end_rule_days);
                }
            }

            if (index === 2) {
                if (f.audience === 'restricted' && !this.hasEligibilityTarget) {
                    fail('audience', i18n.restricted_rule);
                }
                if (f.cohort_min && f.cohort_max && Number(f.cohort_min) > Number(f.cohort_max)) {
                    fail('cohort', i18n.cohort_rule);
                }
            }

            if (index === 3 && f.is_paid) {
                if (!Number(f.price)) {
                    fail('price', i18n.required);
                }
                const hasQris = Boolean(f.qrisName || f.qrisUrl);
                const hasBank = Boolean(f.payment_bank_name.trim() && f.payment_account_number.trim() && f.payment_account_name.trim());
                if (!hasBank && !hasQris) {
                    if (!f.payment_bank_name.trim()) {
                        fail('payment_bank_name', i18n.required);
                    }
                    if (!f.payment_account_number.trim()) {
                        fail('payment_account_number', i18n.required);
                    }
                    if (!f.payment_account_name.trim()) {
                        fail('payment_account_name', i18n.required);
                    }
                } else if (!hasQris) {
                    if (!f.payment_bank_name.trim()) {
                        fail('payment_bank_name', i18n.required);
                    }
                    if (!f.payment_account_number.trim()) {
                        fail('payment_account_number', i18n.required);
                    }
                    if (!f.payment_account_name.trim()) {
                        fail('payment_account_name', i18n.required);
                    }
                }
            }

            return !this.stepHasError(index);
        },

        clearStepErrors(index) {
            Object.keys(this.errors)
                .filter((key) => key.startsWith('s' + index + '.'))
                .forEach((key) => delete this.errors[key]);
        },

        errorFor(field) {
            return this.errors['s' + this.step + '.' + field] ?? null;
        },

        /* ---------------- Slug otomatis ---------------- */

        get slug() {
            if (this.form.is_published) {
                return this.form.slug;
            }
            return this.form.slugTouched ? this.form.slug : this.slugify(this.form.title);
        },

        slugify(value) {
            return String(value)
                .toLowerCase()
                .normalize('NFKD')
                .replace(/[^a-z0-9\s-]/g, '')
                .trim()
                .replace(/\s+/g, '-')
                .replace(/-+/g, '-')
                .slice(0, 80);
        },

        /* ---------------- Markdown ---------------- */

        insertMarkdown(kind) {
            const area = this.$refs.description;
            if (!area) {
                return;
            }

            const start = area.selectionStart;
            const end = area.selectionEnd;
            const selected = area.value.slice(start, end);
            const wraps = {
                bold: ['**', '**', i18n.md_bold],
                italic: ['*', '*', i18n.md_italic],
                list: ['- ', '', i18n.md_list],
                link: ['[', '](https://)', i18n.md_link],
            }[kind];

            if (!wraps) {
                return;
            }

            const [before, after, fallback] = wraps;
            const text = selected || fallback;
            const inserted = before + text + after;

            this.form.description = area.value.slice(0, start) + inserted + area.value.slice(end);
            this.$nextTick(() => {
                area.focus();
                area.setSelectionRange(start + before.length, start + before.length + text.length);
            });
        },

        get descriptionHtml() {
            const text = this.form.description.trim();
            if (!text) {
                return '';
            }

            const escape = (value) => String(value).replace(/[&<>"']/g, (char) => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
            })[char]);

            // Pratinjau ringan: cukup untuk tebal, miring, tautan, daftar, dan judul.
            // Render final di server tetap memakai Str::markdown (CommonMark penuh).
            const inline = (raw) => escape(raw)
                .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
                .replace(/(^|[^*])\*([^*]+)\*/g, '$1<em>$2</em>')
                .replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, '<a href="$2" rel="noopener noreferrer" target="_blank">$1</a>');

            return text
                .split(/\n{2,}/)
                .map((block) => {
                    const lines = block.split('\n').filter((line) => line.trim() !== '');

                    const heading = /^(#{1,3})\s+(.+)$/.exec(lines[0] ?? '');
                    if (heading && lines.length === 1) {
                        const tag = heading[1].length >= 3 ? 'h3' : 'h2';
                        return '<' + tag + '>' + inline(heading[2]) + '</' + tag + '>';
                    }

                    if (lines.length && lines.every((line) => /^\s*[-*]\s+/.test(line))) {
                        const items = lines.map((line) => '<li>' + inline(line.replace(/^\s*[-*]\s+/, '')) + '</li>');
                        return '<ul>' + items.join('') + '</ul>';
                    }

                    return '<p>' + inline(block).replace(/\n/g, '<br>') + '</p>';
                })
                .join('');
        },

        /* ---------------- Poster & Pemotongan Interaktif 4:5 (Solusi 1) ---------------- */

        pickPoster(event) {
            const file = event.target.files?.[0];
            if (!file) {
                return;
            }

            const validTypes = ['image/jpeg', 'image/png', 'image/webp'];
            if (!validTypes.includes(file.type)) {
                alert('Format berkas tidak didukung. Harap pilih gambar bertipe JPG, PNG, atau WebP.');
                event.target.value = '';
                return;
            }

            if (file.size > 8 * 1024 * 1024) {
                alert('Ukuran berkas terlalu besar (maksimal 8 MB).');
                event.target.value = '';
                return;
            }

            this.cropOriginalFile = file;

            const reader = new FileReader();
            reader.onload = (e) => {
                const img = new Image();
                img.onload = () => {
                    this.cropNaturalWidth = img.naturalWidth;
                    this.cropNaturalHeight = img.naturalHeight;
                    this.cropImageSrc = e.target.result;
                    this.cropZoom = 1;
                    this.cropPanX = 0;
                    this.cropPanY = 0;
                    this.cropModalOpen = true;
                };
                img.src = e.target.result;
            };
            reader.readAsDataURL(file);
        },

        startCropDrag(e) {
            if (!this.cropImageSrc) return;
            e.preventDefault();
            this.cropIsDragging = true;
            const clientX = e.touches ? e.touches[0].clientX : e.clientX;
            const clientY = e.touches ? e.touches[0].clientY : e.clientY;
            this.cropDragStartX = clientX;
            this.cropDragStartY = clientY;
            this.cropInitialPanX = this.cropPanX;
            this.cropInitialPanY = this.cropPanY;

            const onMove = (moveEvent) => {
                if (!this.cropIsDragging) return;
                if (moveEvent.touches) moveEvent.preventDefault();
                const curX = moveEvent.touches ? moveEvent.touches[0].clientX : moveEvent.clientX;
                const curY = moveEvent.touches ? moveEvent.touches[0].clientY : moveEvent.clientY;
                const dx = curX - this.cropDragStartX;
                const dy = curY - this.cropDragStartY;
                this.setCropPan(this.cropInitialPanX + dx, this.cropInitialPanY + dy);
            };

            const onUp = () => {
                this.cropIsDragging = false;
                window.removeEventListener('mousemove', onMove);
                window.removeEventListener('mouseup', onUp);
                window.removeEventListener('touchmove', onMove);
                window.removeEventListener('touchend', onUp);
                window.removeEventListener('touchcancel', onUp);
            };

            window.addEventListener('mousemove', onMove);
            window.addEventListener('mouseup', onUp);
            window.addEventListener('touchmove', onMove, { passive: false });
            window.addEventListener('touchend', onUp);
            window.addEventListener('touchcancel', onUp);
        },

        setCropPan(newX, newY) {
            const vpEl = this.$refs.cropViewport;
            const vpWidth = vpEl ? vpEl.clientWidth : 300;
            const vpHeight = vpEl ? vpEl.clientHeight : 375;

            if (!this.cropNaturalWidth || !this.cropNaturalHeight) {
                this.cropPanX = newX;
                this.cropPanY = newY;
                return;
            }

            const sCover = Math.max(vpWidth / this.cropNaturalWidth, vpHeight / this.cropNaturalHeight);
            const zoom = Math.max(1, this.cropZoom || 1);
            const dispW = this.cropNaturalWidth * sCover * zoom;
            const dispH = this.cropNaturalHeight * sCover * zoom;

            const maxPanX = Math.max(0, (dispW - vpWidth) / 2);
            const maxPanY = Math.max(0, (dispH - vpHeight) / 2);

            this.cropPanX = Math.min(maxPanX, Math.max(-maxPanX, newX));
            this.cropPanY = Math.min(maxPanY, Math.max(-maxPanY, newY));
        },

        onZoomSliderInput() {
            this.setCropPan(this.cropPanX, this.cropPanY);
        },

        zoomIn() {
            this.cropZoom = Math.min(3, +(this.cropZoom + 0.15).toFixed(2));
            this.setCropPan(this.cropPanX, this.cropPanY);
        },

        zoomOut() {
            this.cropZoom = Math.max(1, +(this.cropZoom - 0.15).toFixed(2));
            this.setCropPan(this.cropPanX, this.cropPanY);
        },

        resetCropPosition() {
            this.cropZoom = 1;
            this.cropPanX = 0;
            this.cropPanY = 0;
        },

        onCropWheel(e) {
            const delta = e.deltaY < 0 ? 0.1 : -0.1;
            this.cropZoom = Math.min(3, Math.max(1, +(this.cropZoom + delta).toFixed(2)));
            this.setCropPan(this.cropPanX, this.cropPanY);
        },

        get cropTransformStyle() {
            const vpEl = this.$refs.cropViewport;
            const vpWidth = vpEl ? vpEl.clientWidth : 300;
            const vpHeight = vpEl ? vpEl.clientHeight : 375;

            if (!this.cropNaturalWidth || !this.cropNaturalHeight) {
                return '';
            }

            const sCover = Math.max(vpWidth / this.cropNaturalWidth, vpHeight / this.cropNaturalHeight);
            const zoom = Math.max(1, this.cropZoom || 1);
            const dispW = this.cropNaturalWidth * sCover * zoom;
            const dispH = this.cropNaturalHeight * sCover * zoom;

            const left = (vpWidth / 2) + this.cropPanX - (dispW / 2);
            const top = (vpHeight / 2) + this.cropPanY - (dispH / 2);

            return `position: absolute; left: ${left}px; top: ${top}px; width: ${dispW}px; height: ${dispH}px; max-width: none; max-height: none;`;
        },

        cancelCrop() {
            this.cropModalOpen = false;
            if (!this.form.posterUrl && this.$refs.poster) {
                this.$refs.poster.value = '';
            }
        },

        applyCrop() {
            if (!this.cropImageSrc) {
                this.cropModalOpen = false;
                return;
            }

            this.cropProcessing = true;

            const img = new Image();
            img.onload = () => {
                const canvas = document.createElement('canvas');
                // Resolusi standar 4:5 kualitas tinggi
                const targetWidth = 1080;
                const targetHeight = 1350;
                canvas.width = targetWidth;
                canvas.height = targetHeight;
                const ctx = canvas.getContext('2d');

                if (!ctx) {
                    this.cropProcessing = false;
                    this.cropModalOpen = false;
                    return;
                }

                const vpEl = this.$refs.cropViewport;
                const vpWidth = vpEl ? vpEl.clientWidth : 300;
                const vpHeight = vpEl ? vpEl.clientHeight : 375;

                const sCover = Math.max(vpWidth / img.naturalWidth, vpHeight / img.naturalHeight);
                const zoom = Math.max(1, this.cropZoom || 1);
                const dispW = img.naturalWidth * sCover * zoom;
                const dispH = img.naturalHeight * sCover * zoom;

                const imgX = (vpWidth / 2) + this.cropPanX - (dispW / 2);
                const imgY = (vpHeight / 2) + this.cropPanY - (dispH / 2);

                const scaleRatio = 1 / (sCover * zoom);
                const sx = Math.max(0, (-imgX) * scaleRatio);
                const sy = Math.max(0, (-imgY) * scaleRatio);
                const sw = Math.min(img.naturalWidth - sx, vpWidth * scaleRatio);
                const sh = Math.min(img.naturalHeight - sy, vpHeight * scaleRatio);

                ctx.fillStyle = '#1E40AF';
                ctx.fillRect(0, 0, targetWidth, targetHeight);
                ctx.imageSmoothingEnabled = true;
                ctx.imageSmoothingQuality = 'high';
                ctx.drawImage(img, sx, sy, sw, sh, 0, 0, targetWidth, targetHeight);

                canvas.toBlob((blob) => {
                    this.cropProcessing = false;
                    if (!blob) {
                        this.cropModalOpen = false;
                        return;
                    }

                    const baseName = (this.cropOriginalFile?.name || 'poster').replace(/\.[^.]+$/, '');
                    const croppedFile = new File([blob], `${baseName}-cropped.jpg`, {
                        type: 'image/jpeg',
                        lastModified: Date.now(),
                    });

                    try {
                        const dt = new DataTransfer();
                        dt.items.add(croppedFile);
                        if (this.$refs.poster) {
                            this.$refs.poster.files = dt.files;
                        }
                    } catch (err) {
                        console.warn('DataTransfer files assignment:', err);
                    }

                    if (this.form.posterUrl && this.form.posterUrl.startsWith('blob:')) {
                        URL.revokeObjectURL(this.form.posterUrl);
                    }

                    this.form.posterUrl = URL.createObjectURL(blob);
                    this.form.posterName = croppedFile.name;
                    this.form.posterRemoved = false;
                    this.dirty = true;
                    if (this.errors) {
                        delete this.errors['s0.poster'];
                    }
                    this.cropModalOpen = false;
                }, 'image/jpeg', 0.92);
            };
            img.src = this.cropImageSrc;
        },

        removePoster() {
            if (this.form.posterUrl && this.form.posterUrl.startsWith('blob:')) {
                URL.revokeObjectURL(this.form.posterUrl);
            }
            this.form.posterUrl = null;
            this.form.posterName = '';
            this.form.posterRemoved = true;
            this.cropImageSrc = null;
            this.cropOriginalFile = null;
            if (this.$refs.poster) {
                this.$refs.poster.value = '';
            }
        },

        /* ---------------- Unggah QRIS (F-13) ---------------- */

        pickQris(event) {
            const file = event.target.files?.[0];
            if (!file) return;

            if (this.form.qrisUrl && this.form.qrisUrl.startsWith('blob:')) {
                URL.revokeObjectURL(this.form.qrisUrl);
            }

            this.form.qrisUrl = URL.createObjectURL(file);
            this.form.qrisName = file.name;
            this.form.qrisRemoved = false;
        },

        removeQris() {
            if (this.form.qrisUrl && this.form.qrisUrl.startsWith('blob:')) {
                URL.revokeObjectURL(this.form.qrisUrl);
            }
            this.form.qrisUrl = null;
            this.form.qrisName = '';
            this.form.qrisRemoved = true;
            if (this.$refs.qris) {
                this.$refs.qris.value = '';
            }
        },

        get paymentPreviewTotal() {
            const price = Number(this.form.price) || 0;
            return this.form.use_unique_code ? price + 137 : price;
        },

        get paymentPreviewText() {
            const price = Number(this.form.price) || 0;
            if (price <= 0) return 'Rp 0';
            const total = this.paymentPreviewTotal;
            const formatted = new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0,
            }).format(total);

            return this.form.use_unique_code
                ? `${formatted} (kode unik 137)`
                : formatted;
        },

        copyPaymentPreview() {
            const text = this.paymentPreviewTotal.toString();
            navigator.clipboard?.writeText(text).then(() => {
                this.form.copiedPaymentPreview = true;
                setTimeout(() => {
                    this.form.copiedPaymentPreview = false;
                }, 2000);
            });
        },

        /* ---------------- Pemilihan Fakultas & Program Studi ---------------- */

        toggleFaculty(id, name) {
            const numId = Number(id);
            const idx = this.form.faculty_ids.indexOf(numId);
            if (idx === -1) {
                this.form.faculty_ids.push(numId);
                if (!this.form.faculties.includes(name)) {
                    this.form.faculties.push(name);
                }
            } else {
                this.form.faculty_ids.splice(idx, 1);
                const nameIdx = this.form.faculties.indexOf(name);
                if (nameIdx !== -1) {
                    this.form.faculties.splice(nameIdx, 1);
                }
            }
        },

        toggleProgram(id, name) {
            const numId = Number(id);
            const idx = this.form.program_ids.indexOf(numId);
            if (idx === -1) {
                this.form.program_ids.push(numId);
                if (!this.form.programs.includes(name)) {
                    this.form.programs.push(name);
                }
            } else {
                this.form.program_ids.splice(idx, 1);
                const nameIdx = this.form.programs.indexOf(name);
                if (nameIdx !== -1) {
                    this.form.programs.splice(nameIdx, 1);
                }
            }
        },

        isFacultySelected(id) {
            return this.form.faculty_ids.includes(Number(id));
        },

        isProgramSelected(id) {
            return this.form.program_ids.includes(Number(id));
        },

        /* ---------------- Syarat peserta ---------------- */

        get hasEligibilityTarget() {
            const f = this.form;
            return (f.faculties && f.faculties.length > 0)
                || (f.programs && f.programs.length > 0)
                || (f.faculty_ids && f.faculty_ids.length > 0)
                || (f.program_ids && f.program_ids.length > 0)
                || Boolean(f.cohort_min || f.cohort_max);
        },

        get cohortLabel() {
            const min = this.form.cohort_min;
            const max = this.form.cohort_max;

            if (!min && !max) {
                return null;
            }
            if (min && max) {
                return Number(min) === Number(max)
                    ? i18n.cohort_single.replace(':year', min)
                    : i18n.cohort_between.replace(':from', min).replace(':to', max);
            }

            return min
                ? i18n.cohort_from.replace(':year', min)
                : i18n.cohort_until.replace(':year', max);
        },

        get eligibilitySummary() {
            const f = this.form;

            if (f.audience === 'public') {
                return i18n.summary_public;
            }
            if (f.audience === 'umb_only') {
                return i18n.summary_umb;
            }

            const targets = [...f.programs, ...f.faculties];
            const parts = [];

            if (targets.length) {
                parts.push(targets.join(', '));
            }
            if (this.cohortLabel) {
                parts.push(this.cohortLabel);
            }

            return parts.length ? i18n.summary_restricted.replace(':targets', parts.join(', ')) : i18n.summary_empty;
        },

        /* ---------------- Pratinjau kartu ---------------- */

        get previewTitle() {
            return this.form.title.trim() || i18n.empty_title;
        },

        get previewDate() {
            const value = this.form.start_at;
            if (!value) {
                return i18n.empty_date;
            }

            const date = new Date(value);
            if (Number.isNaN(date.getTime())) {
                return i18n.empty_date;
            }

            return new Intl.DateTimeFormat('id-ID', {
                weekday: 'short', day: 'numeric', month: 'short', year: 'numeric',
            }).format(date);
        },

        get previewTime() {
            const value = this.form.start_at;
            if (!value) {
                return '';
            }

            const date = new Date(value);
            if (Number.isNaN(date.getTime())) {
                return '';
            }

            return new Intl.DateTimeFormat('id-ID', {
                hour: '2-digit', minute: '2-digit', hour12: false,
            }).format(date).replace(':', '.') + ' WIB';
        },

        get previewPlace() {
            const f = this.form;

            if (f.format === 'online') {
                return i18n.format_online;
            }

            return f.location_name.trim() || i18n.empty_place;
        },

        get previewPrice() {
            if (!this.form.is_paid) {
                return i18n.badge_free;
            }

            const price = Number(this.form.price) || 0;
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(price);
        },

        get previewAudience() {
            if (this.form.audience === 'umb_only') {
                return i18n.badge_audience_umb ?? '';
            }

            return this.form.audience === 'restricted' ? (i18n.badge_audience_restricted ?? '') : '';
        },

        get previewFormat() {
            return i18n['format_' + this.form.format] ?? '';
        },

        get previewSkp() {
            const points = Number(this.form.skp_points);
            return points > 0 ? String(i18n.badge_skp ?? 'SKP :points').replace(':points', points) : '';
        },

        get previewQuota() {
            const quota = Number(this.form.quota);
            return quota > 0 ? i18n.badge_quota.replace(':count', quota) : i18n.badge_no_quota;
        },

        get previewInitials() {
            const source = this.form.title.trim() || 'TK';
            return source
                .split(/\s+/)
                .slice(0, 2)
                .map((word) => word[0])
                .join('')
                .toUpperCase();
        },
    }));
});

/* ==========================================================================
 * Interaksi global (bukan Alpine): navigasi, kursor, splash, reveal.
 * Semua menghormati prefers-reduced-motion dan pointer kasar (layar sentuh).
 * ========================================================================== */

const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* Navigasi: bar memendek + bayangan stiker setelah 8 px gulir. */
(() => {
    const header = document.querySelector('[data-site-header]');
    if (!header) return;

    const progress = document.querySelector('[data-scroll-progress]');
    let frame = 0;

    const sync = () => {
        frame = 0;

        header.dataset.scrolled = window.scrollY > 8 ? 'true' : 'false';

        if (progress === null) return;

        const max = document.documentElement.scrollHeight - window.innerHeight;
        const ratio = max > 0 ? Math.min(window.scrollY / max, 1) : 0;

        progress.style.setProperty('--scroll-progress', ratio.toFixed(4));
    };

    const queue = () => {
        if (frame !== 0) return;
        frame = window.requestAnimationFrame(sync);
    };

    sync();
    window.addEventListener('scroll', queue, { passive: true });
    window.addEventListener('resize', queue, { passive: true });
})();

/* Kursor kustom: titik instan + cincin yang menyusul (lerp 0,18). */
(() => {
    const finePointer = window.matchMedia('(pointer: fine)').matches;
    if (!finePointer || prefersReducedMotion()) return;

    const layer = document.createElement('div');
    layer.className = 'cursor-layer';
    layer.setAttribute('aria-hidden', 'true');

    const ring = document.createElement('span');
    ring.className = 'cursor-ring';

    const dot = document.createElement('span');
    dot.className = 'cursor-dot';

    layer.append(ring, dot);
    document.body.append(layer);
    document.body.dataset.cursor = 'on';

    let pointerX = window.innerWidth / 2;
    let pointerY = window.innerHeight / 2;
    let ringX = pointerX;
    let ringY = pointerY;

    window.addEventListener(
        'pointermove',
        (event) => {
            pointerX = event.clientX;
            pointerY = event.clientY;
            dot.style.transform = `translate3d(${pointerX}px, ${pointerY}px, 0)`;
        },
        { passive: true },
    );

    const follow = () => {
        ringX += (pointerX - ringX) * 0.18;
        ringY += (pointerY - ringY) * 0.18;
        ring.style.transform = `translate3d(${ringX}px, ${ringY}px, 0)`;
        window.requestAnimationFrame(follow);
    };

    window.requestAnimationFrame(follow);

    const interactive = 'a, button, [role="button"], summary, input[type="checkbox"], input[type="radio"], label[for], .chip';
    const state = (value) => {
        document.body.dataset.cursor = value;
    };

    document.addEventListener('pointerover', (event) => {
        if (event.target.closest?.(interactive)) state('hover');
    });

    document.addEventListener('pointerout', (event) => {
        if (event.target.closest?.(interactive)) state('on');
    });

    window.addEventListener('pointerdown', () => state('down'), { passive: true });
    window.addEventListener('pointerup', () => state('on'), { passive: true });
})();

/*
 * Reveal saat section masuk viewport, dengan jeda bertingkat per kartu.
 * Kalau splash tampil, reveal ditahan sampai layar terbelah supaya hero tidak
 * selesai beranimasi di balik splash (penyebab halaman terasa "kosong" begitu
 * splash hilang).
 */
(() => {
    const items = Array.from(document.querySelectorAll('[data-reveal]'));
    if (items.length === 0) return;

    const show = (element) => element.classList.add('is-in');

    const start = () => {
        if (prefersReducedMotion() || !('IntersectionObserver' in window)) {
            items.forEach(show);
            return;
        }

        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;

                    const element = entry.target;
                    element.style.transitionDelay = `${Number(element.dataset.reveal ?? 0)}ms`;
                    show(element);
                    observer.unobserve(element);
                });
            },
            { rootMargin: '0px 0px -8% 0px', threshold: 0.08 },
        );

        items.forEach((element) => observer.observe(element));
    };

    const splashPending = document.querySelector('[data-splash]') !== null;

    if (splashPending) {
        window.__tkStartReveal = start;
        /* Jaring aman: kalau animasi splash gagal, konten tetap muncul. */
        window.setTimeout(start, 3200);
    } else {
        start();
    }
})();

/*
 * Splash: tampil setiap beranda dibuka — termasuk saat kembali dari halaman
 * lain — lalu dihapus dari DOM setelah panel bawah selesai terangkat.
 */
(() => {
    const splash = document.querySelector('[data-splash]');
    if (!splash) return;

    const dismiss = () => {
        if (!splash.isConnected) return;

        splash.remove();
        document.documentElement.classList.add('splash-done');

        /* Mulai reveal hero tepat saat layar sudah terbuka. */
        if (typeof window.__tkStartReveal === 'function') {
            window.__tkStartReveal();
            window.__tkStartReveal = null;
        }
    };

    /* Preferensi gerak dikurangi: jangan tahan halaman, langsung tampilkan. */
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        dismiss();

        return;
    }

    splash.addEventListener('animationend', (event) => {
        if (event.animationName === 'splash-lift-bottom') dismiss();
    });

    window.setTimeout(dismiss, 2600);
})();

/* Parallax poster hero: tiap kartu bergeser beda kecepatan saat digulir. */
(() => {
    const posters = Array.from(document.querySelectorAll('.hero-poster'));
    if (posters.length === 0 || prefersReducedMotion()) return;

    const factors = [-0.06, 0.03, 0.08];
    let frame = 0;

    const apply = () => {
        const offset = window.scrollY;

        posters.forEach((poster, index) => {
            const factor = factors[index] ?? 0;
            poster.style.setProperty('--parallax', `${(offset * factor).toFixed(1)}px`);
        });

        frame = 0;
    };

    window.addEventListener(
        'scroll',
        () => {
            if (frame === 0) frame = window.requestAnimationFrame(apply);
        },
        { passive: true },
    );

    apply();
})();

/* Angka ringkas: hitung naik saat masuk viewport (nilai akhir sudah ada di HTML). */
(() => {
    const nodes = Array.from(document.querySelectorAll('[data-count-to]'));
    if (nodes.length === 0) return;

    const formatter = new Intl.NumberFormat('id-ID');

    const settle = (node) => {
        node.textContent = formatter.format(Number(node.dataset.countTo));
    };

    if (prefersReducedMotion() || !('IntersectionObserver' in window)) {
        nodes.forEach(settle);
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;

                const node = entry.target;
                observer.unobserve(node);

                const target = Number(node.dataset.countTo);
                const start = performance.now();
                const duration = 900;

                const tick = (now) => {
                    const progress = Math.min(1, (now - start) / duration);
                    const eased = 1 - Math.pow(1 - progress, 3);

                    node.textContent = formatter.format(Math.round(target * eased));

                    if (progress < 1) {
                        window.requestAnimationFrame(tick);
                    } else {
                        settle(node);
                    }
                };

                window.requestAnimationFrame(tick);
            });
        },
        { threshold: 0.4 },
    );

    nodes.forEach((node) => observer.observe(node));
})();

