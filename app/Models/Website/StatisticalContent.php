<?php

namespace App\Models\Website;

class StatisticalContent extends WebsiteRecord
{
    protected $fillable = ['url', 'file_path', 'show_on_homepage', 'include_in_search'];

    protected function casts(): array
    {
        return ['show_on_homepage' => 'boolean', 'include_in_search' => 'boolean'];
    }
}
