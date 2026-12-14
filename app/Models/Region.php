<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Wilayah hierarkis: country > province > kota/kabupaten.
 * parent_id NULL = level country. Nama kota/kabupaten sudah berprefiks
 * 'Kota X' / 'Kabupaten X', jadi jangan ditambah prefiks dari type.
 */
class Region extends Model
{
    protected $table = 'region';

    protected $fillable = ['parent_id', 'name', 'type'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Region::class, 'parent_id');
    }

    public function influencers(): HasMany
    {
        return $this->hasMany(Influencer::class);
    }
}
