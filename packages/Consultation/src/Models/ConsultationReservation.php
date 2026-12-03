<?php

namespace Packages\Consultation\Models;

use Packages\Customers\Models\Customer;
use Packages\Sales\Models\Order;
use Illuminate\Database\Eloquent\Model;

/**
 * رزرو جلسه مشاوره — چرخه عمر مستقل از وضعیت پرداخت سفارش.
 */
class ConsultationReservation extends Model
{
    public const STATUS_PENDING_PAYMENT = 'pending_payment';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_NO_SHOW = 'no_show';

    public const STATUS_REFUNDED = 'refunded';

    public const STATUS_EXPIRED = 'expired';

    public const STATUSES = [
        self::STATUS_PENDING_PAYMENT => 'در انتظار پرداخت',
        self::STATUS_CONFIRMED => 'قطعی‌شده',
        self::STATUS_IN_PROGRESS => 'در حال برگزاری',
        self::STATUS_COMPLETED => 'برگزارشده',
        self::STATUS_CANCELLED => 'لغوشده',
        self::STATUS_NO_SHOW => 'عدم حضور',
        self::STATUS_REFUNDED => 'بازپرداخت شده',
        self::STATUS_EXPIRED => 'منقضی (پرداخت نشده)',
    ];

    /** گذارهای مجاز وضعیت */
    public const TRANSITIONS = [
        self::STATUS_PENDING_PAYMENT => [self::STATUS_CONFIRMED, self::STATUS_EXPIRED, self::STATUS_CANCELLED],
        self::STATUS_CONFIRMED => [self::STATUS_IN_PROGRESS, self::STATUS_COMPLETED, self::STATUS_CANCELLED, self::STATUS_NO_SHOW, self::STATUS_REFUNDED],
        self::STATUS_IN_PROGRESS => [self::STATUS_COMPLETED, self::STATUS_CANCELLED, self::STATUS_NO_SHOW],
        self::STATUS_COMPLETED => [self::STATUS_REFUNDED],
        self::STATUS_NO_SHOW => [self::STATUS_REFUNDED],
        self::STATUS_CANCELLED => [self::STATUS_REFUNDED],
    ];

    /** وضعیت‌هایی که بازه زمانی را اشغال می‌کنند */
    public const OCCUPYING = [
        self::STATUS_PENDING_PAYMENT,
        self::STATUS_CONFIRMED,
        self::STATUS_IN_PROGRESS,
    ];

    public const SOURCE_WEBSITE = 'website';

    public const SOURCE_ADMIN = 'admin';

    protected $fillable = [
        'reservation_number',
        'consultant_id',
        'customer_id',
        'first_name',
        'last_name',
        'mobile',
        'company_name',
        'business_type',
        'city',
        'job_title',
        'email',
        'customer_note',
        'meeting_type_id',
        'duration_minutes',
        'starts_at',
        'ends_at',
        'timezone',
        'amount_base',
        'amount_surcharge',
        'amount_discount',
        'amount_total',
        'pricing_snapshot',
        'status',
        'order_id',
        'payment_deadline_at',
        'paid_at',
        'meeting_link',
        'admin_note',
        'result_note',
        'source',
        'user_id',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'payment_deadline_at' => 'datetime',
        'paid_at' => 'datetime',
        'pricing_snapshot' => 'array',
        'duration_minutes' => 'integer',
        'amount_base' => 'integer',
        'amount_surcharge' => 'integer',
        'amount_discount' => 'integer',
        'amount_total' => 'integer',
    ];

    // ---------- Relations ----------

    public function meetingType()
    {
        return $this->belongsTo(ConsultationMeetingType::class, 'meeting_type_id');
    }

    public function topics()
    {
        return $this->hasMany(ConsultationReservationTopic::class, 'reservation_id')->orderBy('sort');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function consultant()
    {
        return $this->belongsTo(ConsultationConsultant::class);
    }

    public function statusHistories()
    {
        return $this->hasMany(ConsultationStatusHistory::class, 'reservation_id')->orderByDesc('id');
    }

    public function notificationLogs()
    {
        return $this->hasMany(ConsultationNotificationLog::class, 'reservation_id')->orderByDesc('id');
    }

    // ---------- Helpers ----------

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function canTransitionTo(string $newStatus): bool
    {
        return in_array($newStatus, self::TRANSITIONS[$this->status] ?? [], true);
    }

    public function isOccupying(): bool
    {
        return in_array($this->status, self::OCCUPYING, true);
    }

    /**
     * رزرو موقتی که مهلت پرداختش گذشته است
     */
    public function isPaymentExpired(): bool
    {
        return $this->status === self::STATUS_PENDING_PAYMENT
            && $this->payment_deadline_at !== null
            && $this->payment_deadline_at->isPast();
    }

    /**
     * این رزرو سفارش پرداخت فعال دارد؟
     */
    public function hasPayableOrder(): bool
    {
        return $this->order_id
            && $this->order
            && $this->order->payment_status !== Order::PAYMENT_PAID
            && in_array($this->order->status, [Order::STATUS_PENDING_PAYMENT, Order::STATUS_PAYMENT_PROCESSING], true);
    }
}
