<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductOffer extends Model
{
    protected $guarded = [];

    protected $casts = ['free_delivery' => 'boolean', 'is_default' => 'boolean'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getSavingAttribute(): int
    {
        return $this->old_price && $this->old_price > $this->price ? $this->old_price - $this->price : 0;
    }
}
