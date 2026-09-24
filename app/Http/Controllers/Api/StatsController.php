<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Influencer;
use App\Models\MasterCategory;
use App\Models\Region;
use App\Support\PlatformRegistry;
use Illuminate\Support\Facades\DB;

/** Fase 5: agregat untuk dashboard. */
class StatsController extends Controller
{
    public function summary()
    {
        $active = Influencer::query()->active();

        return response()->json([
            'total_influencer' => (clone $active)->count(),
            'total_region'     => Region::count(),
            'total_category'   => MasterCategory::where('is_active', true)->count(),
            'per_platform'     => $this->perPlatform(),
            'per_tier'         => $this->perTier(),
            'per_category'     => $this->perCategory(),
            'per_gender'       => $this->perGender(),
        ]);
    }

    /** Jumlah akun & total followers per platform. */
    private function perPlatform(): array
    {
        $out = [];

        foreach (PlatformRegistry::keys() as $platform) {
            $model = PlatformRegistry::model($platform);
            $row = $model::query()
                ->selectRaw('COUNT(*) as accounts, COALESCE(SUM(followers), 0) as followers')
                ->first();

            $out[] = [
                'platform'  => $platform,
                'accounts'  => (int) $row->accounts,
                'followers' => (int) $row->followers,
            ];
        }

        return $out;
    }

    /** Distribusi tier dari seluruh akun lintas platform. */
    private function perTier(): array
    {
        $counts = [];

        foreach (PlatformRegistry::keys() as $platform) {
            $model = PlatformRegistry::model($platform);
            $rows = $model::query()
                ->selectRaw('tier, COUNT(*) as total')
                ->whereNotNull('tier')
                ->groupBy('tier')
                ->pluck('total', 'tier');

            foreach ($rows as $tier => $total) {
                $counts[$tier] = ($counts[$tier] ?? 0) + (int) $total;
            }
        }

        // Urutkan dari tier terbesar.
        $order = ['Mega', 'Macro', 'Mid-tier', 'Micro', 'Nano'];
        $out = [];
        foreach ($order as $tier) {
            if (isset($counts[$tier])) {
                $out[] = ['tier' => $tier, 'total' => $counts[$tier]];
            }
        }

        return $out;
    }

    /** Jumlah influencer per kategori. */
    private function perCategory(): array
    {
        return DB::table('influencer_categories as ic')
            ->join('master_categories as mc', 'mc.id', '=', 'ic.category_id')
            ->whereNull('ic.deleted_at')
            ->selectRaw('mc.id, mc.name, COUNT(DISTINCT ic.influencer_id) as total')
            ->groupBy('mc.id', 'mc.name')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['id' => $r->id, 'name' => $r->name, 'total' => (int) $r->total])
            ->all();
    }

    private function perGender(): array
    {
        return Influencer::query()->active()
            ->selectRaw("COALESCE(gender, '-') as gender, COUNT(*) as total")
            ->groupBy('gender')
            ->get()
            ->map(fn ($r) => ['gender' => $r->gender, 'total' => (int) $r->total])
            ->all();
    }
}
