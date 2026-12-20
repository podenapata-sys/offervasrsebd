<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $guarded = [];

    public const STATUSES = [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'processing' => 'Processing',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
        'returned' => 'Returned',
    ];

    public const STATUS_BN = [
        'pending' => 'অপেক্ষমাণ',
        'confirmed' => 'কনফার্মড',
        'processing' => 'প্রসেসিং',
        'shipped' => 'কুরিয়ারে পাঠানো হয়েছে',
        'delivered' => 'ডেলিভারি সম্পন্ন',
        'cancelled' => 'বাতিল',
        'returned' => 'রিটার্ন',
    ];

    public const ZONES = [
        'inside_dhaka' => 'ঢাকার ভিতরে',
        'outside_dhaka' => 'ঢাকার বাইরে',
    ];

    public const PAYMENT_METHODS = [
        'cod' => 'ক্যাশ অন ডেলিভারি',
        'bkash' => 'বিকাশ',
        'nagad' => 'নগদ',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $o) {
            if (blank($o->order_number)) {
                do {
                    $n = 'OV'.now()->format('ymd').random_int(1000, 9999);
                } while (static::where('order_number', $n)->exists());
                $o->order_number = $n;
            }
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getStatusLabelBnAttribute(): string
    {
        return self::STATUS_BN[$this->status] ?? $this->status;
    }
}
