<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shop extends Model
{
    use HasFactory;

    protected $table = 'shops';

    protected $fillable = [
        'seller_id',
        'shop_name',
        'description',
        'pickup_address',
        'image_url',
        'approval_status',
        'approved_by',
        'rating_avg',
    ];

    protected function casts(): array
    {
        return [
            'rating_avg' => 'decimal:2',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function books(): HasMany
    {
        return $this->hasMany(Book::class, 'shop_id');
    }
}
