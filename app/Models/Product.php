<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Product extends Model
{
    protected $guarded = [];

    protected $casts = [
        'gallery' => 'array',
        'colors' => 'array',
        'lp_bullets' => 'array',
        'lp_features' => 'array',
        'lp_specs' => 'array',
        'lp_faqs' => 'array',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'is_hot_deal' => 'boolean',
        'free_delivery' => 'boolean',
        'lp_enabled' => 'boolean',
        'lp_cover_text' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (Product $p) {
            if (blank($p->slug)) {
                $base = Str::slug($p->name) ?: 'product';
                $slug = $base;
                $i = 2;
                while (static::where('slug', $slug)->where('id', '!=', $p->id)->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $p->slug = $slug;
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function offers(): HasMany
    {
        return $this->hasMany(ProductOffer::class)->orderBy('sort_order');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }


    public function getDiscountAttribute(): int
    {
        return $this->old_price && $this->old_price > $this->price ? $this->old_price - $this->price : 0;
    }

    public function getInStockAttribute(): bool
    {
        return $this->stock === null || $this->stock > 0;
    }

    public function getImageUrlAttribute(): string
    {
        return static::url($this->image);
    }

    public function getGalleryUrlsAttribute(): array
    {
        $all = array_filter(array_merge([$this->image], $this->gallery ?? []));

        return array_values(array_map(fn ($i) => static::url($i), array_unique($all))) ?: [static::url(null)];
    }

    /** Offers to show on a landing page; falls back to a single "1 pc" offer. */
    public function getSellableOffersAttribute()
    {
        if ($this->offers->isNotEmpty()) {
            return $this->offers;
        }

        return collect([new ProductOffer([
            'id' => null,
            'label' => '১ পিস',
            'quantity' => 1,
            'price' => $this->price,
            'old_price' => $this->old_price,
            'free_delivery' => $this->free_delivery,
            'is_default' => true,
        ])]);
    }

    public static function url(?string $path): string
    {
        if (blank($path)) {
            return asset('images/placeholder.svg');
        }
        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }
}
