<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Book extends Model
{
    use HasFactory;

    protected $table = 'books';

    protected $fillable = [
        'owner_id',
        'shop_id',
        'category_id',
        'title',
        'author',
        'isbn',
        'publisher',
        'publish_year',
        'book_condition',
        'condition_percent',
        'listing_type',
        'price',
        'stock_quantity',
        'reserved_quantity',
        'version',
        'description',
        'approval_status',
    ];

    protected function casts(): array
    {
        return [
            'publish_year' => 'integer',
            'condition_percent' => 'integer',
            'price' => 'decimal:2',
            'stock_quantity' => 'integer',
            'reserved_quantity' => 'integer',
            'version' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class, 'shop_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(BookImage::class, 'book_id');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(BookImage::class, 'book_id')->where('is_primary', 1);
    }

    public function getCoverUrlAttribute(): string
    {
        $img = $this->primaryImage ?? $this->images()->first();
        if ($img && $img->image_url) {
            if (str_starts_with($img->image_url, 'http://') || str_starts_with($img->image_url, 'https://')) {
                return $img->image_url;
            }
            return asset($img->image_url);
        }
        return 'https://images.unsplash.com/photo-1544947950-fa07a98d237f?auto=format&fit=crop&w=400&q=80';
    }

    public function getAvailableStockAttribute(): int
    {
        return max(0, (int)$this->stock_quantity - (int)$this->reserved_quantity);
    }
}
