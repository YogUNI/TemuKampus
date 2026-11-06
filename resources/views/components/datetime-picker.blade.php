@props([
    'name',
    'id' => null,
    'label' => null,
    'required' => false,
    'placeholder' => 'Pilih tanggal & waktu...',
    'align' => 'left',
    'errorExpr' => null,
])

@php
    $id = $id ?? $name;
@endphp

<div class="space-y-1.5">
    @if ($label)
        <x-label :for="$id.'_trigger'" :required="$required">{{ $label }}</x-label>
    @endif

    <div
        class="relative"
        x-data="datetimePicker({
            field: '{{ $name }}',
            initialValue: form.{{ $name }} || ''
        })"
        @click.outside="open = false"
        @keydown.escape.window="open = false"
    >
        {{-- Pemicu / Tombol Input --}}
        <button
            type="button"
            id="{{ $id }}_trigger"
            @click="toggle()"
            class="group flex min-h-12 w-full items-center justify-between rounded-[12px] border-[1.5px] bg-surface px-3.5 text-left transition-all duration-150 hover:border-ink-400 focus:outline-none focus:ring-2 focus:ring-cobalt-500"
            :class="{
                'border-danger-500 bg-danger-50/15': errorFor('{{ $name }}'),
                'border-ink-900 ring-2 ring-cobalt-500/20': open,
                'border-ink-200': !open && !errorFor('{{ $name }}')
            }"
            aria-haspopup="dialog"
            :aria-expanded="open"
        >
            <div class="flex items-center gap-2.5 min-w-0 pr-2">
                <span
                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-[8px] transition-colors"
                    :class="value ? 'bg-cobalt-50 text-cobalt-600' : 'bg-ink-100 text-ink-500 group-hover:text-ink-700'"
                >
                    <x-icon name="calendar" :size="15" />
                </span>

                <template x-if="value">
                    <div class="truncate">
                        <span class="text-[13px] sm:text-[14px] font-bold text-ink-900" x-text="formattedDate"></span>
                        <span class="text-[12px] sm:text-[13px] font-medium text-ink-500" x-text="' • ' + formattedTime + ' WIB'"></span>
                    </div>
                </template>

                <template x-if="!value">
                    <span class="text-[14px] text-ink-400 font-normal">{{ $placeholder }}</span>
                </template>
            </div>

            <div class="flex items-center gap-1.5 shrink-0">
                <template x-if="value">
                    <span
                        role="button"
                        tabindex="0"
                        @click.stop="clear()"
                        @keydown.enter.stop="clear()"
                        class="flex h-6 w-6 items-center justify-center rounded-full text-ink-400 hover:bg-ink-100 hover:text-ink-700 transition"
                        title="Hapus tanggal"
                    >
                        <x-icon name="x" :size="13" />
                    </span>
                </template>
                <span class="rounded-[6px] bg-ink-100 px-2 py-0.5 text-[11px] font-bold text-ink-600">WIB</span>
                <span class="text-ink-400 transition-transform duration-200" :class="open ? 'rotate-180 text-ink-900' : ''">
                    <x-icon name="chevron-down" :size="14" />
                </span>
            </div>
        </button>

        {{-- Hidden input untuk pengiriman form standar / pembacaan tes --}}
        <input
            type="hidden"
            name="{{ $name }}"
            id="{{ $id }}"
            :value="value"
            @if ($required) required @endif
        >

        {{-- Dropdown Kalender Elegan & Ramping --}}
        <div
            x-show="open"
            x-cloak
            class="absolute z-50 mt-1.5 w-[290px] sm:w-[305px] rounded-[16px] border border-ink-200 bg-surface p-3.5 shadow-[0_12px_36px_-6px_rgba(15,23,42,0.18)] {{ $align === 'right' ? 'right-0' : 'left-0' }}"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-95 translate-y-1"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 translate-y-1"
        >
            {{-- Header Bulan & Tahun: Bersih, Ramping, & Presisi --}}
            <div class="flex items-center justify-between pb-2 border-b border-ink-100">
                <button
                    type="button"
                    @click="prevMonth()"
                    class="flex h-7 w-7 items-center justify-center rounded-[7px] text-ink-500 hover:bg-ink-100 hover:text-ink-900 transition active:scale-95"
                    title="Bulan sebelumnya"
                >
                    <x-icon name="chevron-left" :size="15" />
                </button>

                <div class="flex items-center gap-1 font-display text-[13px] font-extrabold text-ink-900">
                    <span x-text="monthYearLabel"></span>
                </div>

                <button
                    type="button"
                    @click="nextMonth()"
                    class="flex h-7 w-7 items-center justify-center rounded-[7px] text-ink-500 hover:bg-ink-100 hover:text-ink-900 transition active:scale-95"
                    title="Bulan berikutnya"
                >
                    <x-icon name="chevron-right" :size="15" />
                </button>
            </div>

            {{-- Nama Hari (Senin - Minggu) --}}
            <div class="mt-2 grid grid-cols-7 text-center">
                <template x-for="dayName in ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min']">
                    <span class="py-0.5 text-[10px] font-bold uppercase tracking-wider text-ink-400" x-text="dayName"></span>
                </template>
            </div>

            {{-- Grid Hari --}}
            <div class="grid grid-cols-7 gap-0.5 text-center mt-1">
                <template x-for="(d, idx) in calendarDays" :key="idx">
                    <button
                        type="button"
                        @click="selectDate(d.iso)"
                        class="group relative flex h-7.5 w-7.5 sm:h-8 sm:w-8 mx-auto items-center justify-center rounded-[8px] text-[12px] font-semibold transition-all duration-150 active:scale-95"
                        :class="{
                            'bg-cobalt-500 text-white font-extrabold shadow-xs scale-105 z-10': d.isSelected,
                            'text-ink-900 hover:bg-cobalt-50 hover:text-cobalt-600': d.isCurrentMonth && !d.isSelected,
                            'text-ink-300 hover:text-ink-500 hover:bg-ink-100/60': !d.isCurrentMonth && !d.isSelected,
                            'border border-cobalt-500 text-cobalt-600 font-bold': d.isToday && !d.isSelected
                        }"
                    >
                        <span x-text="d.day"></span>
                        <template x-if="d.isToday && !d.isSelected">
                            <span class="absolute bottom-0.5 h-1 w-1 rounded-full bg-cobalt-500"></span>
                        </template>
                    </button>
                </template>
            </div>

            {{-- Bagian Pilihan Waktu: Ringkas & Elegan dalam 1 Baris --}}
            <div class="mt-2.5 border-t border-ink-100 pt-2.5">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-1.5 text-[11px] font-bold text-ink-700">
                        <x-icon name="clock" :size="12" class="text-cobalt-500" />
                        <span>Jam & Menit</span>
                    </div>

                    <div class="flex items-center gap-1">
                        <select
                            x-model="selectedHour"
                            @change="updateTime()"
                            class="h-7 rounded-[6px] border border-ink-200 bg-surface px-1.5 text-[12px] font-bold text-ink-900 focus:border-cobalt-500 focus:outline-none"
                        >
                            @foreach (range(0, 23) as $h)
                                @php $hStr = sprintf('%02d', $h); @endphp
                                <option value="{{ $hStr }}">{{ $hStr }}</option>
                            @endforeach
                        </select>
                        <span class="font-bold text-ink-400">:</span>
                        <select
                            x-model="selectedMinute"
                            @change="updateTime()"
                            class="h-7 rounded-[6px] border border-ink-200 bg-surface px-1.5 text-[12px] font-bold text-ink-900 focus:border-cobalt-500 focus:outline-none"
                        >
                            @foreach (['00', '05', '10', '15', '20', '25', '30', '35', '40', '45', '50', '55'] as $mStr)
                                <option value="{{ $mStr }}">{{ $mStr }}</option>
                            @endforeach
                        </select>
                        <span class="ml-0.5 text-[10px] font-bold text-ink-500">WIB</span>
                    </div>
                </div>

                {{-- Preset Pilihan Cepat (Pas 1 Baris Tanpa Scrollbar) --}}
                <div class="mt-2 flex items-center justify-between gap-1 text-[10px]">
                    @foreach (['08:00', '09:00', '13:00', '16:00', '19:00'] as $preset)
                        @php [$ph, $pm] = explode(':', $preset); @endphp
                        <button
                            type="button"
                            @click="setTime('{{ $ph }}', '{{ $pm }}')"
                            class="flex-1 rounded-[5px] border py-0.5 text-center font-bold transition active:scale-95"
                            :class="selectedHour === '{{ $ph }}' && selectedMinute === '{{ $pm }}'
                                ? 'border-cobalt-500 bg-cobalt-50 text-cobalt-600'
                                : 'border-ink-200 bg-ink-50/60 text-ink-600 hover:border-ink-300 hover:bg-ink-100'"
                        >
                            {{ $preset }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Footer: Hari Ini, Hapus, dan Pilih --}}
            <div class="mt-2.5 flex items-center justify-between border-t border-ink-100 pt-2.5">
                <button
                    type="button"
                    @click="selectToday()"
                    class="inline-flex items-center gap-1 text-[11px] font-bold text-cobalt-600 hover:text-cobalt-700"
                >
                    <x-icon name="rotate-ccw" :size="11" />
                    <span>Hari Ini</span>
                </button>

                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        x-show="value"
                        @click="clear()"
                        class="rounded-[6px] px-2 py-0.5 text-[11px] font-semibold text-danger-600 hover:bg-danger-50 transition"
                    >
                        Hapus
                    </button>
                    <button
                        type="button"
                        @click="apply()"
                        class="inline-flex items-center gap-1 rounded-[7px] bg-ink-900 px-3 py-1 text-[11px] font-bold text-white shadow-xs transition hover:bg-ink-800 active:scale-95"
                    >
                        <x-icon name="check" :size="12" />
                        <span>Pilih</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
