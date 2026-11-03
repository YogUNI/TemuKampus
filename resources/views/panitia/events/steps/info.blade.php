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
                <div>
                    <label for="category_id" class="mb-2 block text-[14px] font-semibold text-ink-900">{{ __('event.wizard.info.category') }}</label>
                    <div class="relative">
                        <select
                            id="category_id"
                            name="category_id"
                            x-model="form.category"
                            x-bind:aria-invalid="errorFor('category') ? 'true' : 'false'"
                            class="block h-[50px] w-full appearance-none rounded-[12px] border-[1.5px] bg-surface pl-4 pr-10 text-[16px] font-medium text-ink-900 transition-colors duration-150 hover:border-ink-500 focus:border-ink-900 focus:outline-none focus:ring-2 focus:ring-cobalt-500 {{ $errors->first('category_id') ? 'border-danger-500' : 'border-ink-900' }}"
                        >
                            <option value="">{{ __('event.wizard.info.category_placeholder') }}</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                        <span class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-ink-500">
                            <x-icon name="chevron-down" :size="17" />
                        </span>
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
    </div>
</section>