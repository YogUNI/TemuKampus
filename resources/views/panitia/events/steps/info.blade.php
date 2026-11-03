<section x-show="step === 0" x-cloak class="space-y-5">

    {{-- Kartu 1: info dasar --}}
    <div class="rounded-[18px] border-[1.5px] border-ink-200 bg-surface p-5 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <h2 class="font-display text-[19px] font-extrabold tracking-[-0.02em] text-ink-900">{{ __('event.wizard.info.heading') }}</h2>
                <p class="mt-1 text-[13px] leading-relaxed text-ink-500">{{ __('event.wizard.info.lead') }}</p>
            </div>
            <span class="inline-flex items-center gap-1.5 rounded-full border-[1.5px] border-ink-200 px-2.5 py-1 text-[11px] font-semibold text-ink-600">
                <x-icon name="pencil" :size="12" />
                Langkah 1 dari 4
            </span>
        </div>

        {{-- Ringkasan galat langkah ini --}}
        <div role="alert" x-show="stepHasError(0)" x-cloak class="mt-4 rounded-[12px] border-[1.5px] border-danger-500 bg-danger-100 p-3 text-sm text-danger-700">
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

        <div class="mt-5 space-y-4">
            {{-- Judul --}}
            <div>
                <x-input
                    name="title"
                    :label="__('event.wizard.info.title')"
                    :placeholder="__('event.wizard.info.title_placeholder')"
                    maxlength="160"
                    required
                    x-model="form.title"
                    x-bind:aria-invalid="errorFor('title') ? 'true' : 'false'"
                    x-bind:class="errorFor('title') ? 'border-danger-500' : ''"
                />
                <div class="mt-1 flex items-center justify-between gap-3">
                    <p class="text-xs text-ink-500">{{ __('event.wizard.info.title_hint') }}</p>
                    <p class="shrink-0 text-xs tabular text-ink-400" x-text="form.title.length + '/160'"></p>
                </div>
            </div>

            {{-- Slug / tautan publik --}}
            <div class="space-y-1.5">
                <x-label for="slug" :required="true">{{ __('event.wizard.info.slug') }}</x-label>

                <div class="flex items-stretch overflow-hidden rounded-[12px] border-[1.5px] border-ink-200 bg-surface focus-within:border-ink-900 focus-within:ring-2 focus-within:ring-cobalt-500">
                    <span class="flex shrink-0 items-center gap-1 border-r border-ink-100 bg-paper px-3 text-[13px] font-medium text-ink-500">
                        <x-icon name="link" :size="13" />
                        <span class="hidden sm:inline">temukampus.test/e/</span>
                        <span class="sm:hidden">/e/</span>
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
                        class="min-h-12 min-w-0 flex-1 border-0 bg-transparent px-3 text-[15px] font-medium text-ink-900 placeholder:text-ink-400 focus:outline-none read-only:cursor-not-allowed read-only:bg-paper read-only:text-ink-500"
                    >
                </div>

                <p x-show="!form.is_published" class="text-xs text-ink-500">{{ __('event.wizard.info.slug_hint') }}</p>
                <p x-show="form.is_published" x-cloak class="flex items-center gap-1.5 text-xs font-semibold text-amber-700">
                    <x-icon name="lock" :size="13" />
                    {{ __('event.wizard.info.slug_locked') }}
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                {{-- Kategori --}}
                <div class="space-y-1.5">
                    <x-label for="category_id" :required="true">{{ __('event.wizard.info.category') }}</x-label>
                    <div class="relative">
                        <select
                            id="category_id"
                            name="category_id"
                            x-model="form.category"
                            x-bind:aria-invalid="errorFor('category') ? 'true' : 'false'"
                            class="block min-h-12 w-full appearance-none rounded-[12px] border-[1.5px] bg-surface px-3.5 pr-9 text-[15px] font-medium text-ink-900 transition-colors duration-150 hover:border-ink-400 focus:border-ink-900 focus:outline-none focus:ring-2 focus:ring-cobalt-500 {{ $errors->first('category_id') ? 'border-danger-500' : 'border-ink-200' }}"
                        >
                            <option value="">{{ __('event.wizard.info.category_placeholder') }}</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                        <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-ink-500">
                            <x-icon name="chevron-down" :size="16" />
                        </span>
                    </div>
                </div>

                {{-- Ringkasan singkat --}}
                <div>
                    <x-textarea
                        name="summary"
                        :label="__('event.wizard.info.summary')"
                        rows="2"
                        maxlength="280"
                        x-model="form.summary"
                    />
                    <p class="mt-1 text-right text-xs tabular text-ink-400" x-text="form.summary.length + '/280'"></p>
                </div>
            </div>

            <p class="text-xs text-ink-500">{{ __('event.wizard.info.summary_hint') }}</p>
        </div>
    </div>

    {{-- Kartu 2: deskripsi Markdown --}}
    <div class="rounded-[18px] border-[1.5px] border-ink-200 bg-surface p-5 sm:p-6" x-data="{ tab: 'tulis' }">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <x-label for="description" :required="true">{{ __('event.wizard.info.description') }}</x-label>

            <div class="flex gap-0.5 rounded-[10px] border-[1.5px] border-ink-200 bg-paper p-0.5 text-xs">
                <button type="button" x-on:click="tab = 'tulis'" x-bind:class="tab === 'tulis' ? 'bg-ink-900 text-white' : 'text-ink-600 hover:bg-ink-100'" class="h-8 rounded-[7px] px-3 font-semibold">
                    {{ __('event.wizard.info.write') }}
                </button>
                <button type="button" x-on:click="tab = 'pratinjau'" x-bind:class="tab === 'pratinjau' ? 'bg-ink-900 text-white' : 'text-ink-600 hover:bg-ink-100'" class="h-8 rounded-[7px] px-3 font-semibold">
                    {{ __('event.wizard.info.preview_tab') }}
                </button>
            </div>
        </div>

        <div x-show="tab === 'tulis'" class="mt-3">
            <div class="flex flex-wrap items-center gap-0.5 rounded-t-[12px] border-[1.5px] border-b-0 border-ink-200 bg-paper px-1.5 py-1">
                <button type="button" x-on:click="insertMarkdown('bold')" :aria-label="'{{ __('event.wizard.info.toolbar.bold') }}'" :title="'{{ __('event.wizard.info.toolbar.bold') }}'"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-[7px] font-display text-sm font-extrabold text-ink-700 hover:bg-ink-100">B</button>
                <button type="button" x-on:click="insertMarkdown('italic')" :aria-label="'{{ __('event.wizard.info.toolbar.italic') }}'" :title="'{{ __('event.wizard.info.toolbar.italic') }}'"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-[7px] font-display text-sm italic text-ink-700 hover:bg-ink-100">I</button>
                <button type="button" x-on:click="insertMarkdown('list')" :aria-label="'{{ __('event.wizard.info.toolbar.list') }}'" :title="'{{ __('event.wizard.info.toolbar.list') }}'"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-[7px] text-ink-700 hover:bg-ink-100"><x-icon name="menu" :size="15" /></button>
                <button type="button" x-on:click="insertMarkdown('link')" :aria-label="'{{ __('event.wizard.info.toolbar.link') }}'" :title="'{{ __('event.wizard.info.toolbar.link') }}'"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-[7px] text-ink-700 hover:bg-ink-100"><x-icon name="link" :size="15" /></button>
            </div>

            <textarea
                id="description"
                name="description"
                rows="9"
                maxlength="10000"
                x-ref="description"
                x-model="form.description"
                class="w-full rounded-b-[12px] border-[1.5px] border-ink-200 bg-surface px-3.5 py-3 text-[15px] leading-relaxed text-ink-900 placeholder:text-ink-400 hover:border-ink-400 focus:border-ink-900 focus:outline-none focus:ring-2 focus:ring-cobalt-500"
            ></textarea>
        </div>

        <div x-show="tab === 'pratinjau'" x-cloak class="mt-3 min-h-40 rounded-[12px] border-[1.5px] border-ink-200 bg-paper/50 p-4">
            <p x-show="!form.description.trim()" class="text-sm text-ink-500">{{ __('event.wizard.info.preview_empty') }}</p>
            <div class="event-prose" x-html="descriptionHtml"></div>
        </div>

        <p class="mt-2 text-xs text-ink-500">{{ __('event.wizard.info.description_hint') }}</p>
    </div>

    {{-- Input poster tersembunyi: tombolnya ada di panel pratinjau kanan --}}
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
        <p class="text-sm text-danger-600">{{ $message }}</p>
    @enderror
</section>