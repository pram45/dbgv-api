<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Influencer;
use App\Services\InfluencerService;
use App\Support\Metrics;
use App\Support\PlatformRegistry;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InfluencerController extends Controller
{
    public function __construct(private InfluencerService $service) {}

    public function index(Request $request)
    {
        $data = $request->validate([
            'q'           => ['nullable', 'string', 'max:150'],
            'gender'      => ['nullable', 'in:L,P,Other'],
            'region_id'   => ['nullable', 'integer', 'exists:region,id'],
            'category_id' => ['nullable', 'integer', 'exists:master_categories,id'],
            'platform'    => ['nullable', 'string', Rule::in(PlatformRegistry::routeKeys())],
            'tier'        => ['nullable', 'string', Rule::in(Metrics::TIERS)],
            'limit'       => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        return response()->json($this->service->list($data));
    }

    public function show(Influencer $influencer)
    {
        return response()->json(['data' => $this->service->detail($influencer)]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        return response()->json([
            'data' => $this->service->create($data, $request->user()->id),
        ], 201);
    }

    public function update(Request $request, Influencer $influencer)
    {
        $data = $this->validated($request, partial: true);

        return response()->json([
            'data' => $this->service->update($influencer, $data, $request->user()->id),
        ]);
    }

    public function destroy(Request $request, Influencer $influencer)
    {
        $this->service->delete($influencer, $request->user()->id);

        return response()->json(['message' => 'Influencer dihapus']);
    }

    /** Export CSV (streaming — aman untuk data besar). */
    public function export(Request $request)
    {
        $filters = $request->only(['q', 'gender', 'region_id', 'category_id', 'platform', 'tier']);
        $filters['limit'] = 10000;

        $rows = $this->service->list($filters)->items();
        collect($rows)->load([
            'region.parent', 'categories',
            'instagram.tier', 'tiktok.tier', 'x.tier', 'thread.tier', 'youtube.tier',
        ]);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, ['ID', 'Nama', 'Gender', 'Kota/Kabupaten', 'Provinsi', 'Kategori', 'Platform', 'Username', 'Followers', 'Tier', 'ER']);

            foreach ($rows as $inf) {
                $cats = $inf->categories->pluck('name')->unique()->implode('; ');
                [$city, $province] = $this->regionLabels($inf->region);

                $accounts = collect(PlatformRegistry::keys())
                    ->flatMap(fn ($p) => $inf->{$p}->map(fn ($a) => [$p, $a]));

                if ($accounts->isEmpty()) {
                    fputcsv($out, [$inf->id, $inf->nama, $inf->gender, $city, $province, $cats, '', '', '', '', '']);
                    continue;
                }

                foreach ($accounts as [$platform, $a]) {
                    fputcsv($out, [
                        $inf->id, $inf->nama, $inf->gender, $city, $province, $cats,
                        $platform, $a->username, $a->followers, $a->tier?->name, $a->er,
                    ]);
                }
            }

            fclose($out);
        }, 'influencers-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function regionLabels($region): array
    {
        if (! $region) {
            return ['', ''];
        }

        return match ($region->type) {
            'kota', 'kabupaten' => [$region->name, $region->parent?->name ?? ''],
            'province'          => ['', $region->name],
            default             => [$region->name, ''],
        };
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'nama'              => [$req, 'string', 'max:150'],
            'input_date'        => ['nullable', 'date'],
            'tanggal_lahir'     => ['nullable', 'date', 'before:today'],
            'gender'            => ['nullable', 'in:L,P,Other'],
            'region_id'         => ['nullable', 'integer', 'exists:region,id'],
            'cp_nama'           => ['nullable', 'string', 'max:150'],
            'cp_no_hp'          => ['nullable', 'string', 'max:50'],
            'catatan_tambahan'  => ['nullable', 'string'],
            'sumber_data'       => ['nullable', 'string', 'max:100'],
            'is_active'         => ['nullable', 'boolean'],
            'category_platform' => ['nullable', 'string', Rule::in(PlatformRegistry::routeKeys())],
            'categories'        => ['nullable', 'array'],
            'categories.*'      => ['integer', 'exists:master_categories,id'],
        ]);
    }
}
