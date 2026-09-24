<?php

namespace App\Support;

/**
 * Perhitungan nilai turunan yang tidak boleh diinput user langsung.
 */
class Metrics
{
    /**
     * Daftar tier dari yang terbesar; konsisten dengan tierFromFollowers().
     * Dipakai juga untuk memvalidasi nilai filter ?tier= pada query string.
     */
    public const TIERS = ['Mega', 'Macro', 'Mid-tier', 'Micro', 'Nano'];

    /**
     * Tier influencer dari jumlah followers.
     * Ambang mengikuti praktik umum industri KOL Indonesia.
     */
    public static function tierFromFollowers(int|string|null $followers): string
    {
        $f = (int) $followers;

        return match (true) {
            $f >= 1_000_000 => 'Mega',
            $f >= 500_000   => 'Macro',
            $f >= 100_000   => 'Mid-tier',
            $f >= 10_000    => 'Micro',
            default         => 'Nano',
        };
    }
}
