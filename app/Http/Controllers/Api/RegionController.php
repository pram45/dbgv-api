<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Region;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RegionController extends Controller
{
    public function index(Request $request)
    {
        $query = Region::query()->orderBy('type')->orderBy('name');

        if ($q = $request->query('q')) {
            $query->where('name', 'like', "%{$q}%");
        }

        if ($type = $request->query('type')) {
            $query->where('type', $type);
        }

        if ($request->filled('parent_id')) {
            $query->where('parent_id', $request->query('parent_id'));
        }

        return response()->json(['data' => $query->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:region,id'],
            'name'      => ['required', 'string', 'max:100'],
            'type'      => ['required', Rule::in(['country', 'province', 'kota', 'kabupaten'])],
        ]);

        return response()->json(['data' => Region::create($data)], 201);
    }

    public function update(Request $request, Region $region)
    {
        $data = $request->validate([
            'parent_id' => ['sometimes', 'nullable', 'integer', 'exists:region,id'],
            'name'      => ['sometimes', 'required', 'string', 'max:100'],
            'type'      => ['sometimes', 'required', Rule::in(['country', 'province', 'kota', 'kabupaten'])],
        ]);

        $region->update($data);

        return response()->json(['data' => $region->fresh()]);
    }

    public function destroy(Region $region)
    {
        // FK influencers.region_id = ON DELETE SET NULL, jadi hapus aman.
        $region->delete();

        return response()->json(['message' => 'Wilayah dihapus']);
    }
}
