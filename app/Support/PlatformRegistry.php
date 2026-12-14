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
 * Tabel `data_twitter` sudah berganti menjadi `data_x` (key kanonik: `x`,
 * dengan alias `twitter` untuk kompatibilitas URL lama).
 */
class PlatformRegistry
{
    /** @var array<string, class-string<PlatformAccount>> */
    private const MAP = [
        'instagram' => InstagramAccount::class,
        'tiktok'    => TiktokAccount::class,
        'x'         => TwitterAccount::class,
        'thread'    => ThreadAccount::class,
        'youtube'   => YoutubeAccount::class,
    ];

    /** Alias nama platform lama -> kanonik DB. */
    private const ALIASES = [
        'twitter' => 'x',
    ];

    public static function canonical(string $platform): string
    {
        return self::ALIASES[$platform] ?? $platform;
    }

    public static function keys(): array
    {
        return array_keys(self::MAP);
    }

    /** Semua key yang diterima pada validasi/routing (termasuk alias `twitter`). */
    public static function routeKeys(): array
    {
        return array_merge(array_keys(self::MAP), array_keys(self::ALIASES));
    }

    public static function exists(string $platform): bool
    {
        return isset(self::MAP[self::canonical($platform)]);
    }

    /** @return class-string<PlatformAccount> */
    public static function model(string $platform): string
    {
        $key = self::canonical($platform);

        if (! isset(self::MAP[$key])) {
            throw new \InvalidArgumentException("Platform tidak dikenal: {$platform}");
        }

        return self::MAP[$key];
    }

    /** Semua kolom rate yang sah untuk platform ini. */
    public static function rateColumns(string $platform): array
    {
        return self::model($platform)::RATE_COLUMNS;
    }
}
