<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MasterCategory;
use App\Services\CategoryService;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(private CategoryService $service) {}

    /** Daftar kategori; ?tree=1 mengembalikan bentuk bersarang. */
    public function index(Request $request)
    {
        $query = MasterCategory::query()->orderBy('name');

        if (! $request->boolean('with_inactive')) {
            $query->where('is_active', true);
        }

        if ($request->boolean('tree')) {
            $roots = $query->whereNull('parent_id')->with(['children' => fn ($c) => $c->orderBy('name')])->get();

            return response()->json(['data' => $roots]);
        }

        return response()->json(['data' => $query->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'      => ['required', 'string', 'max:100'],
            'parent_id' => ['nullable', 'integer', 'exists:master_categories,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        return response()->json([
            'data' => $this->service->create($data, $request->user()->id),
        ], 201);
    }

    public function update(Request $request, MasterCategory $category)
    {
        $data = $request->validate([
            'name'      => ['sometimes', 'string', 'max:100'],
            'parent_id' => ['sometimes', 'nullable', 'integer', 'exists:master_categories,id'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return response()->json([
            'data' => $this->service->update($category, $data, $request->user()->id),
        ]);
    }

    public function destroy(MasterCategory $category)
    {
        // FK memakai ON DELETE RESTRICT; tolak lebih awal dengan pesan jelas.
        if ($category->children()->exists()) {
            return response()->json([
                'message' => 'Kategori masih punya subkategori, hapus subkategori dulu.',
            ], 409);
        }

        if ($category->influencers()->exists()) {
            return response()->json([
                'message' => 'Kategori masih dipakai influencer. Nonaktifkan saja (is_active = false).',
            ], 409);
        }

        $category->delete();

        return response()->json(['message' => 'Kategori dihapus']);
    }
}
