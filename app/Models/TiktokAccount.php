<?php

namespace App\Models;

class TiktokAccount extends PlatformAccount
{
    public const PLATFORM = 'tiktok';

    public const RATE_COLUMNS = [
        'rate_video_tiktok', 'rate_video_yellow_cart', 'rate_carousel_post',
        'rate_owning', 'rate_tag_collab', 'rate_live_stream',
        'rate_live_exclusive', 'rate_boost_ads',
    ];

    protected $table = 'data_tiktok';

    protected $fillable = [
        'influencer_id', 'username', 'link', 'followers', 'er', 'catatan',
        'created_by', 'updated_by', 'is_active',
        'rate_video_tiktok', 'rate_video_yellow_cart', 'rate_carousel_post',
        'rate_owning', 'rate_tag_collab', 'rate_live_stream',
        'rate_live_exclusive', 'rate_boost_ads',
    ];
}
