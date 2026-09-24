<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MasterCategory extends Model
{
    protected $table = 'master_categories';

    protected $fillable = ['parent_id', 'name', 'is_active', 'created_by', 'updated_by'];

    protected $casts = ['is_active' => 'boolean'];

    /** Subkategori milik kategori ini. */
    public function children(): HasMany
    {
        return $this->hasMany(MasterCategory::class, 'parent_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(MasterCategory::class, 'parent_id');
    }

    /** Influencer yang memakai kategori ini. */
    public function influencers(): BelongsToMany
    {
        return $this->belongsToMany(
            Influencer::class,
            'influencer_categories',
            'category_id',
            'influencer_id'
        )->wherePivotNull('deleted_at');
    }

    /** Kategori ini adalah main category (tingkat 1). */
    public function isRoot(): bool
    {
        return $this->parent_id === null;
    }
}
