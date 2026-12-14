<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Basis untuk 5 tabel data akun platform (data_instagram, data_tiktok, data_x, data_thread, data_youtube).
 * Strukturnya hampir identik; yang berbeda hanya daftar kolom rate.
 * `tier_id` diisi otomatis oleh trigger MySQL dari rentang `tiers` berdasarkan `followers`.
 */
abstract class PlatformAccount extends Model
{
    /** Nama platform untuk keperluan API & validasi. */
    public const PLATFORM = '';

    /** Kolom rate yang boleh diisi untuk platform ini. */
    public const RATE_COLUMNS = [];

    protected $fillable = [
        'influencer_id', 'username', 'link', 'followers', 'er', 'catatan',
        'created_by', 'updated_by', 'is_active',
    ];

    protected $casts = [
        'followers' => 'integer',
        'tier_id'   => 'integer',
        'er'        => 'float',
        'is_active' => 'boolean',
    ];

    /** Kolom umum + kolom rate khusus platform ini. */
    public static function fillableColumns(): array
    {
        return array_merge((new static)->getFillable(), static::RATE_COLUMNS);
    }

    public function influencer(): BelongsTo
    {
        return $this->belongsTo(Influencer::class);
    }

    public function tier(): BelongsTo
    {
        return $this->belongsTo(Tier::class, 'tier_id');
    }
}
