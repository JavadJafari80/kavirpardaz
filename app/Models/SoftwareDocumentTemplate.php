<?php

namespace App\Models;

use App\Support\SoftwareDocuments\DefaultTemplateSettings;
use App\Support\SoftwareDocuments\SoftwareDocumentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SoftwareDocumentTemplate extends Model
{
    protected $fillable = [
        'type',
        'version',
        'settings',
        'is_published',
    ];

    protected $casts = [
        'version' => 'integer',
        'settings' => 'array',
        'is_published' => 'boolean',
    ];

    public function revisions(): HasMany
    {
        return $this->hasMany(SoftwareDocumentTemplateRevision::class, 'template_id')->orderByDesc('version');
    }

    public static function ensureDefaults(): void
    {
        foreach ([SoftwareDocumentType::PROFORMA, SoftwareDocumentType::INVOICE] as $type) {
            static::query()->firstOrCreate(
                ['type' => $type],
                [
                    'version' => 1,
                    'settings' => DefaultTemplateSettings::for($type),
                    'is_published' => true,
                ]
            );
        }
    }

    public static function forType(string $type): self
    {
        static::ensureDefaults();

        return static::query()->where('type', $type)->firstOrFail();
    }

    public function settingsMerged(): array
    {
        return array_replace_recursive(
            DefaultTemplateSettings::for($this->type),
            $this->settings ?? []
        );
    }
}
