<?php

namespace Packages\Marketing\Models;
use App\Models\User;

use App\Casts\CompatibleEncrypted;
use App\Services\Security\SensitiveIdentity;
use App\Support\IranIdentityValidator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MarketerProfile extends Model
{
    use SoftDeletes;

    /** @deprecated Use workflow statuses; kept for backward-compatible checks. */
    public const STATUS_PENDING = 'pending';

    public const STATUS_REGISTERED = 'registered';

    public const STATUS_GENERAL_CONTRACT_PENDING = 'general_contract_pending';

    public const STATUS_AWAITING_CONTACT = 'awaiting_contact';

    public const STATUS_NEGOTIATING = 'negotiating';

    public const STATUS_FINAL_CONTRACT_PENDING = 'final_contract_pending';

    public const STATUS_MANAGER_APPROVAL_PENDING = 'manager_approval_pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUSES = [
        self::STATUS_REGISTERED => 'ثبت‌نام‌شده',
        self::STATUS_GENERAL_CONTRACT_PENDING => 'در انتظار تکمیل/پذیرش قرارداد عمومی',
        self::STATUS_AWAITING_CONTACT => 'در انتظار تماس کارشناس',
        self::STATUS_NEGOTIATING => 'در حال مذاکره نرخ',
        self::STATUS_FINAL_CONTRACT_PENDING => 'در انتظار پذیرش قرارداد نهایی',
        self::STATUS_MANAGER_APPROVAL_PENDING => 'در انتظار تأیید نهایی مدیر',
        self::STATUS_APPROVED => 'فعال',
        self::STATUS_REJECTED => 'ردشده',
        self::STATUS_CANCELLED => 'لغوشده',
        self::STATUS_SUSPENDED => 'تعلیق‌شده',
        self::STATUS_PENDING => 'در انتظار تأیید (قدیمی)',
    ];

    public const PRE_ACTIVATION_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_REGISTERED,
        self::STATUS_GENERAL_CONTRACT_PENDING,
        self::STATUS_AWAITING_CONTACT,
        self::STATUS_NEGOTIATING,
        self::STATUS_FINAL_CONTRACT_PENDING,
        self::STATUS_MANAGER_APPROVAL_PENDING,
    ];

    protected $fillable = [
        'user_id',
        'status',
        'national_id',
        'national_id_hash',
        'father_name',
        'city',
        'address',
        'marketing_experience',
        'terms_accepted',
        'terms_accepted_at',
        'profile_completed_at',
        'general_contract_accepted_at',
        'final_contract_accepted_at',
        'iban',
        'iban_ownership_confirmed',
        'iban_ownership_confirmed_at',
        'bank_account_holder',
        'bank_name',
        'status_reason',
        'reviewed_by',
        'reviewed_at',
        'assigned_agent_id',
        'last_follow_up_at',
        'follow_up_notes',
        'commission_debt',
    ];

    protected $casts = [
        'national_id' => CompatibleEncrypted::class,
        'iban' => CompatibleEncrypted::class,
        'terms_accepted' => 'boolean',
        'terms_accepted_at' => 'datetime',
        'profile_completed_at' => 'datetime',
        'general_contract_accepted_at' => 'datetime',
        'final_contract_accepted_at' => 'datetime',
        'iban_ownership_confirmed' => 'boolean',
        'iban_ownership_confirmed_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'last_follow_up_at' => 'datetime',
        'commission_debt' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saving(function (MarketerProfile $profile) {
            // Cast returns plaintext; normalize + blind-index before re-encrypt on set.
            $nationalId = IranIdentityValidator::normalizeNationalId($profile->national_id)
                ?? SensitiveIdentity::normalizeDigits($profile->national_id);
            $profile->national_id = $nationalId;
            $profile->national_id_hash = SensitiveIdentity::hash($nationalId);

            if ($profile->iban) {
                $profile->iban = IranIdentityValidator::normalizeIban($profile->iban)
                    ?? strtoupper(preg_replace('/\s+/', '', (string) $profile->iban) ?? '');
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function assignedAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_agent_id');
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(MarketerContract::class, 'marketer_profile_id');
    }

    public function applicationNotes(): HasMany
    {
        return $this->hasMany(MarketerApplicationNote::class, 'marketer_profile_id');
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function canAccessOperationalPanel(): bool
    {
        return $this->isApproved();
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function maskedNationalId(): ?string
    {
        return SensitiveIdentity::mask($this->national_id);
    }

    public function maskedIban(): ?string
    {
        $iban = $this->iban;
        if (! $iban) {
            return null;
        }
        if (strlen($iban) < 8) {
            return '****';
        }

        return substr($iban, 0, 4).str_repeat('*', max(strlen($iban) - 8, 0)).substr($iban, -4);
    }

    /**
     * @return array{complete: bool, missing: array<int, string>}
     */
    public function contractProfileCompleteness(): array
    {
        $user = $this->relationLoaded('user') ? $this->user : $this->user()->first();
        $missing = [];

        $fullName = trim(($user?->name ?? '').' '.($user?->last_name ?? ''));
        if ($fullName === '') {
            $missing[] = 'نام و نام خانوادگی';
        }
        if (! filled($this->father_name)) {
            $missing[] = 'نام پدر';
        }
        if (! IranIdentityValidator::isValidNationalId($this->national_id)) {
            $missing[] = 'شماره ملی معتبر';
        }
        if (! IranIdentityValidator::isValidMobile($user?->phone)) {
            $missing[] = 'شماره موبایل معتبر';
        }
        if (! filled($this->address)) {
            $missing[] = 'نشانی محل سکونت';
        }
        if (! IranIdentityValidator::isValidIban($this->iban)) {
            $missing[] = 'شماره شبا معتبر';
        }
        if (! $this->iban_ownership_confirmed) {
            $missing[] = 'تأیید تعلق شبا به بازاریاب';
        }

        return [
            'complete' => $missing === [],
            'missing' => $missing,
        ];
    }

    public function isContractProfileComplete(): bool
    {
        return $this->contractProfileCompleteness()['complete'];
    }
}
