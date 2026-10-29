<form
    method="POST"
    action="{{ url('/ajukan-penyelenggara') }}"
    class="space-y-6"
    x-data="{
        mode: @js(old('mode', 'existing')),
        proposedType: @js(old('proposed_org_type', '')),
        reasonLength: {{ strlen(old('reason', '')) }},
        loading: false
    }"
    x-on:submit="loading = true"
>
    @csrf

    {{-- Pemilihan Mode Pengajuan: Organisasi Ada vs Baru (F-07) --}}
    <fieldset class="space-y-2">
        <legend class="text-sm font-semibold text-ink-900">
            Jenis Permohonan <span class="text-danger-500">*</span>
        </legend>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <label
                class="relative flex cursor-pointer items-start gap-3 rounded-control border-[1.5px] p-4 transition-all duration-150"
                x-bind:class="mode === 'existing' ? 'border-cobalt-500 bg-cobalt-50/40 text-cobalt-950 shadow-sticker' : 'border-surface-200 bg-surface hover:border-ink-300 text-ink-800'"
            >
                <input
                    type="radio"
                    name="mode"
                    value="existing"
                    class="mt-1 text-cobalt-600 focus:ring-cobalt-500"
                    x-model="mode"
                    @checked(old('mode', 'existing') === 'existing')
                >
                <div class="space-y-1">
                    <span class="block text-sm font-bold">Bergabung ke Organisasi Ada</span>
                    <span class="block text-xs text-ink-500 leading-relaxed">
                        Pilih organisasi kampus yang sudah terdaftar di sistem TemuKampus.
                    </span>
                </div>
            </label>

            <label
                class="relative flex cursor-pointer items-start gap-3 rounded-control border-[1.5px] p-4 transition-all duration-150"
                x-bind:class="mode === 'new' ? 'border-cobalt-500 bg-cobalt-50/40 text-cobalt-950 shadow-sticker' : 'border-surface-200 bg-surface hover:border-ink-300 text-ink-800'"
            >
                <input
                    type="radio"
                    name="mode"
                    value="new"
                    class="mt-1 text-cobalt-600 focus:ring-cobalt-500"
                    x-model="mode"
                    @checked(old('mode') === 'new')
                >
                <div class="space-y-1">
                    <span class="block text-sm font-bold">Daftarkan Organisasi Baru</span>
                    <span class="block text-xs text-ink-500 leading-relaxed">
                        Usulkan organisasi, UKM, atau kepanitiaan baru yang belum terdaftar.
                    </span>
                </div>
            </label>
        </div>
        @error('mode')
            <p class="mt-1 text-xs font-medium text-danger-600">{{ $message }}</p>
        @enderror
    </fieldset>

    {{-- MODE 1: PILIH ORGANISASI YANG SUDAH ADA --}}
    <div x-show="mode === 'existing'" x-cloak class="space-y-4">
        @if ($availableOrganizations->isEmpty())
            <div class="rounded-control border border-amber-300 bg-amber-50 p-4 text-xs text-amber-900">
                <p class="font-medium">Tidak ada organisasi aktif yang tersedia untuk diajukan.</p>
                <p class="mt-1 text-amber-700">Kamu mungkin sudah menjadi anggota dari semua organisasi yang aktif, atau belum ada organisasi yang terdaftar. Kamu dapat memilih <strong>Daftarkan Organisasi Baru</strong>.</p>
            </div>
        @else
            <x-select
                name="organization_id"
                label="Pilih Organisasi"
                hint="Hanya menampilkan organisasi aktif yang belum kamu ikuti."
                :error="$errors->first('organization_id')"
            >
                <option value="">-- Pilih Organisasi Kampus --</option>
                @foreach ($availableOrganizations as $org)
                    <option value="{{ $org->id }}" @selected(old('organization_id') == $org->id)>
                        {{ $org->name }} ({{ $org->type->label() }})
                    </option>
                @endforeach
            </x-select>
        @endif
    </div>

    {{-- MODE 2: USULKAN ORGANISASI BARU --}}
    <div x-show="mode === 'new'" x-cloak class="space-y-4">
        <x-input
            name="proposed_org_name"
            label="Nama Organisasi Baru"
            placeholder="Contoh: Himpunan Mahasiswa Teknik Industri"
            :value="old('proposed_org_name')"
            hint="3–150 karakter. Nama resmi organisasi yang akan didaftarkan."
            :error="$errors->first('proposed_org_name')"
        />

        <x-select
            name="proposed_org_type"
            label="Tipe Organisasi"
            hint="Pilih jenis/kategori organisasi mahasiswa."
            x-model="proposedType"
            :error="$errors->first('proposed_org_type')"
        >
            <option value="">-- Pilih Tipe Organisasi --</option>
            @foreach ($proposedTypes as $type)
                <option value="{{ $type->value }}" @selected(old('proposed_org_type') === $type->value)>
                    {{ $type->label() }}
                </option>
            @endforeach
        </x-select>

        {{-- Pilihan Fakultas (Bila BEM Fakultas dipilih) --}}
        <div x-show="proposedType === 'bem_fakultas'" x-cloak class="mt-3">
            <x-select
                name="faculty_id"
                label="Fakultas Naungan"
                hint="Wajib dipilih untuk tipe BEM Fakultas."
                :error="$errors->first('faculty_id')"
            >
                <option value="">-- Pilih Fakultas --</option>
                @foreach ($faculties as $faculty)
                    <option value="{{ $faculty->id }}" @selected(old('faculty_id') == $faculty->id)>
                        {{ $faculty->name }}
                    </option>
                @endforeach
            </x-select>
        </div>

        {{-- Pilihan Program Studi (Bila HIMA dipilih) --}}
        <div x-show="proposedType === 'hima'" x-cloak class="mt-3">
            <x-select
                name="study_program_id"
                label="Program Studi Naungan"
                hint="Wajib dipilih untuk tipe Himpunan Mahasiswa (HIMA)."
                :error="$errors->first('study_program_id')"
            >
                <option value="">-- Pilih Program Studi --</option>
                @foreach ($studyPrograms as $program)
                    <option value="{{ $program->id }}" @selected(old('study_program_id') == $program->id)>
                        {{ $program->name }} ({{ $program->code }})
                    </option>
                @endforeach
            </x-select>
        </div>
    </div>

    {{-- ALASAN DAN PERAN (Wajib untuk semua mode, 20-1000 karakter) --}}
    <div class="space-y-1.5">
        <x-textarea
            name="reason"
            label="Alasan & Peranmu di Organisasi"
            rows="4"
            required
            placeholder="Jelaskan peranmu di organisasi ini (minimal 20 karakter)..."
            hint="Ceritakan posisi/jabatanmu serta alasan ingin menjadi penyelenggara acara di TemuKampus."
            x-on:input="reasonLength = $el.value.length"
            :error="$errors->first('reason')"
        >{{ old('reason') }}</x-textarea>

        <div class="flex justify-end text-xs text-ink-500">
            <span x-text="reasonLength"></span>/1000 karakter (minimal 20)
        </div>
    </div>

    {{-- Info Callout Tinjauan Admin --}}
    <div class="flex items-start gap-3 rounded-control border border-ink-200 bg-surface-100 p-3.5 text-xs text-ink-700">
        <x-icon name="shield-check" :size="16" class="mt-0.5 shrink-0 text-cobalt-600" />
        <p>
            Pengajuan ditinjau admin TemuKampus. Biasanya membutuhkan <strong>1–2 hari kerja</strong>. Pastikan data yang kamu kirimkan valid.
        </p>
    </div>

    {{-- Tombol Submit --}}
    <div class="flex items-center justify-end gap-3 pt-2">
        <x-button
            type="submit"
            icon="send"
            x-bind:disabled="loading"
            x-bind:aria-busy="loading.toString()"
        >
            <span x-text="loading ? 'Mengirim pengajuan…' : 'Kirim Pengajuan'">Kirim Pengajuan</span>
        </x-button>
    </div>
</form>

