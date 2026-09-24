<?php

namespace App\Models;

class ThreadAccount extends PlatformAccount
{
    public const PLATFORM = 'thread';

    public const RATE_COLUMNS = [
        'rate_1x_thread', 'rate_multiple_thread', 'rate_photo_post',
        'rate_video_post', 'rate_carousel_post',
    ];

    protected $table = 'data_thread';

    protected $fillable = [
        'influencer_id', 'username', 'link', 'followers', 'tier', 'er', 'catatan',
        'created_by', 'updated_by', 'is_active',
        'rate_1x_thread', 'rate_multiple_thread', 'rate_photo_post',
        'rate_video_post', 'rate_carousel_post',
    ];
}
