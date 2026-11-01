<?php

namespace App\Http\Controllers\Admin\Master;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Faculty;
use App\Models\ModerationLog;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Controller CRUD master data Program Studi oleh Superadmin (F-32, Step 10.5).
 */
class StudyProgramController extends Controller
{
    /**
     * Tampilkan daftar master program studi.
     */
    public function index(Request $request): View
    {
        $this->authorizeSuperadmin($request->user());

        $search = trim((string) $request->input('q', ''));
        $facultyId = $request->input('faculty_id');

        $query = StudyProgram::query()
            ->with(['faculty'])
            ->withCount(['users', 'organizations', 'events'])
            ->orderBy('code');

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhereHas('faculty', function (Builder $fq) use ($search) {
                        $fq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($facultyId !== null && $facultyId !== '' && $facultyId !== 'all') {
            $query->where('faculty_id', (int) $facultyId);
        }

        $studyPrograms = $query->paginate(15)->withQueryString();
        $faculties = Faculty::query()->orderBy('name')->get();

        return view('admin.master.study-programs.index', [
            'studyPrograms' => $studyPrograms,
            'faculties' => $faculties,
            'search' => $search,
            'facultyId' => $facultyId,
        ]);
    }

    /**
     * Simpan program studi baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeSuperadmin($request->user());

        $validated = $request->validate([
            'faculty_id' => ['required', 'integer', 'exists:faculties,id'],
            'code' => ['required', 'string', 'regex:/^\d{3}$/', 'unique:study_programs,code'],
            'name' => ['required', 'string', 'max:150'],
            'degree_level' => ['nullable', 'string', 'max:10'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'faculty_id.required' => 'Fakultas wajib dipilih.',
            'faculty_id.exists' => 'Fakultas tidak ditemukan.',
            'code.required' => 'Kode prodi wajib diisi.',
            'code.regex' => 'Kode prodi harus tepat 3 digit angka (misal: 415).',
            'code.unique' => 'Kode prodi 3 digit tersebut sudah terdaftar.',
            'name.required' => 'Nama program studi wajib diisi.',
        ]);

        $studyProgram = StudyProgram::create([
            'faculty_id' => (int) $validated['faculty_id'],
            'code' => trim($validated['code']),
            'name' => trim($validated['name']),
            'degree_level' => ! empty($validated['degree_level']) ? trim($validated['degree_level']) : 'S1',
            'is_active' => $request->boolean('is_active', true),
        ]);

        /** @var User $actor */
        $actor = $request->user();
        ModerationLog::create([
            'actor_id' => $actor->id,
            'action' => 'study_program.create',
            'target_type' => 'study_program',
            'target_id' => $studyProgram->id,
            'reason' => 'Menambahkan master data program studi baru',
            'meta' => [
                'code' => $studyProgram->code,
                'name' => $studyProgram->name,
                'faculty_id' => $studyProgram->faculty_id,
            ],
        ]);

        return redirect()
            ->route('admin.master.study-programs.index')
            ->with('status', "Program studi {$studyProgram->name} ({$studyProgram->code}) berhasil ditambahkan.");
    }

    /**
     * Perbarui data program studi.
     */
    public function update(Request $request, StudyProgram $studyProgram): RedirectResponse
    {
        $this->authorizeSuperadmin($request->user());

        $validated = $request->validate([
            'faculty_id' => ['required', 'integer', 'exists:faculties,id'],
            'code' => ['required', 'string', 'regex:/^\d{3}$/', Rule::unique('study_programs', 'code')->ignore($studyProgram->id)],
            'name' => ['required', 'string', 'max:150'],
            'degree_level' => ['nullable', 'string', 'max:10'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'faculty_id.required' => 'Fakultas wajib dipilih.',
            'faculty_id.exists' => 'Fakultas tidak ditemukan.',
            'code.required' => 'Kode prodi wajib diisi.',
            'code.regex' => 'Kode prodi harus tepat 3 digit angka.',
            'code.unique' => 'Kode prodi tersebut sudah terdaftar.',
            'name.required' => 'Nama program studi wajib diisi.',
        ]);

        $newCode = trim($validated['code']);

        // Aturan F-32: mengubah code ditolak bila sudah dipakai NIM
        if ($newCode !== $studyProgram->code) {
            $isUsedInNim = User::query()
                ->where('nim', 'like', $studyProgram->code.'%')
                ->exists();

            if ($isUsedInNim) {
                return redirect()
                    ->back()
                    ->withErrors(['code' => "Kode prodi ({$studyProgram->code}) tidak dapat diubah karena sudah digunakan oleh mahasiswa terdaftar."]);
            }
        }

        $oldCode = $studyProgram->code;
        $oldName = $studyProgram->name;

        $studyProgram->update([
            'faculty_id' => (int) $validated['faculty_id'],
            'code' => $newCode,
            'name' => trim($validated['name']),
            'degree_level' => ! empty($validated['degree_level']) ? trim($validated['degree_level']) : 'S1',
            'is_active' => $request->boolean('is_active', true),
        ]);

        /** @var User $actor */
        $actor = $request->user();
        ModerationLog::create([
            'actor_id' => $actor->id,
            'action' => 'study_program.update',
            'target_type' => 'study_program',
            'target_id' => $studyProgram->id,
            'reason' => 'Memperbarui master data program studi',
            'meta' => [
                'old_code' => $oldCode,
                'new_code' => $studyProgram->code,
                'old_name' => $oldName,
                'new_name' => $studyProgram->name,
                'is_active' => $studyProgram->is_active,
            ],
        ]);

        return redirect()
            ->route('admin.master.study-programs.index')
            ->with('status', "Program studi {$studyProgram->name} ({$studyProgram->code}) berhasil diperbarui.");
    }

    /**
     * Hapus program studi dengan aturan integritas relasi (F-32).
     */
    public function destroy(Request $request, StudyProgram $studyProgram): RedirectResponse
    {
        $this->authorizeSuperadmin($request->user());

        $hasUsers = $studyProgram->users()->exists();
        $hasOrganizations = $studyProgram->organizations()->exists();
        $hasEvents = $studyProgram->events()->exists();

        if ($hasUsers || $hasOrganizations || $hasEvents) {
            return redirect()
                ->back()
                ->withErrors(['study_program' => 'Program studi tidak dapat dihapus karena masih digunakan oleh data pengguna, organisasi, atau acara. Nonaktifkan status program studi sebagai gantinya.']);
        }

        $code = $studyProgram->code;
        $name = $studyProgram->name;
        $id = $studyProgram->id;

        $studyProgram->delete();

        /** @var User $actor */
        $actor = $request->user();
        ModerationLog::create([
            'actor_id' => $actor->id,
            'action' => 'study_program.delete',
            'target_type' => 'study_program',
            'target_id' => $id,
            'reason' => 'Menghapus master data program studi',
            'meta' => [
                'code' => $code,
                'name' => $name,
            ],
        ]);

        return redirect()
            ->route('admin.master.study-programs.index')
            ->with('status', "Program studi {$name} ({$code}) berhasil dihapus.");
    }

    /**
     * Pastikan pengguna adalah superadmin aktif.
     */
    protected function authorizeSuperadmin(?User $user): void
    {
        if (! $user || ! $user->isActive() || $user->role !== Role::Superadmin) {
            abort(403, 'Akses ditolak. Halaman khusus Superadmin.');
        }
    }
}
