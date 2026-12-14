<?php

namespace App\Services;

use App\Models\Influencer;
use App\Models\MasterCategory;
use App\Support\PlatformRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InfluencerService
{
    /** Kolom yang boleh difilter lewat query string. */
    private const FILTERABLE = ['gender', 'region_id'];

    public function list(array $filters)
    {
        $query = Influencer::query()->with(['region.parent', 'categories']);

        if (! empty($filters['q'])) {
            $escaped = addcslashes($filters['q'], '%_\\');
            $query->where(function ($w) use ($escaped) {
                $w->where('nama', 'like', "%{$escaped}%")
                  ->orWhere('cp_nama', 'like', "%{$escaped}%");
            });
        }

        foreach (self::FILTERABLE as $field) {
            if (! empty($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        if (! empty($filters['category_id'])) {
            $query->whereHas('categories', fn ($c) => $c->whereKey($filters['category_id']));
        }

        // Filter lintas platform: influencer yang punya akun di platform tsb,
        // opsional dengan tier tertentu (lewat relasi tiers). Tier tanpa platform dicari ke semua platform.
        if (! empty($filters['platform']) && PlatformRegistry::exists($filters['platform'])) {
            $platform = PlatformRegistry::canonical($filters['platform']);
            $query->whereHas($platform, function ($a) use ($filters) {
                if (! empty($filters['tier'])) {
                    $tier = $filters['tier'];
                    $a->whereHas('tier', fn ($t) => $t->where('name', $tier)->orWhere('code', $tier));
                }
            });
        } elseif (! empty($filters['tier'])) {
            $tier = $filters['tier'];
            $query->where(fn ($w) => collect(PlatformRegistry::keys())
                ->each(fn ($p) => $w->orWhereHas(
                    $p,
                    fn ($a) => $a->whereHas('tier', fn ($t) => $t->where('name', $tier)->orWhere('code', $tier))
                )));
        }

        return $query->orderByDesc('id')->paginate($filters['limit'] ?? 20);
    }

    public function detail(Influencer $influencer): array
    {
        $influencer->load(['region.parent', 'categories']);

        $accounts = [];
        foreach (PlatformRegistry::keys() as $platform) {
            $accounts[$platform] = $influencer->{$platform}()->with('tier')->get()->toArray();
        }

        return [
            'influencer' => $influencer,
            'accounts'   => $accounts,
        ];
    }

    public function create(array $data, ?int $userId): Influencer
    {
        return DB::transaction(function () use ($data, $userId) {
            $categories = $data['categories'] ?? [];
            $categoryPlatform = PlatformRegistry::canonical($data['category_platform'] ?? $data['platform'] ?? 'instagram');
            unset($data['categories'], $data['category_platform'], $data['platform']);

            $influencer = Influencer::create([
                ...$data,
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);

            if (! empty($categories)) {
                $this->syncCategories($influencer, $categories, $categoryPlatform, $userId);
            }

            return $influencer->fresh(['region.parent', 'categories']);
        });
    }

    public function update(Influencer $influencer, array $data, ?int $userId): Influencer
    {
        return DB::transaction(function () use ($influencer, $data, $userId) {
            $categories = $data['categories'] ?? null;
            $categoryPlatform = PlatformRegistry::canonical($data['category_platform'] ?? $data['platform'] ?? 'instagram');
            unset($data['categories'], $data['category_platform'], $data['platform']);

            $influencer->fill($data);
            $influencer->updated_by = $userId;
            $influencer->save();

            if ($categories !== null) {
                $this->syncCategories($influencer, $categories, $categoryPlatform, $userId);
            }

            return $influencer->fresh(['region.parent', 'categories']);
        });
    }

    /**
     * Sinkronisasi kategori per platform (kolom `platform` wajib NOT NULL di `influencer_categories`).
     * Mendukung list datar [id1, id2] untuk satu platform atau map ['instagram' => [id1], ...].
     */
    private function syncCategories(Influencer $influencer, array $categories, string $defaultPlatform, ?int $userId): void
    {
        $byPlatform = array_is_list($categories)
            ? [$defaultPlatform => $categories]
            : $categories;

        foreach ($byPlatform as $platform => $ids) {
            $canonical = PlatformRegistry::canonical((string) $platform);
            $cleanIds = array_values(array_unique(array_filter(array_map('intval', (array) $ids))));

            if (! empty($cleanIds)) {
                $this->assertCategoriesAreLeaves($cleanIds);
            }

            $influencer->categoriesForPlatform($canonical)->syncWithPivotValues(
                $cleanIds,
                [
                    'platform'   => $canonical,
                    'created_by' => $userId,
                    'updated_by' => $userId,
                ]
            );
        }
    }

    /**
     * Hanya subcategory yang boleh di-assign ke influencer; main category
     * dipakai sebagai wadah. Bila kategori tidak punya anak, main tetap boleh.
     */
    private function assertCategoriesAreLeaves(array $categoryIds): void
    {
        $invalid = MasterCategory::whereIn('id', $categoryIds)
            ->whereHas('children')
            ->pluck('name');

        if ($invalid->isNotEmpty()) {
            throw ValidationException::withMessages([
                'categories' => 'Kategori berikut punya subkategori dan tidak bisa dipakai langsung: '
                    . $invalid->implode(', '),
            ]);
        }
    }

    public function delete(Influencer $influencer, ?int $userId): void
    {
        $influencer->updated_by = $userId;
        $influencer->save();
        $influencer->delete(); // soft delete
    }
}
