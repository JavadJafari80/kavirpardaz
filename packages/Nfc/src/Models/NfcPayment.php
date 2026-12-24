<?php

namespace Packages\Nfc\Models;

use App\Contracts\GatewayPayable;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NfcPayment extends Model implements GatewayPayable
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_SUCCESS = 'success';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_GATEWAY_ERROR = 'gateway_error';

    public const STATUS_AWAITING = 'awaiting_verification';

    public const STATUSES = [
        self::STATUS_PENDING => 'در انتظار پرداخت',
        self::STATUS_SUCCESS => 'پرداخت موفق',
        self::STATUS_FAILED => 'پرداخت ناموفق',
        self::STATUS_CANCELLED => 'انصراف از پرداخت',
        self::STATUS_GATEWAY_ERROR => 'خطای ارتباط با درگاه',
        self::STATUS_AWAITING => 'در انتظار تأیید',
    ];

    protected $fillable = [
        'transaction_reference', 'receipt_token', 'receipt_code', 'nfc_card_id',
        'payment_source', 'card_code', 'card_name', 'owner_name', 'owner_user_id',
        'payer_name', 'payer_mobile', 'amount', 'currency', 'source_currency',
        'gateway_amount', 'description', 'gateway', 'gateway_transaction_id',
        'ref_id', 'tracking_code', 'status', 'failure_reason', 'verify_response',
        'payer_sms_status', 'owner_sms_status', 'admin_sms_status',
        'paid_at', 'verified_at',
    ];

    protected $casts = [
        'amount' => 'integer',
        'gateway_amount' => 'integer',
        'verify_response' => 'array',
        'paid_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    public function card(): BelongsTo
    {
        return $this->belongsTo(NfcCard::class, 'nfc_card_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(NfcNotification::class);
    }

    public function isSuccessful(): bool
    {
        return $this->status === self::STATUS_SUCCESS;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function smsStatusLabel(?string $status): string
    {
        return match ($status) {
            'pending' => 'در انتظار',
            'queued' => 'در صف',
            'sent' => 'ارسال شد',
            'failed' => 'ناموفق',
            'skipped' => 'ارسال نشد',
            default => $status ?: '—',
        };
    }

    public function gatewayTransactionReference(): string
    {
        return (string) $this->transaction_reference;
    }

    public function gatewayAmount(): string
    {
        return (string) $this->amount;
    }

    public function gatewayName(): ?string
    {
        return $this->gateway;
    }

    public function gatewayReturnKey(): int|string
    {
        return $this->transaction_reference;
    }

    public function getRouteKeyName(): string
    {
        return 'transaction_reference';
    }
}
