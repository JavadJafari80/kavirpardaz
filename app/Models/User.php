<?php

namespace App\Models;

use Packages\Customers\Models\Customer;
use Packages\Customers\Models\Lead;
use Packages\Marketing\Models\MarketerOrder;
use Packages\Marketing\Models\MarketerProfile;
use Packages\Sales\Models\Order;

use App\Casts\CompatibleEncrypted;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'last_name',
        'email',
        'password',
        'gender',
        'phone',
        'company_name',
        'national_id',
        'city',
        'birthdate',
        'address',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'birthdate' => 'date',
        'national_id' => CompatibleEncrypted::class,
    ];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_role', 'user_id', 'role_id');
    }

    public function wallet()
    {
        return $this->hasOne(Wallet::class);
    }

    public function notifications()
    {
        return $this->hasMany(UserNotification::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class)->orderByDesc('id');
    }

    public function assignedLeads(): HasMany
    {
        return $this->hasMany(Lead::class, 'assigned_user_id');
    }

    public function assignedCustomers(): HasMany
    {
        return $this->hasMany(Customer::class, 'assigned_user_id');
    }

    public function assignedOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'assigned_user_id');
    }

    public function hasRole(string $roleName): bool
    {
        return $this->roles()->where('role_name', $roleName)->exists();
    }

    public function isAdmin(): bool
    {
        return $this->roles()->whereIn('role_type', ['admin', 'support'])->exists();
    }

    public function isMarketer(): bool
    {
        return $this->roles()->where('role_type', 'marketer')->exists()
            || $this->marketerProfile()->exists();
    }

    public function marketerProfile()
    {
        return $this->hasOne(MarketerProfile::class);
    }

    public function marketerCustomers(): HasMany
    {
        return $this->hasMany(Customer::class, 'marketer_user_id');
    }

    public function marketerOrders(): HasMany
    {
        return $this->hasMany(MarketerOrder::class, 'marketer_user_id');
    }

    public function getAllRoles()
    {
        return $this->roles;
    }

    public function unreadNotifications()
    {
        return $this->notifications()->where('is_read', false);
    }

    public function canAccessAdminPath(string $path): bool
    {
        return \App\Services\AdminAccessService::userCanAccessPath($this, $path);
    }

    public function sendPasswordResetNotification($token): void
    {
        \App\Mail\PasswordResetMail::send(['token' => $token]);
    }

    public function sendEmailVerificationNotification(): void
    {
        \App\Mail\VerificationEmail::send($this);
    }
}
