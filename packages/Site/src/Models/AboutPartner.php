<?php

namespace Packages\Site\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AboutPartner extends Model
{
    protected $fillable = [
        'name', 'logo_path', 'website_url', 'description', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    public function logoUrl(): ?string
    {
        if (! $this->logo_path) {
            return $this->fallbackLogoUrl();
        }

        $path = ltrim($this->logo_path, '/');

        if (str_starts_with($path, 'img/') || str_starts_with($path, 'build/')) {
            return asset($path);
        }

        return asset('storage/'.$path);
    }

    private function fallbackLogoUrl(): ?string
    {
        $haystack = mb_strtolower((string) $this->name);
        $file = match (true) {
            str_contains($haystack, 'سپیدار') || str_contains($haystack, 'sepidar') => 'img/partners/sepidar.png',
            str_contains($haystack, 'دشت') || str_contains($haystack, 'dasht') => 'img/partners/dasht.png',
            str_contains($haystack, 'راهکاران') || str_contains($haystack, 'rahkaran') => 'img/partners/rahkaran.png',
            str_contains($haystack, 'کویر تایر') || str_contains($haystack, 'kavir') => 'img/partners/kavir-tire.png',
            str_contains($haystack, 'همکاران سیستم') || str_contains($haystack, 'systemgroup') => 'img/partners/systemgroup.png',
            str_contains($haystack, 'آموت') || str_contains($haystack, 'amoot') => 'img/partners/sina-amoot.png',
            str_contains($haystack, 'آرال') || str_contains($haystack, 'aral') => 'img/partners/aralsu.png',
            str_contains($haystack, 'ولیمه') => 'img/partners/valimeh.svg',
            str_contains($haystack, 'طلوع') => 'img/partners/tolou-asia.svg',
            str_contains($haystack, 'شیبانی') => 'img/partners/sheibani.svg',
            default => null,
        };

        return $file && is_file(public_path($file)) ? asset($file) : null;
    }

    public function tone(): string
    {
        $haystack = mb_strtolower(($this->name ?? '').' '.($this->logo_path ?? ''));

        return match (true) {
            str_contains($haystack, 'دشت') || str_contains($haystack, 'dasht') => 'dasht',
            str_contains($haystack, 'راهکاران') || str_contains($haystack, 'rahkaran') => 'rahkaran',
            str_contains($haystack, 'سپیدار') || str_contains($haystack, 'sepidar') => 'sepidar',
            str_contains($haystack, 'کویر') || str_contains($haystack, 'kavir') => 'kavir',
            str_contains($haystack, 'آرال') || str_contains($haystack, 'aral') => 'aral',
            default => 'system',
        };
    }
}
