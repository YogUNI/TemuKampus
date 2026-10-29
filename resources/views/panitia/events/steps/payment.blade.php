<section x-show="step === 3" x-cloak class="rounded-card border-[1.5px] border-ink-200 bg-surface p-5 sm:p-6">
    <h2 class="font-display text-lg font-semibold tracking-tight">{{ __('event.wizard.payment.heading') }}</h2>
    <p class="mt-1 text-sm leading-relaxed text-ink-600">{{ __('event.wizard.payment.lead') }}</p>

    <div role="alert" x-show="stepHasError(3)" x-cloak class="mt-4 rounded-control border-[1.5px] border-danger-500 bg-danger-100 p-3 text-sm text-danger-700">
        <p class="flex items-center gap-1.5 font-medium">
            <x-icon name="triangle-alert" :size="16" /> {{ __('event.wizard.step_error') }}
        </p>
        <ul class="mt-1 list-disc space-y-0.5 pl-5">
            <li x-show="errorFor('price')" x-text="errorFor('price')"></li>
            <li x-show="errorFor('payment_bank_name')" x-text="errorFor('payment_bank_name')"></li>
            <li x-show="errorFor('payment_account_number')" x-text="errorFor('payment_account_number')"></li>
            <li x-show="errorFor('payment_account_name')" x-text="errorFor('payment_account_name')"></li>
        </ul>
    </div>

    <div class="mt-5 space-y-5">
        <fieldset>
            <legend class="text-sm font-medium text-ink-700">{{ __('event.wizard.payment.type') }}</legend>

            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                <label class="cursor-pointer">
                    <input type="radio" name="is_paid" value="0" x-model.number="form.is_paid" class="peer sr-only">
                    <span class="flex h-full items-start gap-2.5 rounded-card border-[1.5px] border-ink-200 bg-surface p-3 transition-[box-shadow,border-color] duration-150 hover:border-ink-300 peer-checked:border-ink-900 peer-checked:shadow-sticker peer-focus-visible:ring-3 peer-focus-visible:ring-cobalt-500 peer-focus-visible:ring-offset-2">
                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-[9px] bg-mint-100 text-mint-700">
                            <x-icon name="check" :size="18" />
                        </span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-ink-900">{{ __('event.wizard.payment.free') }}</span>
                            <span class="mt-0.5 block text-xs leading-relaxed text-ink-500">{{ __('event.wizard.payment.free_hint') }}</span>
                        </span>
                    </span>
                </label>

                <label class="cursor-pointer">
                    <input type="radio" name="is_paid" value="1" x-model.number="form.is_paid" class="peer sr-only">
                    <span class="flex h-full items-start gap-2.5 rounded-card border-[1.5px] border-ink-200 bg-surface p-3 transition-[box-shadow,border-color] duration-150 hover:border-ink-300 peer-checked:border-ink-900 peer-checked:shadow-sticker peer-focus-visible:ring-3 peer-focus-visible:ring-cobalt-500 peer-focus-visible:ring-offset-2">
                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-[9px] bg-cobalt-50 text-cobalt-600">
                            <x-icon name="ticket" :size="18" />
                        </span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-ink-900">{{ __('event.wizard.payment.paid') }}</span>
                            <span class="mt-0.5 block text-xs leading-relaxed text-ink-500">{{ __('event.wizard.payment.paid_hint') }}</span>
                        </span>
                    </span>
                </label>
            </div>
        </fieldset>

        <div x-show="form.is_paid" x-cloak class="space-y-5 rounded-card border-[1.5px] border-ink-200 bg-paper/60 p-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <x-input
                        name="price"
                        type="number"
                        :label="__('event.wizard.payment.price')"
                        :hint="__('event.wizard.payment.price_hint')"
                        min="1"
                        inputmode="numeric"
                        x-model="form.price"
                        x-bind:class="errorFor('price') ? 'border-danger-500' : ''"
                    />
                    <p class="mt-1 text-sm font-medium tabular text-ink-900" x-text="previewPrice"></p>
                </div>

                <div class="flex flex-col justify-center gap-1">
                    <label class="flex min-h-11 cursor-pointer items-center gap-2.5 text-sm text-ink-700">
                        <input type="checkbox" name="use_unique_code" value="1" x-model="form.use_unique_code" class="h-4.5 w-4.5 rounded-[5px] border-[1.5px] border-ink-300 text-cobalt-500">
                        {{ __('event.wizard.payment.unique_code') }}
                    </label>
                    <p class="text-xs leading-relaxed text-ink-500">{{ __('event.wizard.payment.unique_code_hint') }}</p>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-input
                    name="payment_bank_name"
                    :label="__('event.wizard.payment.bank_name')"
                    :placeholder="__('event.wizard.payment.bank_name_placeholder')"
                    maxlength="100"
                    x-model="form.payment_bank_name"
                    x-bind:class="errorFor('payment_bank_name') ? 'border-danger-500' : ''"
                />

                <x-input
                    name="payment_account_number"
                    :label="__('event.wizard.payment.account_number')"
                    inputmode="numeric"
                    maxlength="50"
                    x-model="form.payment_account_number"
                    x-bind:class="errorFor('payment_account_number') ? 'border-danger-500' : ''"
                />

                <x-input
                    name="payment_account_name"
                    :label="__('event.wizard.payment.account_name')"
                    maxlength="150"
                    x-model="form.payment_account_name"
                    x-bind:class="errorFor('payment_account_name') ? 'border-danger-500' : ''"
                />

                <div class="space-y-1.5">
                    <x-label>{{ __('event.wizard.payment.qris') }}</x-label>

                    <label class="flex cursor-pointer items-center gap-2 rounded-control border-[1.5px] border-dashed border-ink-300 bg-surface px-3 py-2.5 text-sm text-ink-700 hover:border-ink-400">
                        <x-icon name="upload" :size="16" class="text-ink-500" />
                        <span class="truncate" x-show="form.qrisName" x-text="form.qrisName"></span>
                        <span class="truncate" x-show="!form.qrisName">{{ __('event.wizard.info.poster_pick') }}</span>
                        <input type="file" name="payment_qris" accept="image/jpeg,image/png,image/webp" class="sr-only" x-on:change="form.qrisName = $event.target.files?.[0]?.name ?? ''">
                    </label>

                    <p class="text-xs text-ink-500">{{ __('event.wizard.payment.qris_hint') }}</p>
                </div>
            </div>

            <x-textarea
                name="payment_instructions"
                :label="__('event.wizard.payment.instructions')"
                :hint="__('event.wizard.payment.instructions_hint')"
                rows="3"
                x-model="form.payment_instructions"
            />
        </div>
    </div>
</section>
