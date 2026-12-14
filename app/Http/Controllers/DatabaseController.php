<?php

namespace App\Http\Controllers;

use App\Models\Influencer;
use App\Models\InstagramAccount;
use App\Models\ThreadAccount;
use App\Models\TiktokAccount;
use App\Models\TwitterAccount;
use App\Models\YoutubeAccount;
use App\Support\Metrics;
use Illuminate\View\View;

/**
 * Halaman Database (tampilan Blade GridVoice) yang membaca langsung dari DB dbgv.
 * Satu baris view = satu akun platform, bukan satu orang.
 */
class DatabaseController extends Controller
{
    public function index(): View
    {
        $influencers = Influencer::with([
                'region.parent',
                'categories.parent',
                'instagram.tier',
                'tiktok.tier',
                'youtube.tier',
                'thread.tier',
                'x.tier',
            ])
            ->where('is_active', true)
            ->orderBy('nama')
            ->orderBy('id') // penyeimbang supaya urutan antar halaman stabil
            ->paginate(50);

        $creators = [];

        foreach ($influencers as $inf) {
            $location = $this->locationName($inf->region);
            $gender = $this->genderLabel($inf->gender);
            $birth = $inf->tanggal_lahir ? $inf->tanggal_lahir->format('d-m-Y') : '';
            $age = $inf->tanggal_lahir ? $inf->tanggal_lahir->age : null;
            $update = $inf->updated_at ? $inf->updated_at->format('d-m-Y') : '';
            $inputDate = $inf->input_date ? $inf->input_date->format('d-m-Y') : '';

            $platforms = [
                'Instagram' => ['key' => 'instagram', 'accounts' => $inf->instagram],
                'TikTok'    => ['key' => 'tiktok',    'accounts' => $inf->tiktok],
                'Youtube'   => ['key' => 'youtube',   'accounts' => $inf->youtube],
                'Threads'   => ['key' => 'thread',    'accounts' => $inf->thread],
                'X'         => ['key' => 'x',         'accounts' => $inf->x],
            ];

            $present = [];
            foreach ($platforms as $label => $info) {
                if ($info['accounts']->isNotEmpty()) {
                    $present[] = $label;
                }
            }

            foreach ($platforms as $label => $info) {
                $platformCats = $inf->categories
                    ->filter(fn ($cat) => ($cat->pivot?->platform ?? null) === $info['key'])
                    ->values();

                if ($platformCats->isEmpty()) {
                    $platformCats = $inf->categories->values();
                }

                [$cat1, $cat2] = $this->categoryPair($platformCats);

                foreach ($info['accounts'] as $acc) {
                    if (! $acc->is_active) {
                        continue;
                    }

                    $others = array_values(array_filter($present, fn ($p) => $p !== $label));
                    $followers = $acc->followers !== null ? (int) $acc->followers : null;
                    $tierName = $acc->tier?->name ?? ($followers !== null ? (Metrics::tierFromFollowers($followers) ?? '') : '');

                    $creators[] = [
                        'name'        => $inf->nama,
                        'platform'    => $label, // ejaan persis seperti view: 'Youtube', bukan 'YouTube'
                        'username'    => $acc->username,
                        'url'         => $acc->link,
                        'link'        => $acc->link,
                        'followers'   => $followers,
                        'gender'      => $gender,
                        'location'    => $location,
                        'update'      => $update,
                        'input_date'  => $inputDate,
                        'birth'       => $birth,
                        'age'         => $age,
                        'er'          => $this->erLabel($acc->er),
                        'category'    => $cat1['main'],
                        'cat1_main'   => $cat1['main'],
                        'cat1_sub'    => $cat1['sub'],
                        'cat2_main'   => $cat2['main'],
                        'cat2_sub'    => $cat2['sub'],
                        'cp'          => $inf->cp_nama ?? '',
                        'phone'       => $inf->cp_no_hp ?? '',
                        'cp_phone'    => $inf->cp_no_hp ?? '',
                        'note'        => $inf->catatan_tambahan ?: ($acc->catatan ?? ''),
                        'source'      => $inf->sumber_data ?? '',
                        'relation'    => $others[0] ?? '',
                        'relation_id' => 'INF-'.$inf->id,
                        'rate'        => '',
                        'rate_note'   => '',
                        'ratecard'    => $this->ratecard($label, $acc),
                        'tier'        => $tierName,
                    ];
                }
            }
        }

        $totals = [
            'total'     => Influencer::where('is_active', true)->count(),
            'instagram' => InstagramAccount::where('is_active', true)->count(),
            'tiktok'    => TiktokAccount::where('is_active', true)->count(),
            'youtube'   => YoutubeAccount::where('is_active', true)->count(),
            'threads'   => ThreadAccount::where('is_active', true)->count(),
            'x'         => TwitterAccount::where('is_active', true)->count(),
        ];

        return view('database.index', [
            'creators'    => $creators,
            'influencers' => $influencers,
            'totals'      => $totals,
        ]);
    }

