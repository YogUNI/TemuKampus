<section x-show="step === 0" x-cloak class="rounded-card border-[1.5px] border-ink-200 bg-surface p-5 sm:p-6">
    <h2 class="font-display text-lg font-semibold tracking-tight">{{ __('event.wizard.info.heading') }}</h2>
    <p class="mt-1 text-sm leading-relaxed text-ink-600">{{ __('event.wizard.info.lead') }}</p>

    {{-- Ringkasan galat langkah ini (teks, bukan hanya warna) --}}
    <div role="alert" x-show="stepHasError(0)" x-cloak class="mt-4 rounded-control border-[1.5px] border-danger-500 bg-danger-100 p-3 text-sm text-danger-700">
        <p class="flex items-center gap-1.5 font-medium">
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
        <div>
            <x-input
                name="title"
                :label="__('event.wizard.info.title')"
                :hint="__('event.wizard.info.title_hint')"
                :placeholder="__('event.wizard.info.title_placeholder')"
                maxlength="160"
                required
                x-model="form.title"
                x-bind:aria-invalid="errorFor('title') ? 'true' : 'false'"
                x-bind:class="errorFor('title') ? 'border-danger-500' : ''"
            />
            <p class="mt-1 text-right text-xs tabular text-ink-500" x-text="form.title.length + '/160'"></p>
        </div>

        {{-- Slug: otomatis dari judul, bisa diubah selama draf --}}
        <div class="space-y-1.5">
            <x-label for="slug" :required="true">{{ __('event.wizard.info.slug') }}</x-label>

            <div class="flex flex-wrap items-center gap-2">
                <span class="shrink-0 rounded-control bg-ink-100 px-2.5 py-2.5 text-sm text-ink-500">temukampus.test/e/</span>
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
                    class="min-h-11 min-w-0 flex-1 rounded-control border-[1.5px] border-ink-200 bg-surface px-3.5 py-2.5 text-base text-ink-900 placeholder:text-ink-400 hover:border-ink-300 read-only:bg-ink-100 read-only:text-ink-500 read-only:cursor-not-allowed"
                >
            </div>

            <p x-show="!form.is_published" class="text-sm text-ink-500">{{ __('event.wizard.info.slug_hint') }}</p>
            <p x-show="form.is_published" x-cloak class="flex items-center gap-1.5 text-sm font-medium text-amber-700">
                <x-icon name="lock" :size="14" />
                {{ __('event.wizard.info.slug_locked') }}
            </p>
        </div>

        <x-select name="category_id" :label="__('event.wizard.info.category')" required
            x-model="form.category"
            x-bind:aria-invalid="errorFor('category') ? 'true' : 'false'"
            x-bind:class="errorFor('category') ? 'border-danger-500' : ''"
        >
            <option value="">{{ __('event.wizard.info.category_placeholder') }}</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}">{{ $category->name }}</option>
            @endforeach
        </x-select>

        <div>
            <x-textarea
                name="summary"
                :label="__('event.wizard.info.summary')"
                :hint="__('event.wizard.info.summary_hint')"
                rows="2"
                maxlength="280"
                x-model="form.summary"
            />
            <p class="mt-1 text-right text-xs tabular text-ink-500" x-text="form.summary.length + '/280'"></p>
        </div>

        {{-- Deskripsi Markdown dengan toolbar dan tab pratinjau --}}
        <div class="space-y-1.5" x-data="{ tab: 'tulis' }">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <x-label for="description" :required="true">{{ __('event.wizard.info.description') }}</x-label>

                <div class="flex gap-0.5 rounded-control border-[1.5px] border-ink-200 bg-surface p-0.5 text-xs">
                    <button
                        type="button"
                        x-on:click="tab = 'tulis'"
                        x-bind:class="tab === 'tulis' ? 'bg-ink-900 text-white' : 'text-ink-600 hover:bg-ink-100'"
                        class="min-h-11 rounded-[6px] px-3 font-medium"
                    >{{ __('event.wizard.info.write') }}</button>
                    <button
                        type="button"
                        x-on:click="tab = 'pratinjau'"
                        x-bind:class="tab === 'pratinjau' ? 'bg-ink-900 text-white' : 'text-ink-600 hover:bg-ink-100'"
                        class="min-h-11 rounded-[6px] px-3 font-medium"
                    >{{ __('event.wizard.info.preview_tab') }}</button>
                </div>
            </div>

            <div x-show="tab === 'tulis'">
                <div class="flex flex-wrap items-center gap-0.5 rounded-t-control border-[1.5px] border-b-0 border-ink-200 bg-paper p-1">
                    <button type="button" x-on:click="insertMarkdown('bold')" :aria-label="'{{ __('event.wizard.info.toolbar.bold') }}'" :title="'{{ __('event.wizard.info.toolbar.bold') }}'"
                        class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-[6px] font-display text-sm font-bold text-ink-700 hover:bg-ink-100">B</button>
                    <button type="button" x-on:click="insertMarkdown('italic')" :aria-label="'{{ __('event.wizard.info.toolbar.italic') }}'" :title="'{{ __('event.wizard.info.toolbar.italic') }}'"
                        class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-[6px] font-display text-sm italic text-ink-700 hover:bg-ink-100">I</button>
                    <button type="button" x-on:click="insertMarkdown('list')" :aria-label="'{{ __('event.wizard.info.toolbar.list') }}'" :title="'{{ __('event.wizard.info.toolbar.list') }}'"
                        class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-[6px] text-ink-700 hover:bg-ink-100"><x-icon name="menu" :size="16" /></button>
                    <button type="button" x-on:click="insertMarkdown('link')" :aria-label="'{{ __('event.wizard.info.toolbar.link') }}'" :title="'{{ __('event.wizard.info.toolbar.link') }}'"
                        class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-[6px] text-ink-700 hover:bg-ink-100"><x-icon name="arrow-right" :size="16" class="-rotate-45" /></button>
                </div>

                <textarea
                    id="description"
                    name="description"
                    rows="9"
                    maxlength="10000"
                    x-ref="description"
                    x-model="form.description"
                    class="w-full rounded-b-control border-[1.5px] border-ink-200 bg-surface px-3.5 py-2.5 text-base text-ink-900 placeholder:text-ink-400 hover:border-ink-300"
                ></textarea>
            </div>

            <div x-show="tab === 'pratinjau'" x-cloak class="min-h-32 rounded-control border-[1.5px] border-ink-200 bg-surface p-3.5">
                <p x-show="!form.description.trim()" class="text-sm text-ink-500">{{ __('event.wizard.info.preview_empty') }}</p>
                <div class="event-prose" x-html="descriptionHtml"></div>
            </div>

            <p class="text-sm text-ink-500">{{ __('event.wizard.info.description_hint') }}</p>
        </div>

        {{-- Poster: unggah, validasi, dan pratinjau (F-11) --}}
        <div class="space-y-1.5">
            <x-label>{{ __('event.wizard.info.poster') }}</x-label>
            <input type="hidden" name="remove_poster" :value="form.posterRemoved ? '1' : '0'">

            <div class="rounded-card border-[1.5px] border-dashed border-ink-300 bg-paper/60 p-3">
                <div x-show="form.posterUrl" x-cloak class="flex items-start gap-3">
                    <img :src="form.posterUrl" :alt="'Poster ' + (form.title || 'acara')" class="h-28 w-[90px] shrink-0 rounded-[10px] border-[1.5px] border-ink-900 object-cover">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-ink-900" x-text="form.posterName"></p>
                        <p class="mt-0.5 text-xs text-ink-500">{{ __('event.wizard.info.poster_hint') }}</p>

                        <div class="mt-2 flex flex-wrap gap-2">
                            <label class="inline-flex min-h-9 cursor-pointer items-center rounded-control border-[1.5px] border-ink-900 bg-surface px-3 text-sm font-medium text-ink-900 hover:bg-ink-100">
                                {{ __('event.wizard.info.poster_change') }}
                                <input type="file" name="poster" accept="image/jpeg,image/png,image/webp" class="sr-only" x-on:change="pickPoster($event)">
                            </label>
                            <button type="button" x-on:click="removePoster()" class="inline-flex min-h-9 items-center rounded-control px-3 text-sm font-medium text-danger-600 hover:bg-danger-100">
                                {{ __('event.wizard.info.poster_remove') }}
                            </button>
                        </div>
                    </div>
                </div>

                <label x-show="!form.posterUrl" class="flex cursor-pointer flex-col items-center gap-2 py-6 text-center">
                    <span class="flex h-11 w-11 items-center justify-center rounded-full bg-surface text-ink-500">
                        <x-icon name="upload" :size="20" />
                    </span>
                    <span class="text-sm font-medium text-ink-900">{{ __('event.wizard.info.poster_pick') }}</span>
                    <span class="max-w-xs text-xs leading-relaxed text-ink-500">{{ __('event.wizard.info.poster_hint') }}</span>
                    <input
                        type="file"
                        name="poster"
                        accept="image/jpeg,image/png,image/webp"
                        class="sr-only"
                        x-ref="poster"
                        x-on:change="pickPoster($event)"
                    >
                </label>
            </div>

            @error('poster')
                <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
            @enderror

            <p class="text-xs text-ink-500">{{ __('event.wizard.info.poster_required') }}</p>
        </div>
    </div>
</section>
