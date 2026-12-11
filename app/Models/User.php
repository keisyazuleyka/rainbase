<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ADMIN = 'admin';
    public const STAFF = 'staff';
    public const CUSTOMER = 'customer';

    protected $guarded = ['role'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool { return $this->role === self::ADMIN; }
    public function isStaff(): bool { return $this->role === self::STAFF; }
    public function isCustomer(): bool { return $this->role === self::CUSTOMER; }
    public function isOperator(): bool { return in_array($this->role, [self::ADMIN, self::STAFF], true); }

    public function bookings(): HasMany { return $this->hasMany(Booking::class); }
    public function appNotifications(): HasMany { return $this->hasMany(AppNotification::class); }

    public function homeRoute(): string
    {
        return match ($this->role) {
            self::ADMIN => route('admin.dashboard'),
            self::STAFF => route('staff.dashboard'),
            default => route('account.dashboard'),
        };
    }
}
