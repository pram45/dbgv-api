<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Influencer extends Model
{
    use SoftDeletes;

    protected $table = 'influencers';

    protected $fillable = [
        'input_date', 'nama', 'tanggal_lahir', 'gender', 'region_id',
        'cp_nama', 'cp_no_hp', 'catatan_tambahan', 'sumber_data',
        'created_by', 'updated_by', 'is_active',
    ];

    protected $casts = [
        'input_date'    => 'date',
        'tanggal_lahir' => 'date',
        'is_active'     => 'boolean',
    ];

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    /** Kategori lintas platform (many-to-many, hanya relasi yang belum di-soft delete). */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(
            MasterCategory::class,
            'influencer_categories',
            'influencer_id',
            'category_id'
        )->withPivot('platform')->wherePivotNull('deleted_at')->withTimestamps();
    }

    /** Kategori khusus satu platform (instagram|tiktok|youtube|thread|x). */
    public function categoriesForPlatform(string $platform): BelongsToMany
    {
        return $this->categories()->wherePivot('platform', $platform);
    }

    /** Akun per platform. */
    public function instagram(): HasMany
    {
        return $this->hasMany(InstagramAccount::class);
    }

    public function tiktok(): HasMany
    {
        return $this->hasMany(TiktokAccount::class);
    }

    public function x(): HasMany
    {
        return $this->hasMany(TwitterAccount::class);
    }

    /** Alias relasi lama ke tabel data_x. */
    public function twitter(): HasMany
    {
        return $this->x();
    }

    public function thread(): HasMany
    {
        return $this->hasMany(ThreadAccount::class);
    }

    public function youtube(): HasMany
    {
        return $this->hasMany(YoutubeAccount::class);
    }

    /** Hanya influencer aktif (soft delete otomatis sudah dikecualikan). */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
