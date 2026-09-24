<?php

namespace Database\Seeders;

use App\Models\Influencer;
use App\Models\InstagramAccount;
use App\Models\MasterCategory;
use App\Models\Region;
use App\Support\Metrics;
use Illuminate\Database\Seeder;

/** Data contoh untuk uji manual: wilayah, kategori, dan beberapa influencer. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $regions = collect([
            ['city' => 'Jakarta', 'province' => 'DKI Jakarta'],
            ['city' => 'Bandung', 'province' => 'Jawa Barat'],
            ['city' => 'Surabaya', 'province' => 'Jawa Timur'],
            ['city' => 'Yogyakarta', 'province' => 'DI Yogyakarta'],
            ['city' => 'Denpasar', 'province' => 'Bali'],
        ])->map(fn ($r) => Region::firstOrCreate($r));

        // Kategori 2 tingkat: main + sub.
        $tree = [
            'Beauty'    => ['Skincare', 'Makeup'],
            'Lifestyle' => ['Fashion', 'Home Living'],
            'Food'      => ['Culinary', 'Review Kuliner'],
            'Travel'    => ['Domestik', 'Mancanegara'],
            'Entertainment' => [],
        ];

        foreach ($tree as $main => $subs) {
            $parent = MasterCategory::firstOrCreate(['name' => $main, 'parent_id' => null]);
            foreach ($subs as $sub) {
                MasterCategory::firstOrCreate(['name' => $sub, 'parent_id' => $parent->id]);
            }
        }

        $skincare = MasterCategory::where('name', 'Skincare')->first();
        $makeup   = MasterCategory::where('name', 'Makeup')->first();
        $kuliner  = MasterCategory::where('name', 'Review Kuliner')->first();

        $demo = [
            ['nama' => 'Alya Putri',    'gender' => 'P', 'city' => 'Bandung',   'cats' => [$skincare, $makeup],
             'ig' => ['username' => 'alyaputri',  'followers' => 128000, 'er' => 3.4]],
            ['nama' => 'Nadia Rahma',   'gender' => 'P', 'city' => 'Jakarta',   'cats' => [$makeup],
             'ig' => ['username' => 'nadiarahma', 'followers' => 84500,  'er' => 2.8]],
            ['nama' => 'Dimas Saputra', 'gender' => 'L', 'city' => 'Surabaya',  'cats' => [$kuliner],
             'ig' => ['username' => 'dimaseats',  'followers' => 215000, 'er' => 4.1]],
            ['nama' => 'Fajar Hidayat', 'gender' => 'L', 'city' => 'Denpasar',  'cats' => [],
             'ig' => ['username' => 'fajarjalan', 'followers' => 342000, 'er' => 3.9]],
        ];

        foreach ($demo as $row) {
            $influencer = Influencer::firstOrCreate(
                ['nama' => $row['nama']],
                [
                    'gender'    => $row['gender'],
                    'region_id' => $regions->firstWhere('city', $row['city'])?->id,
                    'sumber_data' => 'seed',
                ]
            );

            $influencer->categories()->sync(
                collect($row['cats'])->filter()->pluck('id')->all()
            );

            InstagramAccount::firstOrCreate(
                ['username' => $row['ig']['username']],
                [
                    'influencer_id' => $influencer->id,
                    'followers'     => $row['ig']['followers'],
                    'tier'          => Metrics::tierFromFollowers($row['ig']['followers']),
                    'er'            => $row['ig']['er'],
                    'rate_reels'    => 2_500_000,
                    'rate_feed'     => 1_800_000,
                ]
            );
        }
    }
}