    /** Pasangan kategori 1 dan 2. Kategori di DB bisa berupa main atau sub; main diambil dari parent. */
    private function categoryPair($categories): array
    {
        $one = function ($cat) {
            if (! $cat) {
                return ['main' => '', 'sub' => ''];
            }
            if ($cat->parent) {
                return ['main' => $cat->parent->name, 'sub' => $cat->name];
            }
            return ['main' => $cat->name, 'sub' => ''];
        };

        return [$one($categories->get(0)), $one($categories->get(1))];
    }

    /**
     * Lokasi: "Nama Kota/Kab, Nama Provinsi" (contoh: "Kota Bandung, Jawa Barat").
     */
    private function locationName($region): string
    {
        if (! $region) {
            return '';
        }

        if (in_array($region->type, ['kota', 'kabupaten'], true) && $region->parent && $region->parent->name !== 'Indonesia') {
            return $region->name.', '.$region->parent->name;
        }

        return $region->name ?? '';
    }

    private function genderLabel($gender): string
    {
        if (in_array($gender, ['L', 'Male', 'male'], true)) {
            return 'Male';
        }
        if (in_array($gender, ['P', 'Female', 'female'], true)) {
            return 'Female';
        }
        if (in_array($gender, ['Other', 'other', 'Company', 'company'], true)) {
            return 'Company';
        }
        return '';
    }

    /** ER di DB adalah float dalam satuan persen (0.63 berarti 0.63%). */
    private function erLabel($er): string
    {
        if ($er === null || $er === '') {
            return '';
        }
        return number_format((float) $er, 2).'%';
    }

    /** Ratecard: kolom `rate_*` di tiap tabel akun, dipetakan ke label yang dipakai view. */
    private function ratecard(string $platform, $acc): array
    {
        $map = match ($platform) {
            'Instagram' => [
                'Reels'      => $acc->rate_reels,
                'Feed'       => $acc->rate_feed,
                'Carousel'   => $acc->rate_carousel_post,
                'IG Story'   => $acc->rate_ig_story,
                'Owning'     => $acc->rate_owning,
                'Tag Collab' => $acc->rate_tag_collaboration,
                'Ads Boost'  => $acc->rate_boost_ads,
            ],
            'TikTok' => [
                'Video'          => $acc->rate_video_tiktok,
                'Yellow Cart'    => $acc->rate_video_yellow_cart,
                'Carousel'       => $acc->rate_carousel_post,
                'Owning'         => $acc->rate_owning,
                'Tag Collab'     => $acc->rate_tag_collab,
                'Live Stream'    => $acc->rate_live_stream,
                'Live Exclusive' => $acc->rate_live_exclusive,
                'Ads Boost'      => $acc->rate_boost_ads,
            ],
            'Youtube' => [
                'Long Video'     => $acc->rate_video_long,
                'Short Video'    => $acc->rate_video_shorts,
                'Community'      => $acc->rate_community_tab,
                'Live Streaming' => $acc->rate_live_stream,
            ],
            'Threads' => [
                '1x Thread'       => $acc->rate_1x_thread,
                'Multiple Thread' => $acc->rate_multiple_thread,
                'Photo'           => $acc->rate_photo_post,
                'Video'           => $acc->rate_video_post,
                'Carousel'        => $acc->rate_carousel_post,
            ],
            'X' => [
                '1x Thread'       => $acc->rate_1x_thread,
                'Multiple Thread' => $acc->rate_multiple_thread,
                'Photo'           => $acc->rate_text_photo,
                'Video'           => $acc->rate_text_video,
                'Carousel'        => $acc->rate_carousel_post,
            ],
            default => [],
        };

        return array_filter($map, fn ($v) => $v !== null && $v !== '');
    }
}
