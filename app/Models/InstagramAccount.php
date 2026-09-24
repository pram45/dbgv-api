<?php

namespace App\Models;

class InstagramAccount extends PlatformAccount
{
    public const PLATFORM = 'instagram';

    public const RATE_COLUMNS = [
        'rate_reels', 'rate_feed', 'rate_carousel_post', 'rate_ig_story',
        'rate_tag_collaboration', 'rate_boost_ads', 'rate_owning',
    ];

    protected $table = 'data_instagram';

    protected $fillable = [
        'influencer_id', 'username', 'link', 'followers', 'tier', 'er', 'catatan',
        'created_by', 'updated_by', 'is_active',
        'rate_reels', 'rate_feed', 'rate_carousel_post', 'rate_ig_story',
        'rate_tag_collaboration', 'rate_boost_ads', 'rate_owning',
    ];
}
