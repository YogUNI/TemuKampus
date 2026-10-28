<section x-show="step === 1" x-cloak class="rounded-card border-[1.5px] border-ink-200 bg-surface p-5 sm:p-6">
    <h2 class="font-display text-lg font-semibold tracking-tight">{{ __('event.wizard.schedule.heading') }}</h2>
    <p class="mt-1 text-sm leading-relaxed text-ink-600">{{ __('event.wizard.schedule.lead') }}</p>

    <div role="alert" x-show="stepHasError(1)" x-cloak class="mt-4 rounded-control border-[1.5px] border-danger-500 bg-danger-100 p-3 text-sm text-danger-700">
        <p class="flex items-center gap-1.5 font-medium">
            <x-icon name="triangle-alert" :size="16" /> {{ __('event.wizard.step_error') }}
        </p>
        <ul class="mt-1 list-disc space-y-0.5 pl-5">
            <li x-show="errorFor('location_name')" x-text="errorFor('location_name')"></li>
            <li x-show="errorFor('online_url')" x-text="errorFor('online_url')"></li>
            <li x-show="errorFor('start_at')" x-text="errorFor('start_at')"></li>
            <li x-show="errorFor('end_at')" x-text="errorFor('end_at')"></li>
        </ul>
    </div>

    <div class="mt-5 space-y-5">
        {{-- Format acara --}}
        <fieldset>
            <legend class="text-sm font-medium text-ink-700">{{ __('event.wizard.schedule.format') }}</legend>

            <div class="mt-2 grid gap-2 sm:grid-cols-3">
                @foreach ([
                    ['value' => 'offline', 'label' => 'format_offline', 'hint' => 'format_offline_hint', 'icon' => 'map-pin'],
                    ['value' => 'online', 'label' => 'format_online', 'hint' => 'format_online_hint', 'icon' => 'users'],
                    ['value' => 'hybrid', 'label' => 'format_hybrid', 'hint' => 'format_hybrid_hint', 'icon' => 'globe'],
                ] as $format)
                    <label class="cursor-pointer">
                        <input type="radio" name="format" value="{{ $format['value'] }}" x-model="form.format" class="peer sr-only">
                        <span class="flex h-full items-start gap-2.5 rounded-card border-[1.5px] border-ink-200 bg-surface p-3 transition-[box-shadow,border-color] duration-150 hover:border-ink-300 peer-checked:border-ink-900 peer-checked:shadow-sticker peer-focus-visible:ring-3 peer-focus-visible:ring-cobalt-500 peer-focus-visible:ring-offset-2">
                            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-[9px] bg-cobalt-50 text-cobalt-600">
                                <x-icon :name="$format['icon']" :size="18" />
                            </span>
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold text-ink-900">{{ __('event.wizard.schedule.'.$format['label']) }}</span>
                                <span class="mt-0.5 block text-xs leading-relaxed text-ink-500">{{ __('event.wizard.schedule.'.$format['hint']) }}</span>
                            </span>
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        {{-- Lokasi (tatap muka / hibrida) --}}
        <div x-show="form.format !== 'online'" class="grid gap-4 sm:grid-cols-2">
            <x-input
                name="location_name"
                :label="__('event.wizard.schedule.location_name')"
                :placeholder="__('event.wizard.schedule.location_name_placeholder')"
                maxlength="160"
                x-model="form.location_name"
                x-bind:aria-invalid="errorFor('location_name') ? 'true' : 'false'"
                x-bind:class="errorFor('location_name') ? 'border-danger-500' : ''"
            />

            <x-input
                name="location_address"
                :label="__('event.wizard.schedule.location_address')"
                :placeholder="__('event.wizard.schedule.location_address_placeholder')"
                maxlength="255"
                x-model="form.location_address"
            />
        </div>

        {{-- Tautan meeting (daring / hibrida) --}}
        <div x-show="form.format !== 'offline'" x-cloak>
            <x-input
                name="online_url"
                type="url"
                :label="__('event.wizard.schedule.online_url')"
                :hint="__('event.wizard.schedule.online_url_hint')"
                placeholder="https://meet.example.com/abc-defg"
                maxlength="500"
                x-model="form.online_url"
                x-bind:aria-invalid="errorFor('online_url') ? 'true' : 'false'"
                x-bind:class="errorFor('online_url') ? 'border-danger-500' : ''"
            />
        </div>

        {{-- Waktu pelaksanaan --}}
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="space-y-1.5">
                <x-label for="start_at" :required="true">{{ __('event.wizard.schedule.start_at') }}</x-label>
                <div class="relative">
                    <input
                        id="start_at"
                        name="start_at"
                        type="datetime-local"
                        x-model="form.start_at"
                        class="min-h-11 w-full rounded-control border-[1.5px] bg-surface py-2.5 pl-3.5 pr-14 text-base text-ink-900 hover:border-ink-300"
                        x-bind:class="errorFor('start_at') ? 'border-danger-500' : 'border-ink-200'"
                    >
                    <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-sm text-ink-500">{{ __('event.wizard.schedule.timezone') }}</span>
                </div>
            </div>

            <div class="space-y-1.5">
                <x-label for="end_at" :required="true">{{ __('event.wizard.schedule.end_at') }}</x-label>
                <div class="relative">
                    <input
                        id="end_at"
                        name="end_at"
                        type="datetime-local"
                        x-model="form.end_at"
                        class="min-h-11 w-full rounded-control border-[1.5px] bg-surface py-2.5 pl-3.5 pr-14 text-base text-ink-900 hover:border-ink-300"
                        x-bind:class="errorFor('end_at') ? 'border-danger-500' : 'border-ink-200'"
                    >
                    <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-sm text-ink-500">{{ __('event.wizard.schedule.timezone') }}</span>
                </div>
            </div>
        </div>

        <p class="flex items-center gap-1.5 text-xs text-ink-500">
            <x-icon name="info" :size="14" />
            {{ __('event.wizard.schedule.duration_hint') }}
        </p>

        {{-- Jendela pendaftaran --}}
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="space-y-1.5">
                <x-label for="registration_open_at">{{ __('event.wizard.schedule.registration_open') }}</x-label>
                <div class="relative">
                    <input
                        id="registration_open_at"
                        name="registration_open_at"
                        type="datetime-local"
                        x-model="form.registration_open_at"
                        class="min-h-11 w-full rounded-control border-[1.5px] border-ink-200 bg-surface py-2.5 pl-3.5 pr-14 text-base text-ink-900 hover:border-ink-300"
                    >
                    <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-sm text-ink-500">{{ __('event.wizard.schedule.timezone') }}</span>
                </div>
            </div>

            <div class="space-y-1.5">
                <x-label for="registration_close_at">{{ __('event.wizard.schedule.registration_close') }}</x-label>
                <div class="relative">
                    <input
                        id="registration_close_at"
                        name="registration_close_at"
                        type="datetime-local"
                        x-model="form.registration_close_at"
                        class="min-h-11 w-full rounded-control border-[1.5px] border-ink-200 bg-surface py-2.5 pl-3.5 pr-14 text-base text-ink-900 hover:border-ink-300"
                    >
                    <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-sm text-ink-500">{{ __('event.wizard.schedule.timezone') }}</span>
                </div>
            </div>
        </div>

        <p class="flex items-center gap-1.5 text-xs text-ink-500">
            <x-icon name="info" :size="14" />
            {{ __('event.wizard.schedule.registration_hint') }}
        </p>
    </div>
</section>
