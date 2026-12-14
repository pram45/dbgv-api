<?php

namespace App\Http\Controllers;

use App\Models\Influencer;
use App\Models\InstagramAccount;
use App\Models\Region;
use App\Models\ThreadAccount;
use App\Models\TiktokAccount;
use App\Models\TwitterAccount;
use App\Models\YoutubeAccount;
use Illuminate\View\View;

/**
 * Halaman Database (tampilan Blade GridVoice) yang membaca langsung dari DB dbgv.
 *
 * Menggantikan blok @php $creators hardcode di resources/views/database/index.blade.php.
 * Satu baris view = satu akun platform, bukan satu orang.
 * Paginasi server-side: 50 influencer per halaman (?page=N), total 2.600 orang = 52 halaman.
 */
class DatabaseController extends Controller
{
    public function index(): View
    {
        $influencers = Influencer::with([
                'region',
                'categories.parent',
                'instagram',
                'tiktok',
                'youtube',
                'thread',
                'twitter',
            ])
            ->where('is_active', true)
            ->orderBy('nama')
            ->orderBy('id') // penyeimbang supaya urutan antar halaman stabil
            ->paginate(50);

        $creators = [];

        foreach ($influencers as $inf) {
            [$cat1, $cat2] = $this->categoryPair($inf->categories);
            $location = $this->locationName($inf->region);
            $gender = $this->genderLabel($inf->gender);
            $birth = $inf->tanggal_lahir ? $inf->tanggal_lahir->format('d-m-Y') : '';
            $age = $inf->tanggal_lahir ? $inf->tanggal_lahir->age : null;
            $update = $inf->updated_at ? $inf->updated_at->format('d-m-Y') : '';
            $inputDate = $inf->input_date ? $inf->input_date->format('d-m-Y') : '';

            $platforms = [
                'Instagram' => $inf->instagram,
                'TikTok'    => $inf->tiktok,
                'Youtube'   => $inf->youtube,
                'Threads'   => $inf->thread,
                'X'         => $inf->twitter,
            ];

            $present = [];
            foreach ($platforms as $label => $accounts) {
                if ($accounts->isNotEmpty()) {
                    $present[] = $label;
                }
            }

            foreach ($platforms as $label => $accounts) {
                foreach ($accounts as $acc) {
                    if (! $acc->is_active) {
                        continue;
                    }

                    $others = array_values(array_filter($present, fn ($p) => $p !== $label));

                    $creators[] = [
                        'name'        => $inf->nama,
                        'platform'    => $label, // ejaan persis seperti view: 'Youtube', bukan 'YouTube'
                        'username'    => $acc->username,
                        'url'         => $acc->link, // di DB namanya `link`, bukan `url`
                        'link'        => $acc->link, // view juga membaca $creator['link'] (baris 159) — 11 Des 2026
                        'followers'   => (int) $acc->followers,
                        'gender'      => $gender,
                        'location'    => $location,
                        'update'      => $update,
                        'input_date'  => $inputDate, // view juga membaca $creator['input_date'] (baris 164) — 11 Des 2026
                        'birth'       => $birth,
                        'age'         => $age,
                        'er'          => $this->erLabel($acc->er),
                        'category'    => $cat1['main'],
                        'cat1_main'   => $cat1['main'],
                        'cat1_sub'    => $cat1['sub'],
                        'cat2_main'   => $cat2['main'],
                        'cat2_sub'    => $cat2['sub'],
                        'cp'          => $inf->cp_nama ?? '',
                        'phone'       => $inf->cp_no_hp ?? '', // view membaca $c['phone'], bukan 'cp_phone' — 11 Des 2026
                        'cp_phone'    => $inf->cp_no_hp ?? '', // kunci lama, dipertahankan bila ada JS lain yang memakai
                        'note'        => $inf->catatan_tambahan ?: ($acc->catatan ?? ''),
                        'source'      => $inf->sumber_data ?? '',
                        'relation'    => $others[0] ?? '',
                        'relation_id' => 'INF-'.$inf->id, // pengelompok akun satu orang untuk switcher modal
                        'rate'        => '', // TIDAK ADA di DB — view akan menampilkan kosong. Jangan diisi tebakan.
                        'rate_note'   => '', // view membaca $c['rate_note'] (data-rate-note); TIDAK ADA kolomnya di DB — 11 Des 2026
                        'ratecard'    => $this->ratecard($label, $acc),
                        'tier'        => $this->tierLabel((int) $acc->followers),
                    ];
                }
            }
        }

        // Total untuk kartu ringkasan — dihitung dari seluruh DB, bukan dari halaman ini saja.
        // 'total' = orang (influencer aktif); per platform = jumlah AKUN aktif
        // (satu orang bisa punya 2 akun, jadi jumlah kartu platform bisa melebihi total orang).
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
            'influencers' => $influencers, // LengthAwarePaginator, untuk {{ $influencers->links() }}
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
     * Lokasi, format dari Pras 11 Des 2026: "Nama Kota/Kab, Nama Provinsi"
     * contoh: "Kota Bandung, Jawa Barat".
     * Skema live: region punya `name` ("Kota Bandung") dan `parent_id` ke provinsi.
     * Bila region_id menunjuk provinsi, tampilkan nama provinsinya saja.
     * Bila menunjuk negara, tampilkan nama negara saja.
     * Jangan tambahkan awalan "Kota"/"Kabupaten" dari kolom `type` — `name` sudah membawanya.
     */
    private function locationName($region): string
    {
        if (! $region) {
            return '';
        }
        if (! empty($region->name)) {
            $parent = ! empty($region->parent_id) ? Region::find($region->parent_id) : null;
            if ($parent && ! empty($parent->name) && $parent->name !== 'Indonesia') {
                return $region->name.', '.$parent->name;
            }
            return $region->name;
        }
        // Fallback model GitHub lama (city/province/country).
        return $region->city ?: ($region->province ?: ($region->country ?? ''));
    }

    private function genderLabel($gender): string
    {
        if (in_array($gender, ['L', 'Male', 'male'], true)) {
            return 'Male';
        }
        if (in_array($gender, ['P', 'Female', 'female'], true)) {
            return 'Female';
        }
        return ''; // 'Other' / kosong: view hanya punya filter Male/Female
    }

    /** ER di DB adalah float dalam satuan persen (0,63 berarti 0,63%). Dikonfirmasi Pras 11 Des 2026. */
    private function erLabel($er): string
    {
        if ($er === null || $er === '') {
            return '';
        }
        return number_format((float) $er, 2).'%';
    }

    /** Tier dihitung dari followers dengan rumus view (4 tingkat). Kolom `tier` di DB sengaja tidak dipakai di sini. */
    private function tierLabel(int $followers): string
    {
        if ($followers < 10000) {
            return 'Nano';
        }
        if ($followers < 100000) {
            return 'Micro';
        }
        if ($followers < 1000000) {
            return 'Macro';
        }
        return 'Mega';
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
                'Owning'         => $acc->rate_owning,
                'Tag Collab'     => $acc->rate_tag_collab,
                'Live Stream'    => $acc->rate_live_stream,
                'Live Exclusive' => $acc->rate_live_exclusive,
                'Ads Boost'      => $acc->rate_boost_ads,
                // 'Carousel' TIDAK ADA di data_tiktok — sengaja tidak dimasukkan.
            ],
            'Youtube' => [
                // Dikonfirmasi Pras + GitHub main 11 Des 2026: hanya 4 kolom rate YT.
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
                // 'Ads Boost' TIDAK ADA di data_thread.
            ],
            'X' => [
                '1x Thread'       => $acc->rate_1x_thread,
                'Multiple Thread' => $acc->rate_multiple_thread,
                'Photo'           => $acc->rate_text_photo,
                'Video'           => $acc->rate_text_video,
                'Carousel'        => $acc->rate_carousel_post,
                // 'Ads Boost' TIDAK ADA di data_twitter.
                // PERHATIAN 11 Des 2026: tabel di DB live bernama `data_x`, bukan `data_twitter`
                // (model + skema repo memakai `data_twitter`). Bila kolom data_x cocok, ubah
                // `TwitterAccount::$table` menjadi 'data_x' — kalau tidak, /database error 1146.
            ],
            default => [],
        };

        // Buang yang null supaya JS tidak menampilkan "Rp NaN".
        return array_filter($map, fn ($v) => $v !== null && $v !== '');
    }
}
