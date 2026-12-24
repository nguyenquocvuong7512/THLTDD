<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'full_name',
        'email',
        'password_hash',
        'phone',
        'avatar_url',
        'role',
        'status',
        'trust_score',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'trust_score' => 'decimal:2',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    public function shop(): HasOne
    {
        return $this->hasOne(Shop::class, 'seller_id');
    }

    public function books(): HasMany
    {
        return $this->hasMany(Book::class, 'owner_id');
    }

    public function ordersBought(): HasMany
    {
        return $this->hasMany(Order::class, 'buyer_id');
    }

    public function ordersSold(): HasMany
    {
        return $this->hasMany(Order::class, 'seller_id');
    }

    public function exchangeRequestsSent(): HasMany
    {
        return $this->hasMany(ExchangeRequest::class, 'requester_id');
    }

    public function exchangeRequestsReceived(): HasMany
    {
        return $this->hasMany(ExchangeRequest::class, 'receiver_id');
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(UserAddress::class, 'user_id');
    }
}
