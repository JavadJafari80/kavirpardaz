<?php

namespace Packages\Marketing\Models;
use App\Models\User;

use Packages\Customers\Models\Customer;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketerCustomerActivity extends Model
{
    public const TYPE_PHONE = 'phone_call';

    public const TYPE_IN_PERSON = 'in_person';

    public const TYPE_ONLINE = 'online_meeting';

    public const TYPE_QUOTE = 'quote_sent';

    public const TYPE_FOLLOW_UP = 'follow_up';

    public const TYPE_OTHER = 'other';

    public const TYPES = [
        self::TYPE_PHONE => 'تماس تلفنی',
        self::TYPE_IN_PERSON => 'جلسه حضوری',
        self::TYPE_ONLINE => 'جلسه آنلاین',
        self::TYPE_QUOTE => 'ارسال پیشنهاد قیمت',
        self::TYPE_FOLLOW_UP => 'پیگیری',
        self::TYPE_OTHER => 'سایر',
    ];

    protected $fillable = [
        'customer_id',
        'negotiation_id',
        'marketer_user_id',
        'type',
        'activity_date',
        'description',
        'created_by',
    ];

    protected $casts = [
        'activity_date' => 'date',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function negotiation(): BelongsTo
    {
        return $this->belongsTo(MarketerNegotiation::class, 'negotiation_id');
    }

    public function marketer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marketer_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
