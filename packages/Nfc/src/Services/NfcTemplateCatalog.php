<?php

namespace Packages\Nfc\Services;

class NfcTemplateCatalog
{
    /**
     * @return list<array{slug: string, name: string, name_en: string, design: array<string, mixed>}>
     */
    public static function all(): array
    {
        return [
            [
                'slug' => 'modern-green',
                'name' => 'سبز مدرن',
                'name_en' => 'Modern Green',
                'design' => self::design('#076E57', '#042530', '#0E9A74', '#04382C', '#FFFFFF', '#D7EFE6', '#F3F7F5', '#076E57', 'dark'),
            ],
            [
                'slug' => 'luxury-black',
                'name' => 'مشکی لوکس',
                'name_en' => 'Luxury Black',
                'design' => self::design('#C6A15B', '#111111', '#2A2A2A', '#0B0B0B', '#F7F1E4', '#C9BBA3', '#F6F4F0', '#1A1A1A', 'dark'),
            ],
            [
                'slug' => 'bank-blue',
                'name' => 'آبی بانکی',
                'name_en' => 'Bank Blue',
                'design' => self::design('#1D4E89', '#0B1F3A', '#2F6FB2', '#0B1F3A', '#FFFFFF', '#D6E4F5', '#F4F7FB', '#1D4E89', 'dark'),
            ],
            [
                'slug' => 'minimal-white',
                'name' => 'سفید مینیمال',
                'name_en' => 'Minimal White',
                'design' => self::design('#076E57', '#1C2421', '#FFFFFF', '#EEF3F0', '#14201C', '#5E6B66', '#F7F8F7', '#076E57', 'light'),
            ],
            [
                'slug' => 'corporate-navy',
                'name' => 'سرمه‌ای سازمانی',
                'name_en' => 'Corporate Navy',
                'design' => self::design('#1B3A4B', '#0E2430', '#24556C', '#0E2430', '#FFFFFF', '#D5E2E8', '#F3F6F8', '#1B3A4B', 'dark'),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function designFor(string $slug): array
    {
        foreach (self::all() as $template) {
            if ($template['slug'] === $slug) {
                return $template['design'];
            }
        }

        return self::all()[0]['design'];
    }

    /**
     * @return array<string, mixed>
     */
    private static function design(
        string $primary,
        string $secondary,
        string $start,
        string $end,
        string $text,
        string $muted,
        string $page,
        string $button,
        string $mode
    ): array {
        return [
            'primary_color' => $primary,
            'secondary_color' => $secondary,
            'gradient_start' => $start,
            'gradient_end' => $end,
            'gradient_angle' => 145,
            'text_color' => $text,
            'muted_text_color' => $muted,
            'page_background' => $page,
            'button_color' => $button,
            'icon_color' => $primary,
            'border_color' => '#E4EEE9',
            'surface_color' => '#FFFFFF',
            'corner_radius' => 28,
            'shadow_strength' => 2,
            'logo_size' => 42,
            'logo_position' => 'right',
            'show_profile' => false,
            'show_phone' => true,
            'show_company' => true,
            'show_job_title' => true,
            'show_nfc_badge' => true,
            'show_pattern' => true,
            'theme_mode' => $mode,
        ];
    }
}
