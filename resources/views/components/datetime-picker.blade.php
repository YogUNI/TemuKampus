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

            {{-- Bagian Pilihan Waktu: Ultra-Ramping 1 Baris --}}
            <div class="mt-1.5 border-t border-ink-100 pt-1.5 flex items-center justify-between gap-1">
                <div class="flex items-center gap-1">
                    <x-icon name="clock" :size="11" class="text-cobalt-600 shrink-0" />
                    <div class="flex items-center gap-0.5 font-bold text-ink-900 text-[11px]">
                        <select
                            x-model="selectedHour"
                            @change="updateTime()"
                            class="h-5 rounded-[4px] border border-ink-200 bg-paper px-0.5 text-[10px] font-bold text-ink-900 focus:border-cobalt-500 focus:outline-none"
                        >
                            @foreach (range(0, 23) as $h)
                                @php $hStr = sprintf('%02d', $h); @endphp
                                <option value="{{ $hStr }}">{{ $hStr }}</option>
                            @endforeach
                        </select>
                        <span class="text-ink-400">:</span>
                        <select
                            x-model="selectedMinute"
                            @change="updateTime()"
                            class="h-5 rounded-[4px] border border-ink-200 bg-paper px-0.5 text-[10px] font-bold text-ink-900 focus:border-cobalt-500 focus:outline-none"
                        >
                            @foreach (['00', '05', '10', '15', '20', '25', '30', '35', '40', '45', '50', '55'] as $mStr)
                                <option value="{{ $mStr }}">{{ $mStr }}</option>
                            @endforeach
                        </select>
                        <span class="text-[9px] text-ink-500 font-bold">WIB</span>
                    </div>
                </div>

                <button
                    type="button"
                    @click="apply()"
                    class="rounded-[5px] bg-ink-900 px-2 py-0.5 text-[10px] font-bold text-white shadow-xs transition hover:bg-black active:scale-95"
                >
                    Pilih
                </button>
            </div>

            {{-- Preset Pilihan Cepat --}}
            <div class="mt-1 flex items-center justify-between gap-0.5">
                @foreach (['08:00', '09:00', '13:00', '16:00', '19:00'] as $preset)
                    @php [$ph, $pm] = explode(':', $preset); @endphp
                    <button
                        type="button"
                        @click="setTime('{{ $ph }}', '{{ $pm }}')"
                        class="flex-1 rounded-[3px] border py-0.5 text-center text-[8.5px] font-bold transition active:scale-95"
                        :class="selectedHour === '{{ $ph }}' && selectedMinute === '{{ $pm }}'
                            ? 'border-cobalt-500 bg-cobalt-50 text-cobalt-600'
                            : 'border-ink-200 bg-ink-50/70 text-ink-600 hover:bg-ink-100'"
                    >
                        {{ $preset }}
                    </button>
                @endforeach
            </div>

            {{-- Footer: Hari Ini & Hapus --}}
            <div class="mt-1 flex items-center justify-between border-t border-ink-100 pt-1 text-[9.5px]">
                <button
                    type="button"
                    @click="selectToday()"
                    class="font-bold text-cobalt-600 hover:underline"
                >
                    Hari Ini
                </button>

                <button
                    type="button"
                    x-show="value"
                    @click="clear()"
                    class="font-semibold text-danger-600 hover:underline"
                >
                    Hapus
                </button>
            </div>
        </div>
    </div>
</div>
