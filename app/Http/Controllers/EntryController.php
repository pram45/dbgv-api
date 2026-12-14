<?php

namespace App\Http\Controllers;

use App\Models\InstagramAccount;
use App\Models\MasterCategory;
use App\Models\Region;
use App\Models\ThreadAccount;
use App\Models\TiktokAccount;
use App\Models\TwitterAccount;
use App\Models\YoutubeAccount;
use App\Services\InfluencerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Halaman Entry Data (tampilan Blade GridVoice) — simpan talent baru ke DB dbgv.
 */
class EntryController extends Controller
{
    private const PLATFORMS = [
        'Instagram' => InstagramAccount::class,
        'TikTok'    => TiktokAccount::class,
        'Youtube'   => YoutubeAccount::class,
        'Threads'   => ThreadAccount::class,
        'X'         => TwitterAccount::class,
    ];

    /** Pemetaan label UI -> enum kolom `influencer_categories.platform`. */
    private const PLATFORM_ENUM = [
        'Instagram' => 'instagram',
        'TikTok'    => 'tiktok',
        'Youtube'   => 'youtube',
        'Threads'   => 'thread',
        'X'         => 'x',
    ];

    /** Label ratecard per platform — kolom sama dengan DatabaseController::ratecard(). */
    private const RATES = [
        'Instagram' => [
            'rate_reels'             => 'Reels',
            'rate_feed'              => 'Feed',
            'rate_carousel_post'     => 'Carousel Post',
            'rate_ig_story'          => 'IG Story',
            'rate_tag_collaboration' => 'Tag / Collaboration',
            'rate_boost_ads'         => 'Boost Ads',
            'rate_owning'            => 'Owning',
        ],
        'TikTok' => [
            'rate_video_tiktok'      => 'Video TikTok',
            'rate_video_yellow_cart' => 'Video Yellow Cart',
            'rate_carousel_post'     => 'Carousel Post',
            'rate_owning'            => 'Owning',
            'rate_tag_collab'        => 'Tag / Collab',
            'rate_live_stream'       => 'Live Stream',
            'rate_live_exclusive'    => 'Live Exclusive',
            'rate_boost_ads'         => 'Boost Ads',
        ],
        'Youtube' => [
            'rate_video_long'    => 'Long Video',
            'rate_video_shorts'  => 'Short Video',
            'rate_community_tab' => 'Community',
            'rate_live_stream'   => 'Live Streaming',
        ],
        'Threads' => [
            'rate_1x_thread'       => '1x Thread',
            'rate_multiple_thread' => 'Multiple Thread',
            'rate_photo_post'      => 'Photo Post',
            'rate_video_post'      => 'Video Post',
            'rate_carousel_post'   => 'Carousel Post',
        ],
        'X' => [
            'rate_1x_thread'       => '1x Thread',
            'rate_multiple_thread' => 'Multiple Thread',
            'rate_text_photo'      => 'Photo',
            'rate_text_video'      => 'Video',
            'rate_carousel_post'   => 'Carousel',
        ],
    ];

    public function create(): View
    {
        // Kategori daun saja (sub-kategori, atau utama tanpa anak) — syarat InfluencerService.
        $all = MasterCategory::with('parent')->where('is_active', true)->orderBy('name')->get();
        $childIds = $all->pluck('parent_id')->filter()->unique();
        $leaves = $all->reject(fn ($c) => $childIds->contains($c->id));
        $grouped = $leaves->groupBy(fn ($c) => $c->parent?->name ?? 'Kategori Utama');

        // Wilayah: parent_id NULL = negara; provinsi = anak negara; kab/kota = anak provinsi.
        $countries = Region::whereNull('parent_id')->orderBy('name')->get();
        $countryId = $countries->first()?->id;
        $provinces = $countryId
            ? Region::where('parent_id', $countryId)->orderBy('name')->get()
            : collect();
        $cities = $provinces->isNotEmpty()
            ? Region::whereIn('parent_id', $provinces->pluck('id'))->orderBy('name')->get()
            : collect();

        return view('entry.index', [
            'platforms'  => array_keys(self::PLATFORMS),
            'rates'      => self::RATES,
            'categories' => $grouped,
            'countries'  => $countries,
            'provinces'  => $provinces,
            'cities'     => $cities,
        ]);
    }

