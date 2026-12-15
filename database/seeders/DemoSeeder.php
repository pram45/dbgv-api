<?php

namespace Database\Seeders;

use App\Models\Influencer;
use App\Models\InstagramAccount;
use App\Models\MasterCategory;
use App\Models\Region;
use Illuminate\Database\Seeder;

/** Data contoh untuk uji manual: beberapa influencer memakai region & kategori master. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // Pastikan data master wilayah & kategori sudah tersedia bila DemoSeeder dipanggil langsung.
        if (! Region::where('type', 'kota')->exists()) {
            $this->call(RegionSeeder::class);
        }

        if (! MasterCategory::exists()) {
            $this->call(MasterCategorySeeder::class);
        }

        $skincare = MasterCategory::where('name', 'Skincare')->first();
        $makeup   = MasterCategory::where('name', 'Make Up')->first();
        $reviewer = MasterCategory::where('name', 'Reviewer')->first();

        $demo = [
            ['nama' => 'Alya Putri',    'gender' => 'P', 'city' => 'Kota Bandung',         'cats' => [$skincare, $makeup],
             'ig' => ['username' => 'alyaputri',  'followers' => 128000, 'er' => 3.4]],
            ['nama' => 'Nadia Rahma',   'gender' => 'P', 'city' => 'Kota Jakarta Selatan', 'cats' => [$makeup],
             'ig' => ['username' => 'nadiarahma', 'followers' => 84500,  'er' => 2.8]],
            ['nama' => 'Dimas Saputra', 'gender' => 'L', 'city' => 'Kota Surabaya',        'cats' => [$reviewer],
             'ig' => ['username' => 'dimaseats',  'followers' => 215000, 'er' => 4.1]],
            ['nama' => 'Fajar Hidayat', 'gender' => 'L', 'city' => 'Kota Denpasar',        'cats' => [],
             'ig' => ['username' => 'fajarjalan', 'followers' => 342000, 'er' => 3.9]],
        ];

        $cityIds = Region::whereIn('name', collect($demo)->pluck('city')->all())
            ->pluck('id', 'name');

        foreach ($demo as $row) {
            $influencer = Influencer::firstOrCreate(
                ['nama' => $row['nama']],
                [
                    'gender'      => $row['gender'],
                    'region_id'   => $cityIds[$row['city']] ?? null,
                    'sumber_data' => 'seed',
                ]
            );

            $catIds = collect($row['cats'])->filter()->pluck('id')->all();
            if (! empty($catIds)) {
                $influencer->categoriesForPlatform('instagram')->syncWithPivotValues(
                    $catIds,
                    ['platform' => 'instagram']
                );
            }

            // tier_id diisi otomatis oleh trigger trg_instagram_tier_bi berdasarkan followers.
            InstagramAccount::firstOrCreate(
                ['username' => $row['ig']['username']],
                [
                    'influencer_id' => $influencer->id,
                    'followers'     => $row['ig']['followers'],
                    'er'            => $row['ig']['er'],
                    'rate_reels'    => 2_500_000,
                    'rate_feed'     => 1_800_000,
                ]
            );
        }
    }
}
