<?php

namespace App\Http\Controllers;

use App\Models\Influencer;
use App\Models\InstagramAccount;
use App\Models\ThreadAccount;
use App\Models\TiktokAccount;
use App\Models\TwitterAccount;
use App\Models\YoutubeAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Halaman Dashboard / Overview (tampilan Blade GridVoice) dengan data nyata dari DB dbgv.
 *
 * Menggantikan view dashboard.index GridVoice yang isinya placeholder dan diisi JS mock
 * (gridvoice-dashboard-mock.js + pages/overview.js — kedua file itu TIDAK ada di dbgv-api).
 * Semua angka dihitung di server; tidak ada JavaScript yang dibutuhkan di halaman ini.
 *
 * Kartu 3 dan 4 aslinya soal Project ('Project Aktif', 'Total Nilai Project') — dbgv TIDAK
 * punya tabel project, jadi diganti metrik nyata: 'Total Akun' dan 'ER Rata-rata'.
 */
class DashboardController extends Controller
{
    private const PLATFORMS = [
        'Instagram' => InstagramAccount::class,
        'TikTok'    => TiktokAccount::class,
        'Youtube'   => YoutubeAccount::class,
        'Threads'   => ThreadAccount::class,
        'X'         => TwitterAccount::class,
    ];

    public function index(): View
    {
        $totalTalent = Influencer::where('is_active', true)->count();

        $platformCounts = [];
        $totalAccounts = 0;
        $erSum = 0.0;
        $erCount = 0;

        foreach (self::PLATFORMS as $label => $model) {
            // getTable() dipakai supaya ikut perbaikan lokal TwitterAccount (tabel 'data_x').
            $table = (new $model)->getTable();

            $count = DB::table($table)->where('is_active', true)->count();
            $platformCounts[$label] = $count;
            $totalAccounts += $count;

            $er = DB::table($table)->where('is_active', true)->whereNotNull('er')
                ->selectRaw('SUM(er) as s, COUNT(er) as c')->first();
            if ($er && $er->c) {
                $erSum += (float) $er->s;
                $erCount += (int) $er->c;
            }
        }

        arsort($platformCounts);
        $platformActive = count(array_filter($platformCounts, fn ($c) => $c > 0));
        $avgEr = $erCount > 0 ? $erSum / $erCount : null;

        // Tren 12 bulan terakhir berdasarkan input_date (fallback created_at bila kosong).
        $months = [];
        $now = now();
        for ($i = 11; $i >= 0; $i--) {
            $months[$now->copy()->subMonths($i)->format('Y-m')] = 0;
        }
        $growth = Influencer::where('is_active', true)
            ->selectRaw("DATE_FORMAT(COALESCE(input_date, DATE(created_at)), '%Y-%m') as m, COUNT(*) as c")
            ->groupBy('m')
            ->orderBy('m', 'desc')
            ->limit(12)
            ->pluck('c', 'm');
        foreach ($growth as $m => $c) {
            if (array_key_exists($m, $months)) {
                $months[$m] = (int) $c;
            }
        }
        $growthMax = max($months) ?: 1;

        // Talent terbaru: 10 influencer terakhir + akunnya yang followers-nya paling besar.
        $relMap = [
            'Instagram' => 'instagram',
            'TikTok'    => 'tiktok',
            'Youtube'   => 'youtube',
            'Threads'   => 'thread',
            'X'         => 'twitter',
        ];
        $latest = Influencer::with(['categories.parent', 'instagram', 'tiktok', 'youtube', 'thread', 'twitter'])
            ->where('is_active', true)
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(function ($inf) use ($relMap) {
                $top = null;
                $topLabel = '';
                foreach ($relMap as $label => $rel) {
                    foreach ($inf->{$rel} as $acc) {
                        if (! $acc->is_active) {
                            continue;
                        }
                        if (! $top || $acc->followers > $top->followers) {
                            $top = $acc;
                            $topLabel = $label;
                        }
                    }
                }
                $cat = $inf->categories->first();

                return [
                    'name'      => $inf->nama,
                    'platform'  => $topLabel,
                    'category'  => $cat ? ($cat->parent?->name ?? $cat->name) : '',
                    'followers' => $top ? (int) $top->followers : 0,
                ];
            });

        return view('dashboard.index', [
            'totalTalent'    => $totalTalent,
            'platformActive' => $platformActive,
            'totalAccounts'  => $totalAccounts,
            'avgEr'          => $avgEr,
            'platformCounts' => $platformCounts,
            'months'         => $months,
            'growthMax'      => $growthMax,
            'latest'         => $latest,
        ]);
    }
}
