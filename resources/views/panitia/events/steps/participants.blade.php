@php
    // Program studi dikelompokkan per fakultas supaya mudah dipindai (F-12).
    $programGroups = $programs->groupBy(fn ($program) => $program->faculty?->name ?? __('event.wizard.participants.other_faculty'));
@endphp

<section x-show="step === 2" x-cloak class="rounded-[18px] border-[1.5px] border-ink-200 bg-surface p-5 sm:p-6">
    <h2 class="font-display text-[19px] font-extrabold tracking-[-0.02em] text-ink-900">{{ __('event.wizard.participants.heading') }}</h2>
    <p class="mt-1 text-sm leading-relaxed text-ink-600">{{ __('event.wizard.participants.lead') }}</p>

    <div role="alert" x-show="stepHasError(2)" x-cloak class="mt-4 rounded-control border-[1.5px] border-danger-500 bg-danger-100 p-3 text-sm text-danger-700">
        <p class="flex items-center gap-1.5 font-medium">
            <x-icon name="triangle-alert" :size="16" /> {{ __('event.wizard.step_error') }}
        </p>
        <ul class="mt-1 list-disc space-y-0.5 pl-5">
            <li x-show="errorFor('audience')" x-text="errorFor('audience')"></li>
            <li x-show="errorFor('cohort')" x-text="errorFor('cohort')"></li>
        </ul>
    </div>

    <div class="mt-5 space-y-5">
        {{-- Audiens --}}
        <fieldset>
            <legend class="text-sm font-medium text-ink-700">{{ __('event.wizard.participants.audience') }}</legend>

            <div class="mt-2 grid gap-2 sm:grid-cols-3">
                @foreach ([
                    ['value' => 'public', 'label' => 'audience_public', 'hint' => 'audience_public_hint', 'icon' => 'globe'],
                    ['value' => 'umb_only', 'label' => 'audience_umb', 'hint' => 'audience_umb_hint', 'icon' => 'graduation-cap'],
                    ['value' => 'restricted', 'label' => 'audience_restricted', 'hint' => 'audience_restricted_hint', 'icon' => 'users'],
                ] as $audience)
                    <label class="cursor-pointer">
                        <input type="radio" name="audience" value="{{ $audience['value'] }}" x-model="form.audience" class="peer sr-only">
                        <span class="flex h-full items-start gap-2.5 rounded-card border-[1.5px] border-ink-200 bg-surface p-3 transition-[box-shadow,border-color] duration-150 hover:border-ink-300 peer-checked:border-ink-900 peer-checked:shadow-sticker peer-focus-visible:ring-3 peer-focus-visible:ring-cobalt-500 peer-focus-visible:ring-offset-2">
                            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-[9px] bg-cobalt-50 text-cobalt-600">
                                <x-icon :name="$audience['icon']" :size="18" />
                            </span>
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold text-ink-900">{{ __('event.wizard.participants.'.$audience['label']) }}</span>
                                <span class="mt-0.5 block text-xs leading-relaxed text-ink-500">{{ __('event.wizard.participants.'.$audience['hint']) }}</span>
                            </span>
                        </span>
                    </label>
                @endforeach
            </div>

            {{-- Peringatan F-12: Mengubah audiens setelah ada pendaftar aktif --}}
            <div x-show="initial.has_active_registrations && form.audience !== initial.audience" x-cloak class="mt-3 rounded-control border-[1.5px] border-amber-500 bg-amber-50 p-3 text-sm text-amber-900">
                <p class="flex items-center gap-1.5 font-medium">
                    <x-icon name="info" :size="16" class="text-amber-600" />
                    Pendaftar yang sudah masuk tidak ikut terpengaruh.
                </p>
            </div>
        </fieldset>

        {{-- Sub-form terbatas --}}
        <div x-show="form.audience === 'restricted'" x-cloak class="rounded-card border-[1.5px] border-ink-200 bg-paper/60 p-4">
            <div class="grid gap-4 lg:grid-cols-2">
                <fieldset>
                    <legend class="text-sm font-medium text-ink-700">{{ __('event.wizard.participants.faculties') }}</legend>
                    <div class="mt-2 max-h-44 space-y-1 overflow-y-auto rounded-control border-[1.5px] border-ink-200 bg-surface p-2">
                        @foreach ($faculties as $faculty)
                            <label class="flex min-h-9 cursor-pointer items-center gap-2 rounded-[6px] px-1.5 text-sm text-ink-700 hover:bg-ink-100/60">
                                <input
                                    type="checkbox"
                                    name="faculty_ids[]"
                                    value="{{ $faculty->id }}"
                                    x-bind:checked="isFacultySelected({{ $faculty->id }})"
                                    x-on:change="toggleFaculty({{ $faculty->id }}, '{{ addslashes($faculty->name) }}')"
                                    class="h-4 w-4 rounded-[4px] border-[1.5px] border-ink-300 text-cobalt-500"
                                >
                                {{ $faculty->name }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <fieldset x-data="{ programSearch: '' }">
                    <div class="flex items-center justify-between gap-2">
                        <legend class="text-sm font-medium text-ink-700">{{ __('event.wizard.participants.programs') }}</legend>
                        <span class="text-xs text-ink-500 tabular" x-show="form.program_ids.length > 0" x-text="form.program_ids.length + ' dipilih'"></span>
                    </div>

                    {{-- Kotak Pencarian Program Studi (F-12) --}}
                    <div class="relative mt-1.5">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-ink-400">
                            <x-icon name="search" :size="14" />
                        </span>
                        <input
                            type="text"
                            x-model="programSearch"
                            placeholder="Cari program studi..."
                            class="min-h-9 w-full rounded-control border-[1.5px] border-ink-200 bg-surface pl-8 pr-7 text-xs text-ink-900 placeholder:text-ink-400 hover:border-ink-300 focus:border-cobalt-500 focus:outline-none"
                        >
                        <button
                            type="button"
                            x-show="programSearch"
                            x-on:click="programSearch = ''"
                            class="absolute inset-y-0 right-0 flex items-center pr-2 text-ink-400 hover:text-ink-600"
                        >
                            <x-icon name="x" :size="12" />
                        </button>
                    </div>

                    <div class="mt-2 max-h-44 space-y-2 overflow-y-auto rounded-control border-[1.5px] border-ink-200 bg-surface p-2">
                        @foreach ($programGroups as $facultyName => $group)
                            <div
                                x-data="{
                                    matchesFacultyGroup() {
                                        if (!programSearch.trim()) return true;
                                        const query = programSearch.toLowerCase().trim();
                                        return {{ Js::from($group->pluck('name')->all()) }}.some(n => n.toLowerCase().includes(query));
                                    }
                                }"
                                x-show="matchesFacultyGroup()"
                            >
                                <p class="px-1.5 pb-1 text-xs font-semibold text-ink-500">{{ $facultyName }}</p>
                                @foreach ($group as $program)
                                    <label
                                        x-show="!programSearch.trim() || '{{ strtolower(addslashes($program->name)) }}'.includes(programSearch.toLowerCase().trim())"
                                        class="flex min-h-9 cursor-pointer items-center gap-2 rounded-[6px] px-1.5 text-sm text-ink-700 hover:bg-ink-100/60"
                                    >
                                        <input
                                            type="checkbox"
                                            name="study_program_ids[]"
                                            value="{{ $program->id }}"
                                            x-bind:checked="isProgramSelected({{ $program->id }})"
                                            x-on:change="toggleProgram({{ $program->id }}, '{{ addslashes($program->name) }}')"
                                            class="h-4 w-4 rounded-[4px] border-[1.5px] border-ink-300 text-cobalt-500"
                                        >
                                        <span>{{ $program->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </fieldset>
            </div>

            <p class="mt-2 text-xs text-ink-500">{{ __('event.wizard.participants.programs_hint') }}</p>

            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <x-input
                    name="cohort_min"
                    type="number"
                    :label="__('event.wizard.participants.cohort_min')"
                    min="2000"
                    max="{{ now()->addYear()->year }}"
                    x-model="form.cohort_min"
                    x-bind:class="errorFor('cohort') ? 'border-danger-500' : ''"
                />

                <x-input
                    name="cohort_max"
                    type="number"
                    :label="__('event.wizard.participants.cohort_max')"
                    min="2000"
                    max="{{ now()->addYear()->year }}"
                    x-model="form.cohort_max"
                    x-bind:class="errorFor('cohort') ? 'border-danger-500' : ''"
                />
            </div>

            <p class="mt-1.5 text-xs text-ink-500">{{ __('event.wizard.participants.cohort_hint') }}</p>
        </div>

        {{-- Ringkasan kalimat syarat (satu sumber: EligibilitySummary di server) --}}
        <div class="rounded-control border-[1.5px] border-cobalt-200 bg-cobalt-50 p-3">
            <p class="text-xs font-medium text-cobalt-700">{{ __('event.wizard.participants.summary_label') }}</p>
            <p class="mt-1 text-sm font-medium leading-relaxed text-ink-900" x-text="eligibilitySummary"></p>
        </div>

        {{-- Kuota, SKP, sertifikat --}}
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <x-input
                    name="quota"
                    type="number"
                    :label="__('event.wizard.participants.quota')"
                    :hint="__('event.wizard.participants.quota_hint')"
                    min="1"
                    max="100000"
                    inputmode="numeric"
                    x-model="form.quota"
                />
            </div>

            <div>
                <x-input
                    name="skp_points"
                    type="number"
                    :label="__('event.wizard.participants.skp')"
                    :hint="__('event.wizard.participants.skp_hint')"
                    min="1"
                    max="100"
                    inputmode="numeric"
                    x-model="form.skp_points"
                />
            </div>
        </div>

        <label class="flex min-h-11 cursor-pointer items-center gap-2.5 text-sm text-ink-700">
            <input type="checkbox" name="certificate_provided" value="1" x-model="form.certificate_provided" class="h-4.5 w-4.5 rounded-[5px] border-[1.5px] border-ink-300 text-cobalt-500">
            {{ __('event.wizard.participants.certificate') }}
        </label>

        <x-input
            name="wa_group_link"
            type="url"
            :label="__('event.wizard.participants.wa_group')"
            :hint="__('event.wizard.participants.wa_group_hint')"
            placeholder="https://chat.whatsapp.com/..."
            maxlength="500"
            x-model="form.wa_group_link"
        />
    </div>
</section>
