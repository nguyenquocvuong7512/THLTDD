<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryLock extends Model
{
    use HasFactory;

    protected $table = 'inventory_locks';
    public $timestamps = false;

    protected $fillable = [
        'book_id',
        'user_id',
        'lock_type',
        'locked_quantity',
        'idempotency_key',
        'status',
        'expires_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'locked_quantity' => 'integer',
            'expires_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class, 'book_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
