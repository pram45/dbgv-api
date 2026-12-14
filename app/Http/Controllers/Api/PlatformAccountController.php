<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Influencer;
use App\Support\PlatformRegistry;
use Illuminate\Http\Request;

/**
 * Satu controller generik untuk 5 platform (instagram|tiktok|x|thread|youtube;
 * alias `twitter` ikut diterima menuju `data_x`).
 * Kolom `tier_id` diisi otomatis oleh trigger MySQL dari `followers`.
 */
class PlatformAccountController extends Controller
{
    public function index(Influencer $influencer, string $platform)
    {
        $this->assertPlatform($platform);
        $model = PlatformRegistry::model($platform);

        return response()->json([
            'data' => $model::with('tier')->where('influencer_id', $influencer->id)->get(),
        ]);
    }

    public function store(Request $request, Influencer $influencer, string $platform)
    {
        $this->assertPlatform($platform);
        $data = $this->validated($request, $platform);

        $data['influencer_id'] = $influencer->id;
        $data['created_by']    = $request->user()->id;
        $data['updated_by']    = $request->user()->id;

        $model = PlatformRegistry::model($platform);
        $account = $model::create($data);

        // Refresh agar `tier_id` hasil trigger MySQL ikut terbaca.
        return response()->json(['data' => $account->fresh('tier')], 201);
    }

    public function update(Request $request, Influencer $influencer, string $platform, int $account)
    {
        $this->assertPlatform($platform);
        $model = PlatformRegistry::model($platform);

        $record = $model::where('influencer_id', $influencer->id)->findOrFail($account);
        $data = $this->validated($request, $platform, partial: true);
        $data['updated_by'] = $request->user()->id;

        $record->update($data);

        return response()->json(['data' => $record->fresh('tier')]);
    }

    public function destroy(Request $request, Influencer $influencer, string $platform, int $account)
    {
        $this->assertPlatform($platform);
        $model = PlatformRegistry::model($platform);

        $record = $model::where('influencer_id', $influencer->id)->findOrFail($account);
        $record->update(['updated_by' => $request->user()->id]);
        $record->delete();

        return response()->json(['message' => 'Akun dihapus']);
    }

    private function assertPlatform(string $platform): void
    {
        abort_unless(PlatformRegistry::exists($platform), 404, "Platform tidak dikenal: {$platform}");
    }

    /** Validasi dinamis: kolom umum + kolom rate milik platform ini. */
    private function validated(Request $request, string $platform, bool $partial = false): array
    {
        $rules = [
            'username'  => [$partial ? 'sometimes' : 'required', 'string', 'max:100'],
            'link'      => ['nullable', 'url', 'max:500'],
            'followers' => ['nullable', 'integer', 'min:0'],
            'er'        => ['nullable', 'numeric', 'min:0', 'max:100'],
            'catatan'   => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];

        foreach (PlatformRegistry::rateColumns($platform) as $column) {
            $rules[$column] = ['nullable', 'integer', 'min:0'];
        }

        return $request->validate($rules);
    }
}
