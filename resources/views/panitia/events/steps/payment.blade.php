<section x-show="step === 3" x-cloak>
    <div class="rounded-[20px] border-[1.5px] border-ink-200 bg-surface p-6">
        <h2 class="font-display text-[19px] font-extrabold tracking-[-0.02em] text-ink-900">{{ __('event.wizard.payment.heading') }}</h2>
        <p class="mt-1 text-[13px] leading-relaxed text-ink-500">{{ __('event.wizard.payment.lead') }}</p>

        {{-- Ringkasan galat langkah ini --}}
        <div role="alert" x-show="stepHasError(3)" x-cloak class="mb-4 rounded-[12px] border-[1.5px] border-danger-500 bg-danger-100 p-3 text-sm text-danger-700">
            <p class="flex items-center gap-1.5 font-semibold">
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

        <div class="grid gap-6">
            {{-- Metode pembayaran: Gratis / Berbayar --}}
            <fieldset>
                <legend class="text-[14px] font-semibold text-ink-900">{{ __('event.wizard.payment.type') }}</legend>

                <div class="mt-2.5 grid gap-3 sm:grid-cols-2">
                    <label class="cursor-pointer {{ $errors->first('is_paid') ? 'ring-2 ring-danger-500 ring-offset-2 rounded-[14px]' : '' }}" x-bind:class="hasActiveRegistrations ? 'pointer-events-none opacity-60' : ''">
                        <input
                            type="radio"
                            name="is_paid"
                            value="0"
                            x-model.number="form.is_paid"
                            x-bind:disabled="hasActiveRegistrations"
                            class="peer sr-only"
                        >
                        <span class="flex h-full items-start gap-3 rounded-[14px] border-[1.5px] p-4 transition-[border-color,background-color] duration-150 hover:border-ink-400 peer-checked:border-ink-900 peer-checked:bg-cobalt-50 peer-focus-visible:ring-2 peer-focus-visible:ring-cobalt-500 peer-focus-visible:ring-offset-2 {{ $errors->first('is_paid') ? 'border-danger-500' : 'border-ink-200' }}">
                            <span class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px] bg-mint-100 text-mint-700">
                                <x-icon name="check" :size="18" />
                            </span>
                            <span class="min-w-0">
                                <span class="block text-[15px] font-bold text-ink-900">{{ __('event.wizard.payment.free') }}</span>
                                <span class="mt-0.5 block text-[13px] leading-relaxed text-ink-500">{{ __('event.wizard.payment.free_hint') }}</span>
                            </span>
                            <span class="ml-auto mt-1 h-4 w-4 shrink-0 rounded-full border-[1.5px] border-ink-300 peer-checked:border-ink-900 peer-checked:bg-cobalt-500 peer-checked:ring-[3px] peer-checked:ring-surface" aria-hidden="true"></span>
                        </span>
                    </label>

                    <label class="cursor-pointer" x-bind:class="hasActiveRegistrations ? 'pointer-events-none opacity-60' : ''">
                        <input
                            type="radio"
                            name="is_paid"
                            value="1"
                            x-model.number="form.is_paid"
                            x-bind:disabled="hasActiveRegistrations"
                            class="peer sr-only"
                        >
                        <span class="flex h-full items-start gap-3 rounded-[14px] border-[1.5px] p-4 transition-[border-color,background-color] duration-150 hover:border-ink-400 peer-checked:border-ink-900 peer-checked:bg-cobalt-50 peer-focus-visible:ring-2 peer-focus-visible:ring-cobalt-500 peer-focus-visible:ring-offset-2 {{ $errors->first('is_paid') ? 'border-danger-500' : 'border-ink-200' }}">
                            <span class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px] bg-cobalt-50 text-cobalt-600">
                                <x-icon name="ticket" :size="18" />
                            </span>
                            <span class="min-w-0">
                                <span class="block text-[15px] font-bold text-ink-900">{{ __('event.wizard.payment.paid') }}</span>
                                <span class="mt-0.5 block text-[13px] leading-relaxed text-ink-500">{{ __('event.wizard.payment.paid_hint') }}</span>
                            </span>
                            <span class="ml-auto mt-1 h-4 w-4 shrink-0 rounded-full border-[1.5px] border-ink-300 peer-checked:border-ink-900 peer-checked:bg-cobalt-500 peer-checked:ring-[3px] peer-checked:ring-surface" aria-hidden="true"></span>
                        </span>
                    </label>
                </div>

                {{-- Kunci BR-14 bila ada pendaftaran aktif --}}
                <div x-show="hasActiveRegistrations" x-cloak class="mt-2.5 flex items-center gap-1.5 text-[12px] font-medium text-amber-700">
                    <x-icon name="lock" :size="13" />
                    Jenis acara dan harga tiket terkunci karena sudah ada pendaftaran aktif (BR-14).
                </div>
            </fieldset>

            {{-- Sub-form pembayaran: disembunyikan jika gratis (BR-20) --}}
            <div x-show="form.is_paid" x-cloak class="grid gap-6 border-t border-ink-100 pt-5">
                {{-- Harga & kode unik --}}
                <div>
                    <h3 class="text-[13px] font-semibold uppercase tracking-wide text-ink-400">{{ __('event.wizard.payment.section_price') }}</h3>

                    <div class="mt-2.5 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="price" class="mb-2 block text-[14px] font-semibold text-ink-900">{{ __('event.wizard.payment.price') }} <span class="text-ink-400">(rupiah)</span></label>
                            <div class="relative">
                                <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-[15px] font-semibold text-ink-500">Rp</span>
                                <input
                                    id="price"
                                    name="price"
                                    type="number"
                                    min="1000"
                                    max="10000000"
                                    inputmode="numeric"
                                    x-model="form.price"
                                    x-bind:readonly="hasActiveRegistrations"
                                    placeholder="25000"
                                    class="block h-[50px] w-full rounded-[12px] border-[1.5px] bg-surface pl-11 pr-4 text-[16px] font-medium tabular text-ink-900 placeholder:text-ink-400 transition-colors duration-150 hover:border-ink-500 focus:border-ink-900 focus:outline-none focus:ring-2 focus:ring-cobalt-500 {{ $errors->first('price') ? 'border-danger-500' : 'border-ink-900' }}"
                                >
                            </div>
                            <p class="mt-1.5 text-[12px] text-ink-500">{{ __('event.wizard.payment.price_hint') }}</p>
                        </div>

                        <div class="flex items-start gap-3 rounded-[12px] border-[1.5px] border-ink-200 bg-paper/60 p-3.5">
                            <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-[9px] bg-surface text-cobalt-600">
                                <x-icon name="badge-percent" :size="16" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-[14px] font-semibold text-ink-900">{{ __('event.wizard.payment.unique_code') }}</p>
                                <p class="mt-0.5 text-[12px] leading-relaxed text-ink-500">{{ __('event.wizard.payment.unique_code_hint') }}</p>
                            </div>
                            <label class="relative ml-auto inline-flex shrink-0 cursor-pointer items-center">
                                <input
                                    type="checkbox"
                                    name="use_unique_code"
                                    value="1"
                                    x-model="form.use_unique_code"
                                    x-bind:disabled="hasActiveRegistrations"
                                    class="peer sr-only"
                                >
                                <span class="relative h-7 w-12 rounded-full border-[1.5px] border-ink-900 bg-ink-200 transition-colors duration-150 peer-checked:bg-cobalt-500">
                                    <span class="absolute left-0.5 top-0.5 h-[22px] w-[22px] rounded-full bg-white shadow-sm transition-transform duration-150 peer-checked:translate-x-5" aria-hidden="true"></span>
                                </span>
                                <span class="sr-only" x-text="form.use_unique_code ? '{{ __('event.wizard.payment.unique_code_off') }}' : '{{ __('event.wizard.payment.unique_code_toggle') }}'"></span>
                            </label>
                        </div>
                    </div>
                </div>

                {{-- Data rekening & QRIS --}}
                <div>
                    <h3 class="text-[13px] font-semibold uppercase tracking-wide text-ink-400">{{ __('event.wizard.payment.section_account') }}</h3>

                    <div class="mt-2.5 grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="payment_bank_name" class="mb-2 block text-[14px] font-semibold text-ink-900">{{ __('event.wizard.payment.bank_name') }}</label>
                            <input
                                id="payment_bank_name"
                                name="payment_bank_name"
                                type="text"
                                maxlength="60"
                                x-model="form.payment_bank_name"
                                placeholder="[Nama bank]"
                                class="block h-[50px] w-full rounded-[12px] border-[1.5px] border-ink-900 bg-surface px-4 text-[15px] font-medium text-ink-900 placeholder:text-ink-400 transition-colors duration-150 hover:border-ink-500 focus:border-ink-900 focus:outline-none focus:ring-2 focus:ring-cobalt-500"
                            >
                        </div>

                        <div>
                            <label for="payment_account_number" class="mb-2 block text-[14px] font-semibold text-ink-900">{{ __('event.wizard.payment.account_number') }}</label>
                            <input
                                id="payment_account_number"
                                name="payment_account_number"
                                type="text"
                                inputmode="numeric"
                                maxlength="30"
                                x-model="form.payment_account_number"
                                placeholder="[Nomor rekening]"
                                class="block h-[50px] w-full rounded-[12px] border-[1.5px] border-ink-900 bg-surface px-4 text-[15px] font-medium tabular text-ink-900 placeholder:text-ink-400 transition-colors duration-150 hover:border-ink-500 focus:border-ink-900 focus:outline-none focus:ring-2 focus:ring-cobalt-500"
                            >
                        </div>

                        <div>
                            <label for="payment_account_name" class="mb-2 block text-[14px] font-semibold text-ink-900">{{ __('event.wizard.payment.account_name') }}</label>
                            <input
                                id="payment_account_name"
                                name="payment_account_name"
                                type="text"
                                maxlength="100"
                                x-model="form.payment_account_name"
                                placeholder="[Nama pemilik rekening]"
                                class="block h-[50px] w-full rounded-[12px] border-[1.5px] border-ink-900 bg-surface px-4 text-[15px] font-medium text-ink-900 placeholder:text-ink-400 transition-colors duration-150 hover:border-ink-500 focus:border-ink-900 focus:outline-none focus:ring-2 focus:ring-cobalt-500"
                            >
                        </div>
                    </div>

                    {{-- QRIS opsional --}}
                    <div class="mt-4 space-y-1.5">
                        <span class="block text-[14px] font-semibold text-ink-900">{{ __('event.wizard.payment.qris') }}</span>
                        <input type="hidden" name="remove_qris" :value="form.qrisRemoved ? '1' : '0'">

                        <div class="rounded-[12px] border-2 border-dashed border-ink-300 bg-paper/60 p-3">
                            <div x-show="form.qrisUrl" x-cloak class="flex items-start gap-3">
                                <img :src="form.qrisUrl" alt="QRIS" class="h-20 w-20 shrink-0 rounded-[10px] border-[1.5px] border-ink-900 bg-white object-contain p-1">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-ink-900" x-text="form.qrisName"></p>
                                    <p class="mt-0.5 text-xs text-ink-500">{{ __('event.wizard.payment.qris_hint') }}</p>
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        <label class="inline-flex min-h-9 cursor-pointer items-center rounded-[9px] border-[1.5px] border-ink-900 bg-surface px-3 text-xs font-semibold text-ink-900 hover:bg-ink-100">
                                            Ganti
                                            <input type="file" name="payment_qris" accept="image/jpeg,image/png,image/webp" class="sr-only" x-on:change="pickQris($event)">
                                        </label>
                                        <button type="button" x-on:click="removeQris()" class="inline-flex min-h-9 items-center rounded-[9px] px-3 text-xs font-semibold text-danger-600 hover:bg-danger-100">
                                            Hapus
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <label x-show="!form.qrisUrl" class="flex cursor-pointer flex-col items-center gap-1.5 py-5 text-center">
                                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-surface text-ink-500 shadow-sm">
                                    <x-icon name="upload" :size="18" />
                                </span>
                                <span class="text-[13px] font-semibold text-ink-900">Tarik gambar QRIS ke sini</span>
                                <span class="text-[12px] text-ink-500">{{ __('event.wizard.payment.qris_hint') }}</span>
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
                            <p class="text-sm text-danger-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Instruksi tambahan --}}
                <div>
                    <label for="payment_instructions" class="mb-2 block text-[14px] font-semibold text-ink-900">{{ __('event.wizard.payment.instructions') }}</label>
                    <textarea
                        id="payment_instructions"
                        name="payment_instructions"
                        rows="3"
                        maxlength="1000"
                        x-model="form.payment_instructions"
                        placeholder="{{ __('event.wizard.payment.instructions_placeholder') }}"
                        class="block w-full resize-y rounded-[12px] border-[1.5px] border-ink-200 bg-surface px-4 py-3 text-[15px] leading-relaxed text-ink-900 placeholder:text-ink-400 transition-colors duration-150 hover:border-ink-500 focus:border-ink-900 focus:outline-none focus:ring-2 focus:ring-cobalt-500"
                    ></textarea>
                    <p x-show="!form.payment_instructions.trim()" class="mt-1.5 text-[12px] text-ink-500">{{ __('event.wizard.payment.instructions_hint') }}</p>
                </div>
            </div>
        </div>
    </div>
</section>