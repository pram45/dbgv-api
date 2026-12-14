<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Region;
use Illuminate\Http\Request;

class RegionController extends Controller
{
    public function index(Request $request)
    {
        $query = Region::query()->with('parent')->orderBy('type')->orderBy('name');

        if ($type = $request->query('type')) {
            $query->where('type', $type);
        }

        if ($request->filled('parent_id')) {
            $query->where('parent_id', $request->integer('parent_id'));
        }

        if ($q = $request->query('q')) {
            $escaped = addcslashes($q, '%_\\');
            $query->where('name', 'like', "%{$escaped}%");
        }

        return response()->json(['data' => $query->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:region,id'],
            'name'      => ['required', 'string', 'max:100'],
            'type'      => ['required', 'in:country,province,kota,kabupaten'],
        ]);

        return response()->json(['data' => Region::create($data)->load('parent')], 201);
    }

    public function update(Request $request, Region $region)
    {
        $data = $request->validate([
            'parent_id' => ['sometimes', 'nullable', 'integer', 'exists:region,id'],
            'name'      => ['sometimes', 'string', 'max:100'],
            'type'      => ['sometimes', 'in:country,province,kota,kabupaten'],
        ]);

        $region->update($data);

        return response()->json(['data' => $region->fresh('parent')]);
    }

    public function destroy(Region $region)
    {
        if ($region->children()->exists()) {
            return response()->json([
                'message' => 'Wilayah masih memiliki sub-wilayah, hapus turunannya dulu.',
            ], 409);
        }

        // FK influencers.region_id = ON DELETE SET NULL, jadi hapus aman.
        $region->delete();

        return response()->json(['message' => 'Wilayah dihapus']);
    }
}