    public function store(Request $request, InfluencerService $service): RedirectResponse
    {
        $platform = $request->input('platform');
        $model = self::PLATFORMS[$platform] ?? null;

        $data = $request->validate([
            'nama'             => ['required', 'string', 'max:150'],
            'gender'           => ['nullable', 'in:L,P,Other'],
            'tanggal_lahir'    => ['nullable', 'date', 'before:today'],
            'input_date'       => ['nullable', 'date'],
            'country_id'       => ['nullable', 'integer', 'exists:region,id'],
            'province_id'      => ['nullable', 'integer', 'exists:region,id'],
            'city_id'          => ['nullable', 'integer', 'exists:region,id'],
            'kat1'             => ['required', 'integer', 'exists:master_categories,id'],
            'kat2'             => ['nullable', 'integer', 'exists:master_categories,id'],
            'cp_nama'          => ['nullable', 'string', 'max:150'],
            'cp_no_hp'         => ['nullable', 'string', 'max:50'],
            'sumber_data'      => ['nullable', 'string', 'max:100'],
            'catatan_tambahan' => ['nullable', 'string'],
            'platform'         => ['required', 'string', Rule::in(array_keys(self::PLATFORMS))],
            'username'         => ['required', 'string', 'max:100',
                $model ? Rule::unique((new $model)->getTable(), 'username') : 'string'],
            'link'             => ['nullable', 'url', 'max:500'],
            'followers'        => ['nullable', 'integer', 'min:0'],
            'er'               => ['nullable', 'numeric', 'min:0', 'max:100'],
            'rates'            => ['nullable', 'array'],
            'rates.*'          => ['nullable', 'integer', 'min:0'],
        ]);

        // Wilayah disimpan di level paling spesifik yang dipilih (kota > provinsi > negara).
        $regionId = $data['city_id'] ?? $data['province_id'] ?? $data['country_id'] ?? null;

        $categories = array_values(array_unique(array_filter([
            $data['kat1'],
            $data['kat2'] ?? null,
        ])));

        $inf = DB::transaction(function () use ($data, $regionId, $categories, $service, $request) {
            $influencer = $service->create([
                'nama'              => $data['nama'],
                'gender'            => $data['gender'] ?? null,
                'tanggal_lahir'     => $data['tanggal_lahir'] ?? null,
                'input_date'        => $data['input_date'] ?? null,
                'region_id'         => $regionId,
                'cp_nama'           => $data['cp_nama'] ?? null,
                'cp_no_hp'          => $data['cp_no_hp'] ?? null,
                'sumber_data'       => $data['sumber_data'] ?? null,
                'catatan_tambahan'  => $data['catatan_tambahan'] ?? null,
                'is_active'         => true,
                'category_platform' => self::PLATFORM_ENUM[$data['platform']],
                'categories'        => $categories,
            ], $request->user()->id);

            $model = self::PLATFORMS[$data['platform']];

            $acc = new $model([
                'influencer_id' => $influencer->id,
                'username'      => $data['username'],
                'link'          => $data['link'] ?? null,
                'followers'     => $data['followers'] ?? null,
                'er'            => $data['er'] ?? null,
                'catatan'       => null,
                'is_active'     => true,
                'created_by'    => $request->user()->id,
                'updated_by'    => $request->user()->id,
            ]);
            // tier_id diisi otomatis oleh trigger MySQL dari followers.
            foreach (self::RATES[$data['platform']] as $col => $label) {
                $acc->{$col} = $data['rates'][$col] ?? null;
            }
            $acc->save();

            return $influencer;
        });

        return redirect()->route('database.index')
            ->with('success', 'Talent '.$inf->nama.' berhasil disimpan.');
    }
}
