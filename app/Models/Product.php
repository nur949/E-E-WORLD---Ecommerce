<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'colors' => 'array',
        'sizes' => 'array',
        'features' => 'array',
        'specifications' => 'array',
        'is_featured' => 'boolean',
        'is_new' => 'boolean',
        'is_limited' => 'boolean',
        'is_active' => 'boolean',
        'rating_avg' => 'float',
    ];

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews()
    {
        return $this->hasMany(Review::class)->where('is_approved', true)->latest();
    }

    public function refreshRating(): void
    {
        $q = $this->reviews()->where('is_approved', true);
        $this->forceFill([
            'reviews_count' => $q->count(),
            'rating_avg' => round((float) $q->avg('rating'), 2),
        ])->saveQuietly();
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /**
     * Keyword search: every word must match the name, SKU, colours, description
     * or collection name. Results that start with the phrase rank first.
     */
    public function scopeSearch(Builder $q, string $term): Builder
    {
        $term = trim(preg_replace('/\s+/', ' ', $term));
        // Generic words ("black cap", "trucker hat") should not narrow the results.
        $stop = ['cap', 'caps', 'hat', 'hats', 'the', 'and', 'for', 'a'];
        $words = array_values(array_filter(explode(' ', mb_strtolower($term)), fn ($w) => $w !== '' && ! in_array($w, $stop, true)));
        $words = array_slice($words ?: array_filter(explode(' ', mb_strtolower($term))), 0, 6);
        foreach ($words as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $q->where(fn ($w) => $w->where('name', 'like', $like)
                ->orWhere('sku', 'like', $like)
                // JSON columns use a binary collation on MariaDB, so compare in lower case.
                ->orWhereRaw('LOWER(CAST(colors AS CHAR)) LIKE ?', [$like])
                ->orWhere('short_description', 'like', $like)
                ->orWhereHas('category', fn ($c) => $c->where('name', 'like', $like)));
        }
        if ($term !== '') {
            $q->orderByRaw('CASE WHEN name LIKE ? THEN 0 WHEN name LIKE ? THEN 1 ELSE 2 END', [addcslashes($term, '%_\\').'%', '%'.addcslashes($term, '%_\\').'%']);
        }
        return $q;
    }

    /** Price the customer pays right now. */
    public function getFinalPriceAttribute(): float
    {
        return $this->on_sale ? (float) $this->sale_price : (float) $this->price;
    }

    public function getOnSaleAttribute(): bool
    {
        return $this->sale_price !== null && (float) $this->sale_price > 0 && (float) $this->sale_price < (float) $this->price;
    }

    public function getDiscountPercentAttribute(): int
    {
        return $this->on_sale ? (int) round(100 - ($this->sale_price / $this->price * 100)) : 0;
    }

    public function getInStockAttribute(): bool
    {
        return $this->stock > 0;
    }

    /** Main image followed by gallery images. */
    public function getAllImagesAttribute(): array
    {
        return collect([$this->image])->merge($this->images->pluck('image'))->filter()->unique()->values()->all();
    }

    /**
     * Colour list entries may be "Name" or "Name|#hex". Returns [['name' => , 'hex' => ]].
     */
    public function getColorOptionsAttribute(): array
    {
        return collect($this->colors ?? [])->map(function ($c) {
            [$name, $hex] = array_pad(array_map('trim', explode('|', $c, 2)), 2, null);
            return ['name' => $name, 'hex' => $hex ?: color_hex($name)];
        })->filter(fn ($c) => $c['name'] !== '')->values()->all();
    }
}
