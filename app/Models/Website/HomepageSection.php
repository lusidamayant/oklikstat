<?php

namespace App\Models\Website;

class HomepageSection extends WebsiteRecord
{
    protected $fillable = ['section', 'search_title', 'search_placeholder', 'section_label', 'share_image_path'];
}
