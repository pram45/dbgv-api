<?php

namespace App\Services;

use App\Models\Influencer;
use App\Support\PlatformRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InfluencerService
{
    /** Kolom yang boleh difilter lewat query string. */
    private const FILTERABLE = ['gender', 'region_id'];

    public function list(array $filters)
    {
        $query = Influencer::query()->with(['region', 'categories']);

        if (! empty($filters['q'])) {
            $q = $filters['q'];
            $query->where(function ($w) use ($q) {
                $w->where('nama', 'like', "%{$q}%")
                  ->orWhere('cp_nama', 'like', "%{$q}%");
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
        // opsional dengan tier tertentu. Tier tanpa platform dicari ke semua platform.
        if (! empty($filters['platform']) && PlatformRegistry::exists($filters['platform'])) {
            $platform = $filters['platform'];
            $query->whereHas($platform, function ($a) use ($filters) {
                if (! empty($filters['tier'])) {
                    $a->where('tier', $filters['tier']);
                }
            });
        } elseif (! empty($filters['tier'])) {
            $tier = $filters['tier'];
            $query->where(fn ($w) => collect(PlatformRegistry::keys())
                ->each(fn ($p) => $w->orWhereHas($p, fn ($a) => $a->where('tier', $tier))));
        }

        return $query->orderByDesc('id')->paginate($filters['limit'] ?? 20);
    }

    public function detail(Influencer $influencer): array
    {
        $influencer->load(['region', 'categories']);

        $accounts = [];
        foreach (PlatformRegistry::keys() as $platform) {
            $accounts[$platform] = $influencer->{$platform}()->get()->toArray();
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
            unset($data['categories']);

            $influencer = Influencer::create([
                ...$data,
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);

            if ($categories) {
                $this->assertCategoriesAreLeaves($categories);
                $influencer->categories()->sync($categories);
            }

            return $influencer->fresh(['region', 'categories']);
        });
    }

    public function update(Influencer $influencer, array $data, ?int $userId): Influencer
    {
        return DB::transaction(function () use ($influencer, $data, $userId) {
            $categories = $data['categories'] ?? null;
            unset($data['categories']);

            $influencer->fill($data);
            $influencer->updated_by = $userId;
            $influencer->save();

            if ($categories !== null) {
                $this->assertCategoriesAreLeaves($categories);
                $influencer->categories()->sync($categories);
            }

            return $influencer->fresh(['region', 'categories']);
        });
    }

    /**
     * Hanya subcategory yang boleh di-assign ke influencer; main category
     * dipakai sebagai wadah. Bila kategori tidak punya anak, main tetap boleh.
     */
    private function assertCategoriesAreLeaves(array $categoryIds): void
    {
        $invalid = \App\Models\MasterCategory::whereIn('id', $categoryIds)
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
