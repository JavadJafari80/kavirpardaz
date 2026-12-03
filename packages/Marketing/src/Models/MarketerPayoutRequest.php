<?php

namespace Packages\Marketing\Models;
use App\Models\User;
use App\Models\WalletTransaction;

use App\Casts\CompatibleEncrypted;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MarketerPayoutRequest extends Model
{
    use SoftDeletes;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_PAID = 'paid';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING => 'در انتظار',
        self::STATUS_APPROVED => 'تأییدشده',
        self::STATUS_PAID => 'پرداخت‌شده',
        self::STATUS_REJECTED => 'ردشده',
        self::STATUS_CANCELLED => 'لغوشده',
    ];

    protected $fillable = [
        'request_number',
        'marketer_user_id',
        'amount',
        'iban',
        'account_holder',
        'description',
        'status',
        'status_reason',
        'payment_tracking_code',
        'paid_at',
        'paid_amount',
        'reviewed_by',
        'reviewed_at',
        'reserve_transaction_id',
        'release_transaction_id',
    ];

    protected $casts = [
        'iban' => CompatibleEncrypted::class,
        'amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function marketer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marketer_user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function reserveTransaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class, 'reserve_transaction_id');
    }

    public function releaseTransaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class, 'release_transaction_id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
