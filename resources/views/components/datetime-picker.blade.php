@props([
    'name',
    'id' => null,
    'label' => null,
    'required' => false,
    'placeholder' => 'Pilih tanggal & waktu...',
    'align' => 'left',
    'drop' => 'down',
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

        {{-- Dropdown Kalender Ultra-Ramping, Minimalis, & Elegan --}}
        <div
            x-show="open"
            x-cloak
            class="absolute z-50 w-[236px] rounded-[14px] border-[1.5px] border-ink-900 bg-surface p-2 shadow-[0_12px_32px_-8px_rgba(18,22,43,0.25)] select-none {{ $drop === 'up' ? 'bottom-full mb-1.5 origin-bottom' : 'top-full mt-1.5 origin-top' }} {{ $align === 'right' ? 'right-0' : 'left-0' }}"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-95 {{ $drop === 'up' ? 'translate-y-1' : '-translate-y-1' }}"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 {{ $drop === 'up' ? 'translate-y-1' : '-translate-y-1' }}"
        >
            {{-- Header Bulan & Tahun --}}
            <div class="flex items-center justify-between pb-1 border-b border-ink-100">
                <button
                    type="button"
                    @click="prevMonth()"
                    class="flex h-5 w-5 items-center justify-center rounded-[5px] text-ink-500 hover:bg-ink-100 hover:text-ink-900 transition active:scale-90"
                    title="Bulan sebelumnya"
                >
                    <x-icon name="chevron-left" :size="12" />
                </button>

                <span class="font-display text-[11px] font-extrabold tracking-tight text-ink-900" x-text="monthYearLabel"></span>

                <button
                    type="button"
                    @click="nextMonth()"
                    class="flex h-5 w-5 items-center justify-center rounded-[5px] text-ink-500 hover:bg-ink-100 hover:text-ink-900 transition active:scale-90"
                    title="Bulan berikutnya"
                >
                    <x-icon name="chevron-right" :size="12" />
                </button>
            </div>

            {{-- Nama Hari (Senin - Minggu) --}}
            <div class="mt-1 grid grid-cols-7 text-center">
                <template x-for="dayName in ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min']">
                    <span class="py-0.5 text-[8.5px] font-bold uppercase tracking-wider text-ink-400" x-text="dayName"></span>
                </template>
            </div>

            {{-- Grid Hari --}}
            <div class="grid grid-cols-7 gap-0.5 text-center mt-0.5">
                <template x-for="(d, idx) in calendarDays" :key="idx">
                    <button
                        type="button"
                        @click="selectDate(d.iso)"
                        class="group relative flex h-6 w-6 mx-auto items-center justify-center rounded-[5px] text-[10.5px] font-semibold transition-all duration-150 active:scale-90"
                        :class="{
                            'bg-cobalt-600 text-white font-extrabold shadow-xs scale-105 z-10': d.isSelected,
                            'text-ink-900 hover:bg-cobalt-50 hover:text-cobalt-600': d.isCurrentMonth && !d.isSelected,
                            'text-ink-300 hover:text-ink-500': !d.isCurrentMonth && !d.isSelected,
                            'border border-cobalt-500 text-cobalt-600 font-bold': d.isToday && !d.isSelected
                        }"
                    >
                        <span x-text="d.day"></span>
                        <template x-if="d.isToday && !d.isSelected">
                            <span class="absolute bottom-0.5 h-0.5 w-0.5 rounded-full bg-cobalt-500"></span>
                        </template>
                    </button>
                </template>
            </div>

            {{-- Bagian Pilihan Waktu Elegan & Menarik (Tanpa Native Select) --}}
            <div class="mt-2 rounded-[10px] border border-ink-100 bg-ink-50/60 p-1.5">
                <div class="flex items-center justify-between pb-1 border-b border-ink-100/70">
                    <span class="flex items-center gap-1 text-[9px] font-bold uppercase tracking-wider text-ink-500">
                        <x-icon name="clock" :size="10" class="text-cobalt-600" />
                        Waktu Acara
                    </span>
                    <span class="rounded bg-cobalt-50 px-1 py-0.2 text-[8.5px] font-extrabold text-cobalt-600">
                        WIB
                    </span>
                </div>

                {{-- Digital Time Steppers & Custom Selectors --}}
                <div class="mt-1.5 flex items-center justify-center gap-1.5">
                    {{-- Jam Selector Box --}}
                    <div class="relative flex items-center rounded-[7px] border border-ink-200 bg-surface p-0.5 shadow-2xs">
                        <button
                            type="button"
                            @click="stepHour(-1)"
                            class="flex h-5 w-5 items-center justify-center rounded-[4px] text-ink-400 hover:bg-ink-100 hover:text-ink-900 active:scale-90 font-bold text-xs transition"
                            title="Kurang 1 jam"
                        >
                            −
                        </button>
                        <button
                            type="button"
                            @click="hourMenuOpen = !hourMenuOpen; minuteMenuOpen = false"
                            class="flex h-5 min-w-7 items-center justify-center gap-0.5 px-1 rounded-[4px] font-display text-[11.5px] font-extrabold transition"
                            :class="hourMenuOpen ? 'bg-cobalt-600 text-white' : 'text-ink-900 hover:bg-cobalt-50 hover:text-cobalt-600'"
                            title="Pilih jam"
                        >
                            <span x-text="selectedHour"></span>
                            <span class="text-[8px] opacity-60">▼</span>
                        </button>
                        <button
                            type="button"
                            @click="stepHour(1)"
                            class="flex h-5 w-5 items-center justify-center rounded-[4px] text-ink-400 hover:bg-ink-100 hover:text-ink-900 active:scale-90 font-bold text-xs transition"
                            title="Tambah 1 jam"
                        >
                            +
                        </button>

                        {{-- Flyout Grid Jam (4 Kolom x 6 Baris, 100% Elegan & Custom) --}}
                        <div
                            x-show="hourMenuOpen"
                            x-cloak
                            @click.outside="hourMenuOpen = false"
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                            class="absolute bottom-full left-1/2 -translate-x-1/2 mb-1.5 z-30 w-[184px] rounded-[12px] border-[1.5px] border-ink-900 bg-surface p-1.5 shadow-[0_10px_25px_-5px_rgba(15,23,42,0.25)]"
                        >
                            <div class="px-1 pb-1 mb-1 border-b border-ink-100 flex items-center justify-between text-[8.5px] font-bold text-ink-500">
                                <span>PILIH JAM (00 - 23)</span>
                                <button type="button" @click="hourMenuOpen = false" class="text-ink-400 hover:text-ink-700">✕</button>
                            </div>
                            <div class="grid grid-cols-4 gap-1">
                                <template x-for="h in allHours" :key="h">
                                    <button
                                        type="button"
                                        @click="setHour(h)"
                                        class="h-5.5 rounded-[4px] text-[10px] font-bold text-center transition active:scale-95"
                                        :class="selectedHour === h ? 'bg-cobalt-600 text-white font-extrabold shadow-2xs' : 'text-ink-800 hover:bg-cobalt-50 hover:text-cobalt-600'"
                                        x-text="h"
                                    ></button>
                                </template>
                            </div>
                        </div>
                    </div>

                    <span class="font-display text-[12px] font-extrabold text-ink-400">:</span>

                    {{-- Menit Selector Box --}}
                    <div class="relative flex items-center rounded-[7px] border border-ink-200 bg-surface p-0.5 shadow-2xs">
                        <button
                            type="button"
                            @click="stepMinute(-5)"
                            class="flex h-5 w-5 items-center justify-center rounded-[4px] text-ink-400 hover:bg-ink-100 hover:text-ink-900 active:scale-90 font-bold text-xs transition"
                            title="Kurang 5 menit"
                        >
                            −
                        </button>
                        <button
                            type="button"
                            @click="minuteMenuOpen = !minuteMenuOpen; hourMenuOpen = false"
                            class="flex h-5 min-w-7 items-center justify-center gap-0.5 px-1 rounded-[4px] font-display text-[11.5px] font-extrabold transition"
                            :class="minuteMenuOpen ? 'bg-cobalt-600 text-white' : 'text-ink-900 hover:bg-cobalt-50 hover:text-cobalt-600'"
                            title="Pilih menit"
                        >
                            <span x-text="selectedMinute"></span>
                            <span class="text-[8px] opacity-60">▼</span>
                        </button>
                        <button
                            type="button"
                            @click="stepMinute(5)"
                            class="flex h-5 w-5 items-center justify-center rounded-[4px] text-ink-400 hover:bg-ink-100 hover:text-ink-900 active:scale-90 font-bold text-xs transition"
                            title="Tambah 5 menit"
                        >
                            +
                        </button>

                        {{-- Flyout Grid Menit (4 Kolom x 3 Baris) --}}
                        <div
                            x-show="minuteMenuOpen"
                            x-cloak
                            @click.outside="minuteMenuOpen = false"
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                            class="absolute bottom-full left-1/2 -translate-x-1/2 mb-1.5 z-30 w-[184px] rounded-[12px] border-[1.5px] border-ink-900 bg-surface p-1.5 shadow-[0_10px_25px_-5px_rgba(15,23,42,0.25)]"
                        >
                            <div class="px-1 pb-1 mb-1 border-b border-ink-100 flex items-center justify-between text-[8.5px] font-bold text-ink-500">
                                <span>PILIH MENIT</span>
                                <button type="button" @click="minuteMenuOpen = false" class="text-ink-400 hover:text-ink-700">✕</button>
                            </div>
                            <div class="grid grid-cols-4 gap-1">
                                <template x-for="m in allMinutes" :key="m">
                                    <button
                                        type="button"
                                        @click="setMinute(m)"
                                        class="h-5.5 rounded-[4px] text-[10px] font-bold text-center transition active:scale-95"
                                        :class="selectedMinute === m ? 'bg-cobalt-600 text-white font-extrabold shadow-2xs' : 'text-ink-800 hover:bg-cobalt-50 hover:text-cobalt-600'"
                                        x-text="m"
                                    ></button>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Preset Pilihan Cepat --}}
                <div class="mt-1.5 flex items-center justify-between gap-0.5">
                    @foreach (['08:00', '09:00', '13:00', '16:00', '19:00'] as $preset)
                        @php [$ph, $pm] = explode(':', $preset); @endphp
                        <button
                            type="button"
                            @click="setTime('{{ $ph }}', '{{ $pm }}')"
                            class="flex-1 rounded-[3px] border py-0.5 text-center text-[8.5px] font-bold transition active:scale-95"
                            :class="selectedHour === '{{ $ph }}' && selectedMinute === '{{ $pm }}'
                                ? 'border-cobalt-500 bg-cobalt-600 text-white'
                                : 'border-ink-200 bg-surface text-ink-600 hover:border-cobalt-400 hover:text-cobalt-600'"
                        >
                            {{ $preset }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Footer: Hari Ini, Hapus, dan Pilih --}}
            <div class="mt-1 flex items-center justify-between border-t border-ink-100 pt-1 text-[9.5px]">
                <button
                    type="button"
                    @click="selectToday()"
                    class="font-bold text-cobalt-600 hover:underline"
                >
                    Hari Ini
                </button>

                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        x-show="value"
                        @click="clear()"
                        class="font-semibold text-danger-600 hover:underline"
                    >
                        Hapus
                    </button>
                    <button
                        type="button"
                        @click="apply()"
                        class="rounded-[5px] bg-ink-900 px-2.5 py-0.5 text-[9.5px] font-bold text-white shadow-xs transition hover:bg-black active:scale-95"
                    >
                        Pilih
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
