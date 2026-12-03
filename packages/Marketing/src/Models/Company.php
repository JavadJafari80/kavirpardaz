<?php

namespace Packages\Marketing\Models;

use App\Services\Security\SensitiveIdentity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'company_national_id',
        'company_national_id_hash',
        'registration_code',
        'economic_code',
        'economic_code_hash',
        'address',
        'postal_code',
        'phone',
        'email',
    ];

    protected $hidden = [
        'company_national_id_hash',
        'economic_code_hash',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $company) {
            $company->company_national_id = SensitiveIdentity::normalizeDigits($company->company_national_id);
            $company->economic_code = SensitiveIdentity::normalizeDigits($company->economic_code);
            $company->company_national_id_hash = SensitiveIdentity::hash($company->company_national_id);
            $company->economic_code_hash = SensitiveIdentity::hash($company->economic_code);
        });
    }

    public function negotiations(): BelongsToMany
    {
        return $this->belongsToMany(
            MarketerNegotiation::class,
            'marketer_negotiation_company',
            'company_id',
            'negotiation_id'
        )->withTimestamps();
    }

    public function marketerOrders(): HasMany
    {
        return $this->hasMany(MarketerOrder::class);
    }

    public function maskedNationalId(): ?string
    {
        return SensitiveIdentity::mask($this->company_national_id);
    }
}
