<?php

namespace App\Models;

class YoutubeAccount extends PlatformAccount
{
    public const PLATFORM = 'youtube';

    public const RATE_COLUMNS = [
        'rate_video_long', 'rate_video_shorts', 'rate_community_tab', 'rate_live_stream',
    ];

    protected $table = 'data_youtube';

    protected $fillable = [
        'influencer_id', 'username', 'link', 'followers', 'tier', 'er', 'catatan',
        'created_by', 'updated_by', 'is_active',
        'rate_video_long', 'rate_video_shorts', 'rate_community_tab', 'rate_live_stream',
    ];
}
