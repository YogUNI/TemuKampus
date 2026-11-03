<section x-show="step === 3" x-cloak class="rounded-[18px] border-[1.5px] border-ink-200 bg-surface p-5 sm:p-6">
    <h2 class="font-display text-[19px] font-extrabold tracking-[-0.02em] text-ink-900">{{ __('event.wizard.payment.heading') }}</h2>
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
            <li x-show="errorFor('payment_qris')" x-text="errorFor('payment_qris')"></li>
        </ul>
    </div>

    <div class="mt-5 space-y-5">
        <fieldset>
            <legend class="text-sm font-medium text-ink-700">{{ __('event.wizard.payment.type') }}</legend>

            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                <label class="cursor-pointer" x-bind:class="initial.has_active_registrations ? 'opacity-60 cursor-not-allowed' : ''">
                    <input
                        type="radio"
                        name="is_paid"
                        value="0"
                        x-model.number="form.is_paid"
                        x-bind:disabled="initial.has_active_registrations"
                        class="peer sr-only"
                    >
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

                <label class="cursor-pointer" x-bind:class="initial.has_active_registrations ? 'opacity-60 cursor-not-allowed' : ''">
                    <input
                        type="radio"
                        name="is_paid"
                        value="1"
                        x-model.number="form.is_paid"
                        x-bind:disabled="initial.has_active_registrations"
                        class="peer sr-only"
                    >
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

            {{-- Kunci BR-14 bila ada pendaftaran aktif --}}
            <div x-show="initial.has_active_registrations" x-cloak class="mt-2.5 flex items-center gap-1.5 text-xs font-medium text-amber-700">
                <x-icon name="lock" :size="13" />
                Jenis acara dan harga tiket terkunci karena sudah ada pendaftaran aktif (BR-14).
            </div>
        </fieldset>

        {{-- Sub-form pembayaran: disembunyikan dan dikosongkan jika acara gratis (BR-20) --}}
        <div x-show="form.is_paid" x-cloak class="space-y-5 rounded-card border-[1.5px] border-ink-200 bg-paper/60 p-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <x-input
                        name="price"
                        type="number"
                        :label="__('event.wizard.payment.price')"
                        :hint="__('event.wizard.payment.price_hint')"
                        min="1000"
                        max="10000000"
                        inputmode="numeric"
                        x-model="form.price"
                        x-bind:readonly="initial.has_active_registrations"
                        x-bind:class="errorFor('price') ? 'border-danger-500' : ''"
                    />
                    <p class="mt-1 text-sm font-medium tabular text-ink-900" x-text="previewPrice"></p>
                </div>

                <div class="flex flex-col justify-center gap-1">
                    <label class="flex min-h-11 cursor-pointer items-center gap-2.5 text-sm text-ink-700">
                        <input
                            type="checkbox"
                            name="use_unique_code"
                            value="1"
                            x-model="form.use_unique_code"
                            class="h-4.5 w-4.5 rounded-[5px] border-[1.5px] border-ink-300 text-cobalt-500"
                        >
                        {{ __('event.wizard.payment.unique_code') }}
                    </label>
                    <p class="text-xs leading-relaxed text-ink-500">{{ __('event.wizard.payment.unique_code_hint') }}</p>
                </div>
            </div>

            {{-- Pratinjau Pembayaran Peserta (F-13) --}}
            <div class="rounded-control border-[1.5px] border-mint-700/30 bg-mint-50/60 p-3.5 text-sm text-ink-900" x-show="form.price && Number(form.price) > 0" x-cloak>
                <p class="text-xs font-semibold uppercase tracking-wider text-mint-800">Pratinjau Pembayaran Peserta</p>
                <div class="mt-1 flex flex-wrap items-center justify-between gap-2">
                    <p class="font-display text-base font-bold text-ink-900">
                        Peserta akan melihat: <span class="text-cobalt-600 tabular" x-text="paymentPreviewText"></span>
                    </p>
                    <button
                        type="button"
                        x-on:click="copyPaymentPreview()"
                        class="inline-flex min-h-8 items-center gap-1.5 rounded-control border border-ink-300 bg-surface px-2.5 text-xs font-medium text-ink-700 hover:bg-ink-100"
                    >
                        <x-icon name="copy" :size="13" />
                        <span x-text="form.copiedPaymentPreview ? 'Tersalin!' : 'Salin nominal'"></span>
                    </button>
                </div>
                <p class="mt-1 text-xs text-ink-600" x-show="form.use_unique_code">
                    Nominal transfer ditambahkan 3 digit kode unik otomatis agar verifikasi mutasi rekening lebih mudah dan akurat.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-input
                    name="payment_bank_name"
                    :label="__('event.wizard.payment.bank_name')"
                    :placeholder="__('event.wizard.payment.bank_name_placeholder')"
                    maxlength="60"
                    x-model="form.payment_bank_name"
                    x-bind:class="errorFor('payment_bank_name') ? 'border-danger-500' : ''"
                />

                <x-input
                    name="payment_account_number"
                    :label="__('event.wizard.payment.account_number')"
                    placeholder="Contoh: 1234567890"
                    inputmode="numeric"
                    maxlength="30"
                    x-model="form.payment_account_number"
                    x-bind:class="errorFor('payment_account_number') ? 'border-danger-500' : ''"
                />

                <x-input
                    name="payment_account_name"
                    :label="__('event.wizard.payment.account_name')"
                    placeholder="Nama pemilik rekening"
                    maxlength="100"
                    x-model="form.payment_account_name"
                    x-bind:class="errorFor('payment_account_name') ? 'border-danger-500' : ''"
                />

                {{-- Unggah QRIS Pembayaran (F-13) --}}
                <div class="space-y-1.5">
                    <x-label>{{ __('event.wizard.payment.qris') }}</x-label>
                    <input type="hidden" name="remove_qris" :value="form.qrisRemoved ? '1' : '0'">

                    <div class="rounded-card border-[1.5px] border-dashed border-ink-300 bg-paper/60 p-3">
                        <div x-show="form.qrisUrl" x-cloak class="flex items-start gap-3">
                            <img :src="form.qrisUrl" alt="QRIS Acara" class="h-20 w-20 shrink-0 rounded-[8px] border-[1.5px] border-ink-900 bg-white object-contain p-1">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-ink-900" x-text="form.qrisName"></p>
                                <p class="mt-0.5 text-xs text-ink-500">{{ __('event.wizard.payment.qris_hint') }}</p>

                                <div class="mt-2 flex flex-wrap gap-2">
                                    <label class="inline-flex min-h-8 cursor-pointer items-center rounded-control border-[1.5px] border-ink-900 bg-surface px-2.5 text-xs font-medium text-ink-900 hover:bg-ink-100">
                                        Ganti QRIS
                                        <input type="file" name="payment_qris" accept="image/jpeg,image/png,image/webp" class="sr-only" x-on:change="pickQris($event)">
                                    </label>
                                    <button type="button" x-on:click="removeQris()" class="inline-flex min-h-8 items-center rounded-control px-2.5 text-xs font-medium text-danger-600 hover:bg-danger-100">
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        </div>

                        <label x-show="!form.qrisUrl" class="flex cursor-pointer flex-col items-center gap-1.5 py-4 text-center">
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-surface text-ink-500">
                                <x-icon name="upload" :size="18" />
                            </span>
                            <span class="text-xs font-medium text-ink-900">Unggah berkas QRIS</span>
                            <span class="text-[11px] leading-relaxed text-ink-500">{{ __('event.wizard.payment.qris_hint') }}</span>
                            <input
                                type="file"
                                name="payment_qris"
                                accept="image/jpeg,image/png,image/webp"
                                class="sr-only"
                                x-ref="qris"
                                x-on:change="pickQris($event)"
                            >
                        </label>
                    </div>

                    @error('payment_qris')
                        <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <x-textarea
                name="payment_instructions"
                :label="__('event.wizard.payment.instructions')"
                :hint="__('event.wizard.payment.instructions_hint')"
                rows="3"
                maxlength="1000"
                x-model="form.payment_instructions"
            />
        </div>
    </div>
</section>
