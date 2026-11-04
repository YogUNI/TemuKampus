<?php

namespace App\Http\Controllers\Admin\Master;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Faculty;
use App\Models\ModerationLog;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Controller CRUD master data Fakultas oleh Superadmin (F-32, Step 10.5).
 */
class FacultyController extends Controller
{
    /**
     * Tampilkan daftar master fakultas.
     */
    public function index(Request $request): View
    {
        $this->authorizeSuperadmin($request->user());

        $search = trim((string) $request->input('q', ''));

        $query = Faculty::query()
            ->withCount(['studyPrograms', 'organizations'])
            ->orderBy('name');

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $faculties = $query->paginate(15)->withQueryString();

        return view('admin.master.faculties.index', [
            'faculties' => $faculties,
            'search' => $search,
        ]);
    }

    /**
     * Simpan fakultas baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeSuperadmin($request->user());

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:faculties,code'],
            'name' => ['required', 'string', 'max:150'],
        ], [
            'code.required' => 'Kode fakultas wajib diisi.',
            'code.unique' => 'Kode fakultas sudah terdaftar.',
            'name.required' => 'Nama fakultas wajib diisi.',
        ]);

        $faculty = Faculty::create([
            'code' => Str::upper(trim($validated['code'])),
            'name' => trim($validated['name']),
        ]);

        /** @var User $actor */
        $actor = $request->user();
        ModerationLog::create([
            'actor_id' => $actor->id,
            'action' => 'faculty.create',
            'target_type' => 'faculty',
            'target_id' => $faculty->id,
            'reason' => 'Menambahkan master data fakultas baru',
            'meta' => [
                'faculty_name' => $faculty->name,
                'faculty_code' => $faculty->code,
            ],
        ]);

        return redirect()
            ->route('admin.master.faculties.index')
            ->with('status', "Fakultas {$faculty->name} berhasil ditambahkan.");
    }

    /**
     * Perbarui data fakultas.
     */
    public function update(Request $request, Faculty $faculty): RedirectResponse
    {
        $this->authorizeSuperadmin($request->user());

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('faculties', 'code')->ignore($faculty->id)],
            'name' => ['required', 'string', 'max:150'],
        ], [
            'code.required' => 'Kode fakultas wajib diisi.',
            'code.unique' => 'Kode fakultas sudah terdaftar.',
            'name.required' => 'Nama fakultas wajib diisi.',
        ]);

        $oldCode = $faculty->code;
        $oldName = $faculty->name;

        $faculty->update([
            'code' => Str::upper(trim($validated['code'])),
            'name' => trim($validated['name']),
        ]);

        /** @var User $actor */
        $actor = $request->user();
        ModerationLog::create([
            'actor_id' => $actor->id,
            'action' => 'faculty.update',
            'target_type' => 'faculty',
            'target_id' => $faculty->id,
            'reason' => 'Memperbarui master data fakultas',
            'meta' => [
                'old_code' => $oldCode,
                'new_code' => $faculty->code,
                'old_name' => $oldName,
                'new_name' => $faculty->name,
            ],
        ]);

        return redirect()
            ->route('admin.master.faculties.index')
            ->with('status', "Fakultas {$faculty->name} berhasil diperbarui.");
    }

    /**
     * Hapus fakultas dengan aturan integritas relasi (F-32).
     */
    public function destroy(Request $request, Faculty $faculty): RedirectResponse
    {
        $this->authorizeSuperadmin($request->user());

        if ($faculty->studyPrograms()->exists()) {
            return redirect()
                ->back()
                ->withErrors(['faculty' => 'Fakultas tidak dapat dihapus karena masih memiliki program studi terdaftar.']);
        }

        if ($faculty->organizations()->exists()) {
            return redirect()
                ->back()
                ->withErrors(['faculty' => 'Fakultas tidak dapat dihapus karena masih terkait dengan organisasi.']);
        }

        // F-32: pivot event_faculties punya FK cascade — menghapus fakultas di sini
        // akan melenyapkan sasaran eligibilitas event secara senyap (eligibility
        // berubah jadi 'semua mahasiswa UMB'). Blokir bila event mengacu padanya.
        $referencedByEvents = DB::table('event_faculties')
            ->where('faculty_id', $faculty->id)
            ->exists();

        if ($referencedByEvents) {
            return redirect()
                ->back()
                ->withErrors(['faculty' => 'Fakultas tidak dapat dihapus karena masih dipakai sebagai sasaran eligibilitas acara.']);
        }

        $facultyName = $faculty->name;
        $facultyCode = $faculty->code;
        $facultyId = $faculty->id;

        $faculty->delete();

        /** @var User $actor */
        $actor = $request->user();
        ModerationLog::create([
            'actor_id' => $actor->id,
            'action' => 'faculty.delete',
            'target_type' => 'faculty',
            'target_id' => $facultyId,
            'reason' => 'Menghapus master data fakultas',
            'meta' => [
                'faculty_name' => $facultyName,
                'faculty_code' => $facultyCode,
            ],
        ]);

        return redirect()
            ->route('admin.master.faculties.index')
            ->with('status', "Fakultas {$facultyName} berhasil dihapus.");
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
