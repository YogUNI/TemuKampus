<?php

namespace App\Http\Controllers\Admin\Master;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ModerationLog;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Controller CRUD master data Kategori Acara oleh Superadmin (F-32, Step 10.5).
 */
class CategoryController extends Controller
{
    /**
     * Tampilkan daftar master kategori acara.
     */
    public function index(Request $request): View
    {
        $this->authorizeSuperadmin($request->user());

        $search = trim((string) $request->input('q', ''));

        $query = Category::query()
            ->withCount('events')
            ->orderBy('sort_order')
            ->orderBy('name');

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        $categories = $query->paginate(15)->withQueryString();

        return view('admin.master.categories.index', [
            'categories' => $categories,
            'search' => $search,
        ]);
    }

    /**
     * Simpan kategori baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeSuperadmin($request->user());

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.max' => 'Nama kategori maksimal 60 karakter.',
        ]);

        $name = trim($validated['name']);
        $baseSlug = Str::slug($name);
        $slug = $baseSlug ?: 'kategori';
        $counter = 2;

        while (Category::query()->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        $category = Category::create([
            'name' => $name,
            'slug' => $slug,
            'sort_order' => isset($validated['sort_order']) ? (int) $validated['sort_order'] : 0,
        ]);

        /** @var User $actor */
        $actor = $request->user();
        ModerationLog::create([
            'actor_id' => $actor->id,
            'action' => 'category.create',
            'target_type' => 'category',
            'target_id' => $category->id,
            'reason' => 'Menambahkan master data kategori baru',
            'meta' => [
                'name' => $category->name,
                'slug' => $category->slug,
                'sort_order' => $category->sort_order,
            ],
        ]);

        return redirect()
            ->route('admin.master.categories.index')
            ->with('status', "Kategori {$category->name} berhasil ditambahkan.");
    }

    /**
     * Perbarui data kategori.
     */
    public function update(Request $request, Category $category): RedirectResponse
    {
        $this->authorizeSuperadmin($request->user());

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.max' => 'Nama kategori maksimal 60 karakter.',
        ]);

        $name = trim($validated['name']);
        $slug = $category->slug;

        if ($name !== $category->name) {
            $baseSlug = Str::slug($name);
            $slug = $baseSlug ?: 'kategori';
            $counter = 2;

            while (Category::query()->where('slug', $slug)->where('id', '!=', $category->id)->exists()) {
                $slug = "{$baseSlug}-{$counter}";
                $counter++;
            }
        }

        $oldName = $category->name;
        $category->update([
            'name' => $name,
            'slug' => $slug,
            'sort_order' => isset($validated['sort_order']) ? (int) $validated['sort_order'] : $category->sort_order,
        ]);

        /** @var User $actor */
        $actor = $request->user();
        ModerationLog::create([
            'actor_id' => $actor->id,
            'action' => 'category.update',
            'target_type' => 'category',
            'target_id' => $category->id,
            'reason' => 'Memperbarui master data kategori',
            'meta' => [
                'old_name' => $oldName,
                'new_name' => $category->name,
                'slug' => $category->slug,
            ],
        ]);

        return redirect()
            ->route('admin.master.categories.index')
            ->with('status', "Kategori {$category->name} berhasil diperbarui.");
    }

    /**
     * Hapus kategori dengan aturan integritas relasi (F-32).
     */
    public function destroy(Request $request, Category $category): RedirectResponse
    {
        $this->authorizeSuperadmin($request->user());

        if ($category->events()->exists()) {
            return redirect()
                ->back()
                ->withErrors(['category' => 'Kategori tidak dapat dihapus karena masih digunakan oleh acara. Alihkan acara ke kategori lain terlebih dahulu.']);
        }

        $name = $category->name;
        $id = $category->id;

        $category->delete();

        /** @var User $actor */
        $actor = $request->user();
        ModerationLog::create([
            'actor_id' => $actor->id,
            'action' => 'category.delete',
            'target_type' => 'category',
            'target_id' => $id,
            'reason' => 'Menghapus master data kategori',
            'meta' => [
                'name' => $name,
            ],
        ]);

        return redirect()
            ->route('admin.master.categories.index')
            ->with('status', "Kategori {$name} berhasil dihapus.");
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

