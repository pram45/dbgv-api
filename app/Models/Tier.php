<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tier extends Model
{
    protected $table = 'tiers';

    protected $fillable = [
        'code', 'name', 'min_followers', 'max_followers', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'min_followers' => 'integer',
        'max_followers' => 'integer',
        'sort_order'    => 'integer',
        'is_active'     => 'boolean',
    ];
}
