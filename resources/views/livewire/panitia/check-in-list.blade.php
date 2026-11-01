<div class="space-y-6">
    {{-- Banner Notifikasi Real-time --}}
    @if ($feedbackMessage)
        <div
            x-data="{ show: true }"
            x-show="show"
            x-init="setTimeout(() => show = false, 6000)"
            class="rounded-card border-[1.5px] p-4 transition {{ $feedbackType === 'success' ? 'border-mint-300 bg-mint-50 text-mint-900' : 'border-danger-300 bg-danger-50 text-danger-900' }}"
            role="alert"
        >
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    @if ($feedbackType === 'success')
                        <x-icon name="check-circle" :size="20" class="text-mint-600 shrink-0" />
                    @else
                        <x-icon name="triangle-alert" :size="20" class="text-danger-600 shrink-0" />
                    @endif
                    <span class="text-sm font-semibold">{{ $feedbackMessage }}</span>
                </div>
                <button
                    type="button"
                    @click="show = false"
                    class="rounded-control p-1 text-ink-500 transition hover:bg-black/5"
                    aria-label="Tutup notifikasi"
                >
                    <x-icon name="x" :size="16" />
                </button>
            </div>
        </div>
    @endif

    {{-- Kartu Ringkasan Kehadiran Live (F-28) --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <x-stat
            label="Total Terkonfirmasi"
            :value="$totalConfirmed"
            hint="Peserta sah"
            icon="users"
            tone="default"
        />
        <x-stat
            label="Sudah Hadir"
            :value="$totalCheckedIn"
            hint="Check-in tercatat"
            icon="clipboard-check"
            tone="highlight"
        />
        <x-stat
            label="Belum Hadir"
            :value="$totalPending"
            hint="Menunggu di pintu"
            icon="clock"
        />
        <x-stat
            label="Tingkat Kehadiran"
            :value="$attendanceRate . '%'"
            hint="Persentase peserta"
            icon="gauge"
        />
    </div>

    {{-- Kotak Pencarian & Filter Instan --}}
    <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-4 sm:p-5 shadow-card space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            {{-- Input Pencarian Real-time --}}
            <div class="relative flex-1">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-ink-400">
                    <x-icon name="search" :size="16" />
                </div>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Ketik kode tiket (mis. TK-...), NIM, nama peserta, atau WhatsApp..."
                    class="w-full rounded-control border-[1.5px] border-ink-300 bg-surface pl-10 pr-10 py-2.5 text-sm text-ink-900 placeholder:text-ink-400 transition focus:border-cobalt-500 focus:outline-none focus:ring-2 focus:ring-cobalt-500/20"
                    aria-label="Pencarian peserta check-in"
                />
                <div wire:loading wire:target="search" class="absolute inset-y-0 right-0 flex items-center pr-3.5">
                    <x-icon name="loader-2" :size="16" class="animate-spin text-cobalt-500" />
                </div>
            </div>

            {{-- Filter Status Kehadiran --}}
            <div class="inline-flex rounded-control border-[1.5px] border-ink-200 bg-ink-50 p-1 shrink-0">
                <button
                    type="button"
                    wire:click="$set('filter', 'all')"
                    class="rounded-control px-3 py-1.5 text-xs font-semibold transition {{ $filter === 'all' ? 'bg-surface text-ink-900 shadow-sticker' : 'text-ink-600 hover:text-ink-900' }}"
                >
                    Semua ({{ $totalConfirmed }})
                </button>
                <button
                    type="button"
                    wire:click="$set('filter', 'checked_in')"
                    class="rounded-control px-3 py-1.5 text-xs font-semibold transition {{ $filter === 'checked_in' ? 'bg-surface text-mint-700 shadow-sticker' : 'text-ink-600 hover:text-mint-700' }}"
                >
                    Hadir ({{ $totalCheckedIn }})
                </button>
                <button
                    type="button"
                    wire:click="$set('filter', 'not_checked_in')"
                    class="rounded-control px-3 py-1.5 text-xs font-semibold transition {{ $filter === 'not_checked_in' ? 'bg-surface text-ink-900 shadow-sticker' : 'text-ink-600 hover:text-ink-900' }}"
                >
                    Belum ({{ $totalPending }})
                </button>
            </div>
        </div>
    </div>

    {{-- Tabel Peserta & Aksi Check-in --}}
    <div class="space-y-4">
        <x-table
            :columns="[
                ['label' => 'Tiket / Nama'],
                ['label' => 'NIM / Institusi'],
                ['label' => 'Kontak'],
                ['label' => 'Status Kehadiran'],
                ['label' => 'Aksi Petugas', 'align' => 'right'],
            ]"
            caption="Daftar peserta untuk check-in kehadiran acara"
        >
            @forelse ($registrations as $registration)
                <tr class="transition hover:bg-ink-50/50 {{ $registration->isCheckedIn() ? 'bg-mint-50/20' : '' }}">
                    {{-- Tiket / Nama --}}
                    <x-td label="Tiket / Nama">
                        <div class="space-y-1">
                            <span class="inline-block font-mono text-xs font-bold text-mint-700">
                                {{ $registration->ticket_code }}
                            </span>
                            <div class="font-medium text-ink-900">
                                {{ $registration->user->name }}
                            </div>
                        </div>
                    </x-td>

                    {{-- NIM / Institusi --}}
                    <x-td label="NIM / Institusi">
                        <div class="space-y-0.5 text-xs">
                            @if ($registration->user->isUmbStudent())
                                <div class="font-mono font-semibold text-ink-800">
                                    {{ $registration->user->nim ?? '-' }}
                                </div>
                                <div class="text-ink-500">
                                    {{ $registration->user->studyProgram?->name ?? 'Mahasiswa UMB' }}
                                </div>
                            @else
                                <div class="font-medium text-ink-800">
                                    {{ $registration->user->institution_name ?: 'Peserta Umum' }}
                                </div>
                                <div class="text-ink-400">Eksternal</div>
                            @endif
                        </div>
                    </x-td>

                    {{-- Kontak --}}
                    <x-td label="Kontak">
                        <div class="space-y-0.5 text-xs text-ink-600">
                            <div>{{ $registration->user->phone ?? '-' }}</div>
                            <div class="text-ink-400">{{ $registration->user->email }}</div>
                        </div>
                    </x-td>

                    {{-- Status Kehadiran --}}
                    <x-td label="Status Kehadiran">
                        @if ($registration->isCheckedIn())
                            <div class="space-y-1">
                                <span class="inline-flex items-center gap-1.5 rounded-chip border border-mint-300 bg-mint-50 px-2 py-0.5 text-xs font-bold text-mint-700">
                                    <x-icon name="check" :size="12" />
                                    <span>Hadir</span>
                                </span>
                                <div class="text-[11px] text-ink-500">
                                    Pukul {{ $registration->checked_in_at?->timezone('Asia/Jakarta')->format('H:i') }} WIB
                                </div>
                                @if ($registration->checkedInBy)
                                    <div class="text-[10px] text-ink-400">
                                        Petugas: {{ $registration->checkedInBy->name }}
                                    </div>
                                @endif
                            </div>
                        @else
                            <span class="inline-flex items-center gap-1 rounded-chip border border-ink-200 bg-ink-100 px-2 py-0.5 text-xs font-medium text-ink-600">
                                <x-icon name="clock" :size="12" />
                                <span>Belum Hadir</span>
                            </span>
                        @endif
                    </x-td>

                    {{-- Aksi Petugas --}}
                    <x-td label="Aksi" align="right">
                        @if ($registration->isCheckedIn())
                            <button
                                type="button"
                                wire:click="cancelCheckIn({{ $registration->id }})"
                                wire:confirm="Batalkan status kehadiran peserta ini?"
                                wire:loading.attr="disabled"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-control border-[1.5px] border-ink-300 bg-surface px-3 py-1.5 text-xs font-semibold text-danger-700 transition hover:bg-danger-50 focus:outline-none focus:ring-2 focus:ring-danger-500 focus:ring-offset-2 disabled:opacity-50"
                                title="Batalkan status check-in"
                            >
                                <x-icon name="rotate-ccw" :size="13" />
                                <span>Batal Hadir</span>
                            </button>
                        @else
                            <button
                                type="button"
                                wire:click="checkIn({{ $registration->id }})"
                                wire:loading.attr="disabled"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-control bg-mint-700 px-4 py-1.5 text-xs font-semibold text-white shadow-sticker transition hover:bg-mint-800 focus:outline-none focus:ring-2 focus:ring-mint-500 focus:ring-offset-2 disabled:opacity-50"
                                title="Konfirmasi kehadiran peserta"
                            >
                                <x-icon name="check" :size="14" />
                                <span>Tandai Hadir</span>
                            </button>
                        @endif
                    </x-td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="py-12 text-center">
                        <x-empty-state
                            title="Tidak ada peserta ditemukan"
                            body="Coba ubah kata kunci pencarian atau sesuaikan filter status kehadiran."
                        />
                    </td>
                </tr>
            @endforelse
        </x-table>

        <div class="pt-2">
            {{ $registrations->links() }}
        </div>
    </div>
</div>

