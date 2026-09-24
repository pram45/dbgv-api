<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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

    /** Kategori (many-to-many, hanya relasi yang belum di-soft delete). */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(
            MasterCategory::class,
            'influencer_categories',
            'influencer_id',
            'category_id'
        )->wherePivotNull('deleted_at')->withTimestamps();
    }

    /** Akun per platform. */
    public function instagram(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(InstagramAccount::class);
    }

    public function tiktok(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TiktokAccount::class);
    }

    public function twitter(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TwitterAccount::class);
    }

    public function thread(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ThreadAccount::class);
    }

    public function youtube(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(YoutubeAccount::class);
    }

    /** Hanya influencer aktif (soft delete otomatis sudah dikecualikan). */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
