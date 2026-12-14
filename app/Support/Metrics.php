<?php

namespace App\Support;

/**
 * Definisi tier pengikut (selaras dengan tabel master `tiers` di MySQL).
 * Nilai `tier_id` pada tabel `data_*` dihitung otomatis oleh trigger MySQL.
 */
class Metrics
{
    /**
     * Daftar nama tier dari yang terbesar; konsisten dengan tabel `tiers`.
     * Dipakai juga untuk memvalidasi nilai filter ?tier= pada query string.
     */
    public const TIERS = ['Mega', 'Macro', 'Micro', 'Nano'];

    /**
     * Tier influencer dari jumlah followers (mengikuti rentang tabel `tiers`).
     */
    public static function tierFromFollowers(int|string|null $followers): ?string
    {
        if ($followers === null || $followers === '') {
            return null;
        }

        $f = (int) $followers;
        if ($f <= 0) {
            return null;
        }

        return match (true) {
            $f >= 1_000_000 => 'Mega',
            $f >= 100_000   => 'Macro',
            $f >= 10_000    => 'Micro',
            default         => 'Nano',
        };
    }
}
