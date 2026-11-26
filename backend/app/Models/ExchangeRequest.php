<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExchangeRequest extends Model
{
    use HasFactory;

    protected $table = 'exchange_requests';

    protected $fillable = [
        'exchange_code',
        'requester_id',
        'receiver_id',
        'offered_book_id',
        'requested_book_id',
        'cash_difference',
        'status',
        'requester_confirmed',
        'receiver_confirmed',
        'match_score',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'cash_difference' => 'decimal:2',
            'requester_confirmed' => 'boolean',
            'receiver_confirmed' => 'boolean',
            'match_score' => 'decimal:2',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    public function offeredBook(): BelongsTo
    {
        return $this->belongsTo(Book::class, 'offered_book_id');
    }

    public function requestedBook(): BelongsTo
    {
        return $this->belongsTo(Book::class, 'requested_book_id');
    }
}
