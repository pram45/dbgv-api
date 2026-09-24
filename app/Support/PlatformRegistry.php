<?php

namespace App\Support;

use App\Models\InstagramAccount;
use App\Models\PlatformAccount;
use App\Models\ThreadAccount;
use App\Models\TiktokAccount;
use App\Models\TwitterAccount;
use App\Models\YoutubeAccount;

/**
 * Satu titik konfigurasi untuk 5 platform.
 * Menambah platform baru = tambah 1 entri di sini + 1 model + 1 tabel.
 */
class PlatformRegistry
{
    /** @var array<string, class-string<PlatformAccount>> */
    private const MAP = [
        'instagram' => InstagramAccount::class,
        'tiktok'    => TiktokAccount::class,
        'twitter'   => TwitterAccount::class,
        'thread'    => ThreadAccount::class,
        'youtube'   => YoutubeAccount::class,
    ];

    public static function keys(): array
    {
        return array_keys(self::MAP);
    }

    public static function exists(string $platform): bool
    {
        return isset(self::MAP[$platform]);
    }

    /** @return class-string<PlatformAccount> */
    public static function model(string $platform): string
    {
        if (! self::exists($platform)) {
            throw new \InvalidArgumentException("Platform tidak dikenal: {$platform}");
        }

        return self::MAP[$platform];
    }

    /** Semua kolom rate yang sah untuk platform ini. */
    public static function rateColumns(string $platform): array
    {
        return self::model($platform)::RATE_COLUMNS;
    }
}
