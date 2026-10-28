<?php

namespace App\Http\Controllers\Panitia;

use App\Models\Category;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Wizard event (F-10) — tampilan sub-step 3.3e.
 *
 * Penyimpanan (`CreateEvent`/`UpdateEvent`), FormRequest, dan policy menyusul
 * di sub-step 6.3, jadi di sini hanya menyiapkan data referensi untuk form.
 */
class EventController
{
    public function create(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        // Organisasi aktif: untuk sekarang organisasi pertama yang diikuti.
        // Pemilih organisasi (FR-ORG-009) menyusul bersama panel panitia.
        $organization = $user->organizations()->orderBy('organizations.name')->first();

        if (! $organization instanceof Organization) {
            return view('panitia.events.no-organization');
        }

        return view('panitia.events.create', [
            'organization' => $organization,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'faculties' => Faculty::query()->orderBy('name')->get(['id', 'name']),
            'programs' => StudyProgram::query()
                ->with('faculty:id,name')
                ->orderBy('name')
                ->get(['id', 'name', 'faculty_id']),
        ]);
    }
}
