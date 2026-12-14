<?php

namespace Database\Seeders;

use App\Models\Influencer;
use App\Models\InstagramAccount;
use App\Models\MasterCategory;
use App\Models\Region;
use Illuminate\Database\Seeder;

/** Data contoh untuk uji manual: wilayah hierarkis, kategori, dan beberapa influencer. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $country = Region::firstOrCreate(
            ['parent_id' => null, 'name' => 'Indonesia'],
            ['type' => 'country']
        );

        $provinces = collect([
            'DKI Jakarta',
            'Jawa Barat',
            'Jawa Timur',
            'DI Yogyakarta',
            'Bali',
        ])->mapWithKeys(fn ($name) => [
            $name => Region::firstOrCreate(
                ['parent_id' => $country->id, 'name' => $name],
                ['type' => 'province']
            ),
        ]);

        $cities = collect([
            ['province' => 'DKI Jakarta',   'name' => 'Kota Jakarta Selatan', 'type' => 'kota'],
            ['province' => 'Jawa Barat',    'name' => 'Kota Bandung',         'type' => 'kota'],
            ['province' => 'Jawa Timur',    'name' => 'Kota Surabaya',        'type' => 'kota'],
            ['province' => 'DI Yogyakarta', 'name' => 'Kota Yogyakarta',      'type' => 'kota'],
            ['province' => 'Bali',          'name' => 'Kota Denpasar',        'type' => 'kota'],
        ])->mapWithKeys(fn ($c) => [
            $c['name'] => Region::firstOrCreate(
                ['parent_id' => $provinces[$c['province']]->id, 'name' => $c['name']],
                ['type' => $c['type']]
            ),
        ]);

        // Kategori 2 tingkat: main + sub (root_name diisi otomatis oleh trigger).
        $tree = [
            'Beauty'        => ['Skincare', 'Makeup'],
            'Lifestyle'     => ['Fashion', 'Home Living'],
            'Food'          => ['Culinary', 'Review Kuliner'],
            'Travel'        => ['Domestik', 'Mancanegara'],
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
            ['nama' => 'Alya Putri',    'gender' => 'P', 'city' => 'Kota Bandung',         'cats' => [$skincare, $makeup],
             'ig' => ['username' => 'alyaputri',  'followers' => 128000, 'er' => 3.4]],
            ['nama' => 'Nadia Rahma',   'gender' => 'P', 'city' => 'Kota Jakarta Selatan', 'cats' => [$makeup],
             'ig' => ['username' => 'nadiarahma', 'followers' => 84500,  'er' => 2.8]],
            ['nama' => 'Dimas Saputra', 'gender' => 'L', 'city' => 'Kota Surabaya',        'cats' => [$kuliner],
             'ig' => ['username' => 'dimaseats',  'followers' => 215000, 'er' => 4.1]],
            ['nama' => 'Fajar Hidayat', 'gender' => 'L', 'city' => 'Kota Denpasar',        'cats' => [],
             'ig' => ['username' => 'fajarjalan', 'followers' => 342000, 'er' => 3.9]],
        ];

        foreach ($demo as $row) {
            $influencer = Influencer::firstOrCreate(
                ['nama' => $row['nama']],
                [
                    'gender'      => $row['gender'],
                    'region_id'   => $cities[$row['city']]?->id,
                    'sumber_data' => 'seed',
                ]
            );

            $catIds = collect($row['cats'])->filter()->pluck('id')->all();
            $influencer->categoriesForPlatform('instagram')->syncWithPivotValues(
                $catIds,
                ['platform' => 'instagram']
            );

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
