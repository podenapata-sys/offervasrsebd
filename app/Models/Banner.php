<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function getImageUrlAttribute(): string
    {
        return Product::url($this->image);
    }

    public function getMobileImageUrlAttribute(): string
    {
        return Product::url($this->mobile_image ?: $this->image);
    }
}
