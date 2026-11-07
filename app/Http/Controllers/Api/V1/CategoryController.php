<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\CategoryResource;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Daftar kategori untuk chip filter katalog di aplikasi.
 */
class CategoryController extends Controller
{
    /**
     * GET /api/v1/categories
     */
    public function index(): AnonymousResourceCollection
    {
        $categories = Category::query()
            ->ordered()
            ->withCount([
                'events' => fn (Builder $query) => $query->visible()->activeOrUpcoming(),
            ])
            ->get();

        return CategoryResource::collection($categories);
    }
}
