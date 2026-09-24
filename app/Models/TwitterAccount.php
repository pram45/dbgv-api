<?php

namespace App\Models;

class TwitterAccount extends PlatformAccount
{
    public const PLATFORM = 'twitter';

    public const RATE_COLUMNS = [
        'rate_1x_thread', 'rate_multiple_thread', 'rate_text_photo',
        'rate_carousel_post', 'rate_text_video',
    ];

    protected $table = 'data_twitter';

    protected $fillable = [
        'influencer_id', 'username', 'link', 'followers', 'tier', 'er', 'catatan',
        'created_by', 'updated_by', 'is_active',
        'rate_1x_thread', 'rate_multiple_thread', 'rate_text_photo',
        'rate_carousel_post', 'rate_text_video',
    ];
}
