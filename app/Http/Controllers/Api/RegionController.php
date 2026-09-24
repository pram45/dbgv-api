<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Region;
use Illuminate\Http\Request;

class RegionController extends Controller
{
    public function index(Request $request)
    {
        $query = Region::query()->orderBy('province')->orderBy('city');

        if ($q = $request->query('q')) {
            $query->where(fn ($w) => $w->where('city', 'like', "%{$q}%")
                                       ->orWhere('province', 'like', "%{$q}%"));
        }

        return response()->json(['data' => $query->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'city'     => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'country'  => ['nullable', 'string', 'max:100'],
        ]);

        return response()->json(['data' => Region::create($data)], 201);
    }

    public function update(Request $request, Region $region)
    {
        $data = $request->validate([
            'city'     => ['sometimes', 'nullable', 'string', 'max:100'],
            'province' => ['sometimes', 'nullable', 'string', 'max:100'],
            'country'  => ['sometimes', 'string', 'max:100'],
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
