<?php

namespace Packages\Nfc\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NfcCardDesign extends Model
{
    protected $fillable = [
        'nfc_card_id', 'template_slug', 'primary_color', 'secondary_color',
        'gradient_start', 'gradient_end', 'gradient_angle', 'text_color',
        'muted_text_color', 'page_background', 'button_color', 'icon_color',
        'border_color', 'surface_color', 'background_image', 'corner_radius',
        'shadow_strength', 'logo_size', 'logo_position', 'show_profile',
        'show_phone', 'show_company', 'show_job_title', 'show_nfc_badge',
        'show_pattern', 'theme_mode',
    ];

    protected $casts = [
        'gradient_angle' => 'integer',
        'corner_radius' => 'integer',
        'shadow_strength' => 'integer',
        'logo_size' => 'integer',
        'show_profile' => 'boolean',
        'show_phone' => 'boolean',
        'show_company' => 'boolean',
        'show_job_title' => 'boolean',
        'show_nfc_badge' => 'boolean',
        'show_pattern' => 'boolean',
    ];

    public function card(): BelongsTo
    {
        return $this->belongsTo(NfcCard::class, 'nfc_card_id');
    }

    /**
     * @return array<string, mixed>
     */
    public function toPreview(): array
    {
        return $this->only([
            'template_slug', 'primary_color', 'secondary_color', 'gradient_start',
            'gradient_end', 'gradient_angle', 'text_color', 'muted_text_color',
            'page_background', 'button_color', 'icon_color', 'border_color',
            'surface_color', 'background_image', 'corner_radius', 'shadow_strength',
            'logo_size', 'logo_position', 'show_profile', 'show_phone', 'show_company',
            'show_job_title', 'show_nfc_badge', 'show_pattern', 'theme_mode',
        ]);
    }
}
