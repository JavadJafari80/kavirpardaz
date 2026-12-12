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
            return null;
        }

        $path = ltrim($this->logo_path, '/');

        if (str_starts_with($path, 'img/') || str_starts_with($path, 'build/')) {
            return asset($path);
        }

        return asset('storage/'.$path);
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
