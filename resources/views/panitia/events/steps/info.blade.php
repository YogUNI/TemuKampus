<section x-show="step === 0" x-cloak>
    <div class="rounded-[20px] border-[1.5px] border-ink-200 bg-surface p-6">
        {{-- Ringkasan galat langkah ini --}}
        <div role="alert" x-show="stepHasError(0)" x-cloak class="mb-4 rounded-[12px] border-[1.5px] border-danger-500 bg-danger-100 p-3 text-sm text-danger-700">
            <p class="flex items-center gap-1.5 font-semibold">
                <x-icon name="triangle-alert" :size="16" /> {{ __('event.wizard.step_error') }}
            </p>
            <ul class="mt-1 list-disc space-y-0.5 pl-5">
                <li x-show="errorFor('title')" x-text="errorFor('title')"></li>
                <li x-show="errorFor('slug')" x-text="errorFor('slug')"></li>
                <li x-show="errorFor('category')" x-text="errorFor('category')"></li>
                <li x-show="errorFor('poster')" x-text="errorFor('poster')"></li>
            </ul>
        </div>

        <div class="grid gap-[18px]">
            {{-- Judul event --}}
            <div>
                <label for="title" class="mb-2 block text-[14px] font-semibold text-ink-900">{{ __('event.wizard.info.title') }}</label>
                <input
                    id="title"
                    name="title"
                    type="text"
                    maxlength="160"
                    required
                    x-model="form.title"
                    x-bind:aria-invalid="errorFor('title') ? 'true' : 'false'"
                    placeholder="Workshop UI/UX untuk Pemula"
                    class="block h-[50px] w-full rounded-[12px] border-[1.5px] bg-surface px-4 text-[16px] font-medium text-ink-900 placeholder:text-ink-400 transition-colors duration-150 hover:border-ink-500 focus:border-ink-900 focus:outline-none focus:ring-2 focus:ring-cobalt-500 {{ $errors->first('title') ? 'border-danger-500' : 'border-ink-900' }}"
                >
                <div class="mt-1.5 flex items-center justify-between gap-3">
                    <p class="text-[13px] text-ink-500">{{ __('event.wizard.info.title_hint') }}</p>
                    <p class="shrink-0 text-[12px] tabular text-ink-400" x-text="form.title.length + '/160'"></p>
                </div>
            </div>

            {{-- Alamat link --}}
            <div>
                <label for="slug" class="mb-2 block text-[14px] font-semibold text-ink-900">{{ __('event.wizard.info.slug') }}</label>
                <div class="flex h-[50px] items-stretch overflow-hidden rounded-[12px] border-[1.5px] border-ink-900 bg-surface transition-colors duration-150 focus-within:ring-2 focus-within:ring-cobalt-500">
                    <span class="flex shrink-0 items-center gap-1 pl-4 text-[14px] text-ink-500 [&:not(:last-child)]:pr-1">
                        <span class="hidden sm:inline">[domain]/e/</span><span class="sm:hidden">/e/</span>
                    </span>
                    <input
                        id="slug"
                        name="slug"
                        type="text"
                        x-model="form.slug"
                        x-on:input="form.slugTouched = true"
                        x-bind:placeholder="slug"
                        x-bind:readonly="form.is_published"
                        maxlength="80"
                        pattern="[a-z0-9]+(?:-[a-z0-9]+)*"
                        class="min-w-0 flex-1 border-0 bg-transparent px-2 font-semibold text-ink-900 placeholder:font-normal placeholder:text-ink-400 focus:outline-none read-only:cursor-not-allowed read-only:text-ink-500"
                    >
                    <span x-show="!form.is_published" class="flex shrink-0 items-center pr-4 text-[13px] text-ink-500">{{ __('event.wizard.info.slug_lock_hint') }}</span>
                    <span x-show="form.is_published" x-cloak class="flex shrink-0 items-center gap-1 pr-4 text-[13px] font-semibold text-amber-700">
                        <x-icon name="lock" :size="13" />
                        {{ __('event.wizard.info.slug_locked') }}
                    </span>
                </div>
            </div>

            {{-- Kategori + Ringkasan --}}
            <div class="grid gap-[14px] sm:grid-cols-2">
                @php
                    $categoriesData = $categories->map(function ($cat) {
                        $slug = $cat->getAttribute('slug') ?? \Illuminate\Support\Str::slug($cat->name);
                        $meta = match ($slug) {
                            'seminar' => ['icon' => 'presentation', 'badge' => 'Wawasan', 'badgeColor' => 'bg-cobalt-100 text-cobalt-800', 'tile' => 'bg-cobalt-50 text-cobalt-600 border-cobalt-200', 'desc' => 'Seminar akademik atau industri'],
                            'workshop' => ['icon' => 'pencil', 'badge' => 'Praktik', 'badgeColor' => 'bg-signal-100 text-signal-800', 'tile' => 'bg-signal-50 text-signal-600 border-signal-200', 'desc' => 'Pelatihan interaktif & studi kasus'],
                            'lomba' => ['icon' => 'trophy', 'badge' => 'Kompetisi', 'badgeColor' => 'bg-amber-100 text-amber-800', 'tile' => 'bg-amber-50 text-amber-700 border-amber-200', 'desc' => 'Perlombaan & kejuaraan mahasiswa'],
                            'rekrutmen-kepanitiaan' => ['icon' => 'user-plus', 'badge' => 'Organisasi', 'badgeColor' => 'bg-indigo-100 text-indigo-800', 'tile' => 'bg-indigo-50 text-indigo-700 border-indigo-200', 'desc' => 'Open recruitment anggota / panitia'],
                            'pelatihan' => ['icon' => 'graduation-cap', 'badge' => 'Skill', 'badgeColor' => 'bg-mint-100 text-mint-800', 'tile' => 'bg-mint-50 text-mint-700 border-mint-200', 'desc' => 'Pengembangan kemampuan teknis'],
                            'olahraga' => ['icon' => 'activity', 'badge' => 'Fisik', 'badgeColor' => 'bg-rose-100 text-rose-800', 'tile' => 'bg-rose-50 text-rose-700 border-rose-200', 'desc' => 'Turnamen, sparring & olahraga'],
                            'seni-budaya' => ['icon' => 'palette', 'badge' => 'Kreatif', 'badgeColor' => 'bg-purple-100 text-purple-800', 'tile' => 'bg-purple-50 text-purple-700 border-purple-200', 'desc' => 'Pentas seni, musik & kebudayaan'],
                            'sosial' => ['icon' => 'hand', 'badge' => 'Aksi', 'badgeColor' => 'bg-teal-100 text-teal-800', 'tile' => 'bg-teal-50 text-teal-700 border-teal-200', 'desc' => 'Pengabdian, bakti sosial & amal'],
                            default => ['icon' => 'layers', 'badge' => 'Umum', 'badgeColor' => 'bg-ink-100 text-ink-700', 'tile' => 'bg-paper text-ink-600 border-ink-200', 'desc' => 'Kategori acara umum / lainnya'],
                        };

                        return [
                            'id' => (string) $cat->id,
                            'name' => $cat->name,
                            'slug' => $slug,
                            'icon' => $meta['icon'],
                            'badge' => $meta['badge'],
                            'badgeColor' => $meta['badgeColor'],
                            'tile' => $meta['tile'],
                            'desc' => $meta['desc'],
                        ];
                    })->values();
                @endphp

                <div>
                    <label for="category_id" class="mb-2 block text-[14px] font-semibold text-ink-900">{{ __('event.wizard.info.category') }}</label>
                    <div
                        class="relative"
                        x-data="{
                            open: false,
                            cats: @js($categoriesData),
                            selectCategory(id) {
                                form.category = String(id);
                                this.open = false;
                                dirty = true;
                                if (errors && errors.category) {
                                    delete errors.category;
                                }
                            },
                            currentCat() {
                                return this.cats.find(c => String(c.id) === String(form.category));
                            }
                        }"
                        x-on:click.outside="open = false"
                        x-on:keydown.escape.window="open = false"
                    >
                        {{-- Input tersembunyi yang disinkronkan dengan form.category untuk validasi dan POST submit --}}
                        <input
                            type="hidden"
                            id="category_id"
                            name="category_id"
                            x-model="form.category"
                            :value="form.category"
                        >

                        {{-- Trigger Button --}}
                        <button
                            type="button"
                            x-on:click="open = !open"
                            x-bind:aria-invalid="errorFor('category') ? 'true' : 'false'"
                            class="flex h-[50px] w-full items-center justify-between gap-3 rounded-[12px] border-[1.5px] bg-surface px-4 text-left transition-all duration-150 hover:border-ink-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cobalt-500"
                            :class="{
                                'border-danger-500 ring-2 ring-danger-500/20': errorFor('category'),
                                'border-ink-900 ring-2 ring-cobalt-500/20 shadow-xs': open && !errorFor('category'),
                                'border-ink-900': !open && !errorFor('category') && form.category,
                                'border-ink-300': !open && !errorFor('category') && !form.category,
                            }"
                            aria-haspopup="listbox"
                            :aria-expanded="open"
                        >
                            {{-- Kondisi jika kategori sudah dipilih --}}
                            <template x-if="currentCat()">
                                <span class="flex min-w-0 items-center gap-2.5 truncate">
                                    <span
                                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-[8px] border text-xs font-bold"
                                        :class="currentCat()?.tile"
                                    >
                                        <template x-if="currentCat()?.icon === 'presentation'"><x-icon name="presentation" :size="15" /></template>
                                        <template x-if="currentCat()?.icon === 'pencil'"><x-icon name="pencil" :size="15" /></template>
                                        <template x-if="currentCat()?.icon === 'trophy'"><x-icon name="trophy" :size="15" /></template>
                                        <template x-if="currentCat()?.icon === 'user-plus'"><x-icon name="user-plus" :size="15" /></template>
                                        <template x-if="currentCat()?.icon === 'graduation-cap'"><x-icon name="graduation-cap" :size="15" /></template>
                                        <template x-if="currentCat()?.icon === 'activity'"><x-icon name="activity" :size="15" /></template>
                                        <template x-if="currentCat()?.icon === 'palette'"><x-icon name="palette" :size="15" /></template>
                                        <template x-if="currentCat()?.icon === 'hand'"><x-icon name="hand" :size="15" /></template>
                                        <template x-if="currentCat()?.icon === 'layers'"><x-icon name="layers" :size="15" /></template>
                                    </span>
                                    <span class="truncate text-[15px] font-bold text-ink-900" x-text="currentCat()?.name"></span>
                                    <span
                                        class="hidden rounded-[6px] px-2 py-0.5 text-[11px] font-bold sm:inline-block"
                                        :class="currentCat()?.badgeColor"
                                        x-text="currentCat()?.badge"
                                    ></span>
                                </span>
                            </template>

                            {{-- Kondisi placeholder jika belum memilih --}}
                            <template x-if="!currentCat()">
                                <span class="flex items-center gap-2.5 text-[15px] font-medium text-ink-400">
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-[8px] border border-dashed border-ink-300 bg-paper text-ink-400">
                                        <x-icon name="layers" :size="15" />
                                    </span>
                                    <span>{{ __('event.wizard.info.category_placeholder') }}</span>
                                </span>
                            </template>

                            <span class="shrink-0 text-ink-500 transition-transform duration-200" :class="open ? 'rotate-180 text-ink-900' : ''">
                                <x-icon name="chevron-down" :size="17" />
                            </span>
                        </button>

                        {{-- Menu Popover dengan Animasi Halus & Desain Elegan --}}
                        <div
                            x-show="open"
                            x-cloak
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0 scale-95 -translate-y-2"
                            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-150"
                            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                            x-transition:leave-end="opacity-0 scale-95 -translate-y-2"
                            class="absolute left-0 right-0 top-full z-50 mt-2 max-h-[340px] overflow-y-auto rounded-[16px] border-[1.5px] border-ink-900 bg-surface p-2 shadow-[4px_4px_0_0_var(--color-ink-900)]"
                            role="listbox"
                            aria-label="Pilih kategori acara"
                        >
                            <div class="px-2.5 py-1.5 text-[11px] font-bold uppercase tracking-[0.06em] text-ink-400">
                                Kategori Acara Tersedia
                            </div>

                            <div class="space-y-1">
                                <template x-for="cat in cats" :key="cat.id">
                                    <button
                                        type="button"
                                        x-on:click="selectCategory(cat.id)"
                                        class="flex w-full items-center gap-3 rounded-[10px] p-2 text-left transition-all duration-150 hover:bg-ink-100 hover:translate-x-0.5"
                                        :class="String(form.category) === String(cat.id) ? 'bg-cobalt-50 text-cobalt-900 border-[1.5px] border-cobalt-500/40' : 'text-ink-800 border-[1.5px] border-transparent'"
                                        role="option"
                                        :aria-selected="String(form.category) === String(cat.id)"
                                    >
                                        {{-- Tile Icon --}}
                                        <span
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[9px] border shadow-2xs"
                                            :class="cat.tile"
                                        >
                                            <template x-if="cat.icon === 'presentation'"><x-icon name="presentation" :size="17" /></template>
                                            <template x-if="cat.icon === 'pencil'"><x-icon name="pencil" :size="17" /></template>
                                            <template x-if="cat.icon === 'trophy'"><x-icon name="trophy" :size="17" /></template>
                                            <template x-if="cat.icon === 'user-plus'"><x-icon name="user-plus" :size="17" /></template>
                                            <template x-if="cat.icon === 'graduation-cap'"><x-icon name="graduation-cap" :size="17" /></template>
                                            <template x-if="cat.icon === 'activity'"><x-icon name="activity" :size="17" /></template>
                                            <template x-if="cat.icon === 'palette'"><x-icon name="palette" :size="17" /></template>
                                            <template x-if="cat.icon === 'hand'"><x-icon name="hand" :size="17" /></template>
                                            <template x-if="cat.icon === 'layers'"><x-icon name="layers" :size="17" /></template>
                                        </span>

                                        {{-- Nama Kategori & Deskripsi --}}
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-2">
                                                <p class="text-[14px] font-bold leading-tight" x-text="cat.name"></p>
                                                <span
                                                    class="rounded-[6px] px-1.5 py-0.5 text-[10px] font-bold"
                                                    :class="cat.badgeColor"
                                                    x-text="cat.badge"
                                                ></span>
                                            </div>
                                            <p class="mt-0.5 text-[11.5px] text-ink-500" x-text="cat.desc"></p>
                                        </div>

                                        {{-- Checkmark jika dipilih --}}
                                        <template x-if="String(form.category) === String(cat.id)">
                                            <span class="shrink-0 text-cobalt-600 font-bold pr-1">
                                                <x-icon name="check" :size="17" />
                                            </span>
                                        </template>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                <div>
                    <label for="summary" class="mb-2 block text-[14px] font-semibold text-ink-900">{{ __('event.wizard.info.summary') }}</label>
                    <input
                        id="summary"
                        name="summary"
                        type="text"
                        maxlength="280"
                        x-model="form.summary"
                        placeholder="Belajar membangun aplikasi web dari nol"
                        class="block h-[50px] w-full rounded-[12px] border-[1.5px] border-ink-900 bg-surface px-4 text-[16px] font-medium text-ink-900 placeholder:text-ink-400 transition-colors duration-150 hover:border-ink-500 focus:border-ink-900 focus:outline-none focus:ring-2 focus:ring-cobalt-500"
                    >
                    <div class="mt-1.5 flex items-start justify-between gap-3">
                        <p class="text-[13px] text-ink-500">{{ __('event.wizard.info.summary_hint') }}</p>
                        <p class="shrink-0 text-[12px] tabular text-ink-400" x-text="form.summary.length + '/280'"></p>
                    </div>
                </div>
            </div>

            {{-- Deskripsi Markdown --}}
            <div>
                <label for="description" class="mb-2 block text-[14px] font-semibold text-ink-900">{{ __('event.wizard.info.description') }}</label>

                <div class="overflow-hidden rounded-[12px] border-[1.5px] border-ink-900 bg-surface" x-data="{ tab: 'tulis' }">
                    {{-- Toolbar: tab tulis/pratinjau + aksi markdown --}}
                    <div class="flex flex-wrap items-center gap-2 border-b-[1.5px] border-ink-100 bg-surface px-3 py-2">
                        <button
                            type="button"
                            x-on:click="tab = 'tulis'"
                            x-bind:class="tab === 'tulis' ? 'border-ink-900 bg-ink-900 text-white' : 'border-ink-200 bg-surface text-ink-600 hover:bg-ink-100'"
                            class="inline-flex h-[30px] items-center rounded-full border-[1.5px] px-3 text-[13px] font-semibold"
                        >{{ __('event.wizard.info.write') }}</button>
                        <button
                            type="button"
                            x-on:click="tab = 'pratinjau'"
                            x-bind:class="tab === 'pratinjau' ? 'border-ink-900 bg-ink-900 text-white' : 'border-ink-200 bg-surface text-ink-600 hover:bg-ink-100'"
                            class="inline-flex h-[30px] items-center rounded-full border-[1.5px] px-3 text-[13px] font-semibold"
                        >{{ __('event.wizard.info.preview_tab') }}</button>

                        <span class="ml-auto flex items-center gap-4 text-[14px] font-semibold text-ink-500">
                            <button type="button" x-on:click="insertMarkdown('bold')" :aria-label="'{{ __('event.wizard.info.toolbar.bold') }}'" :title="'{{ __('event.wizard.info.toolbar.bold') }}'" class="inline-flex h-8 items-center rounded-[6px] px-1 font-display text-[15px] font-extrabold text-ink-700 hover:bg-ink-100">B</button>
                            <button type="button" x-on:click="insertMarkdown('italic')" :aria-label="'{{ __('event.wizard.info.toolbar.italic') }}'" :title="'{{ __('event.wizard.info.toolbar.italic') }}'" class="inline-flex h-8 items-center rounded-[6px] px-1 font-display text-[15px] italic text-ink-700 hover:bg-ink-100">I</button>
                            <button type="button" x-on:click="insertMarkdown('list')" :aria-label="'{{ __('event.wizard.info.toolbar.list') }}'" :title="'{{ __('event.wizard.info.toolbar.list') }}'" class="inline-flex h-8 items-center gap-1 rounded-[6px] px-1 text-ink-700 hover:bg-ink-100">
                                <x-icon name="menu" :size="14" /> {{ __('event.wizard.info.toolbar.list') }}
                            </button>
                            <button type="button" x-on:click="insertMarkdown('link')" :aria-label="'{{ __('event.wizard.info.toolbar.link') }}'" :title="'{{ __('event.wizard.info.toolbar.link') }}'" class="inline-flex h-8 items-center gap-1 rounded-[6px] px-1 text-ink-700 hover:bg-ink-100">
                                <x-icon name="link" :size="14" /> {{ __('event.wizard.info.toolbar.link') }}
                            </button>
                        </span>
                    </div>

                    <textarea
                        id="description"
                        x-show="tab === 'tulis'"
                        name="description"
                        rows="6"
                        maxlength="10000"
                        x-ref="description"
                        x-model="form.description"
                        placeholder="[Tulis deskripsi dengan Markdown: materi, yang perlu dibawa peserta, dan jadwal singkat.]"
                        class="block min-h-[120px] w-full resize-y border-0 bg-surface px-4 py-3.5 text-[15px] leading-relaxed text-ink-900 placeholder:text-ink-400 focus:outline-none focus:ring-0"
                    ></textarea>

                    <div x-show="tab === 'pratinjau'" x-cloak class="min-h-[120px] px-4 py-3.5">
                        <p x-show="!form.description.trim()" class="text-sm text-ink-500">{{ __('event.wizard.info.preview_empty') }}</p>
                        <div class="event-prose" x-html="descriptionHtml"></div>
                    </div>
                </div>

                <p class="mt-1.5 text-[13px] text-ink-500">{{ __('event.wizard.info.description_hint') }}</p>
            </div>
        </div>

        {{-- Input poster tersembunyi: tombolnya ada di panel kanan --}}
        <input type="hidden" name="remove_poster" :value="form.posterRemoved ? '1' : '0'">
        <input
            id="poster-input"
            type="file"
            name="poster"
            accept="image/jpeg,image/png,image/webp"
            class="sr-only"
            x-ref="poster"
            x-on:change="pickPoster($event)"
        >

        @error('poster')
            <p class="mt-2 text-sm text-danger-600">{{ $message }}</p>
        @enderror

        {{-- Pratinjau & unggah poster khusus tampilan mobile (xl:hidden) --}}
        <div class="mt-6 xl:hidden">
            @include('panitia.events.partials.poster-preview')
        </div>
    </div>
</section>