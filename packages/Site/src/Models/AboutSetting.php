<?php

namespace Packages\Site\Models;

use Illuminate\Database\Eloquent\Model;

class AboutSetting extends Model
{
    protected $fillable = [
        'hero_badge', 'hero_title', 'hero_subtitle', 'hero_button_label', 'hero_button_url',
        'intro_title', 'intro_body', 'intro_image',
        'mission', 'vision',
        'show_stats',
        'show_values', 'values_title', 'values_subtitle',
        'show_partners', 'partners_title', 'partners_subtitle',
        'show_team', 'team_title', 'team_subtitle', 'team_all_label', 'team_all_url',
        'show_org_chart', 'org_chart_title',
        'show_timeline', 'timeline_title', 'timeline_subtitle',
        'show_cta', 'cta_title', 'cta_body', 'cta_button_label', 'cta_button_url', 'cta_image',
        'meta_title', 'meta_description',
    ];

    protected $casts = [
        'show_stats' => 'boolean',
        'show_values' => 'boolean',
        'show_partners' => 'boolean',
        'show_team' => 'boolean',
        'show_org_chart' => 'boolean',
        'show_timeline' => 'boolean',
        'show_cta' => 'boolean',
    ];

    public function introImageUrl(): ?string
    {
        if (! $this->intro_image) {
            return null;
        }

        return asset('storage/'.ltrim($this->intro_image, '/'));
    }

    public function ctaImageUrl(): ?string
    {
        if (! $this->cta_image) {
            return null;
        }

        return asset('storage/'.ltrim($this->cta_image, '/'));
    }
}
