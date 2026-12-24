<?php

namespace Packages\Nfc\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class NfcCard extends Model
{
    protected $fillable = [
        'code', 'slug', 'admin_title', 'first_name', 'last_name', 'display_name',
        'job_title', 'company_name', 'profile_image', 'logo_path', 'short_bio',
        'mobile', 'phone', 'extension', 'email', 'address', 'website', 'whatsapp',
        'telegram', 'instagram', 'bale', 'eitaa', 'location_url', 'latitude', 'longitude', 'extra_info',
        'user_id', 'owner_mobile', 'is_active', 'expires_at', 'internal_notes',
        'created_by', 'updated_by', 'template_id', 'payment_enabled',
        'payment_settings', 'sms_settings', 'visits_count', 'last_visited_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'payment_enabled' => 'boolean',
        'payment_settings' => 'array',
        'sms_settings' => 'array',
        'expires_at' => 'datetime',
        'last_visited_at' => 'datetime',
        'visits_count' => 'integer',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function design(): HasOne
    {
        return $this->hasOne(NfcCardDesign::class);
    }

    public function actions(): HasMany
    {
        return $this->hasMany(NfcCardAction::class)->orderBy('sort_order');
    }

    public function visits(): HasMany
    {
        return $this->hasMany(NfcCardVisit::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(NfcCardEvent::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(NfcPayment::class);
    }

    public function slugHistories(): HasMany
    {
        return $this->hasMany(NfcCardSlugHistory::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(NfcCardTemplate::class, 'template_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function fullName(): string
    {
        $display = trim((string) $this->display_name);

        return $display !== '' ? $display : trim($this->first_name.' '.$this->last_name);
    }

    public function isPubliclyVisible(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return $this->expires_at === null || $this->expires_at->isFuture();
    }

    public function publicUrl(?string $source = null): string
    {
        $url = route('nfc.card', ['slug' => $this->slug]);

        return $source ? $url.'?src='.$source : $url;
    }

    public function paymentSetting(string $key, mixed $default = null): mixed
    {
        return data_get($this->payment_settings ?? [], $key, $default);
    }

    public function smsSetting(string $key, mixed $default = null): mixed
    {
        return data_get($this->sms_settings ?? [], $key, $default);
    }
}
