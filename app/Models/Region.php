<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Region extends Model
{
    protected $table = 'region';
    protected $fillable = ['city', 'province', 'country'];

    public function influencers(): HasMany
    {
        return $this->hasMany(Influencer::class);
    }
}
