<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    protected $guarded = [];

    public const DEFAULTS = [
        'site_name' => 'Offer Verse BD',
        'tagline' => 'Smart Deals • Better Choices',
        'announcement' => '🛍️ Offer Verse BD – সেরা পণ্য, সেরা দাম! ✅ হাতে পেয়ে টাকা দিন | 🚀 দ্রুত ডেলিভারি | 🔄 সহজ রিটার্ন',
        'phone' => '01632932249',
        'phone_2' => '',
        'whatsapp' => '8801632932249',
        'email' => 'info@offerversebd.com',
        'address' => 'Dhaka, Bangladesh',
        'hours' => 'শনি-বৃহস্পতি: সকাল ৯টা - রাত ৯টা',
        'facebook_url' => 'https://www.facebook.com/profile.php?id=61593738059767',
        'messenger_url' => '',
        'instagram_url' => '',
        'youtube_url' => '',
        'shipping_inside_dhaka' => '70',
        'shipping_outside_dhaka' => '130',
        'free_shipping_min' => '1000',
        'free_shipping_min_qty' => '2',
        'bkash_number' => '01632932249',
        'nagad_number' => '',
        'enable_bkash' => '1',
        'enable_nagad' => '0',
        'facebook_pixel_id' => '1040461225782630,2431503200590045',
        'facebook_domain_verification' => '6lzpam5uubaghgkba5u2dn1lryh0ln',
        'gtm_id' => '',
        'footer_about' => 'বাংলাদেশের সেরা অনলাইন শপিং অভিজ্ঞতা নিশ্চিত করতে আমরা বদ্ধপরিকর। সাশ্রয়ী মূল্যে মানসম্মত পণ্য এবং দ্রুত ডেলিভারি।',
        'order_notify_email' => '',
        // Free hosting: GitHub Pages site + Google Apps Script order endpoint
        'site_url' => 'https://offerversebd.com',
        'order_api_url' => 'https://script.google.com/macros/s/AKfycbz-EoP64ui0cqp7Uwz6fFDW8tPhjaZ4nF0Z4VUcfGtkh5xKr7hlvkCUqkUfdhotjtelZg/exec',
    ];

    public static function all_values(): array
    {
        return Cache::rememberForever('settings.all', function () {
            $stored = Schema::hasTable('settings') ? static::pluck('value', 'key')->all() : [];

            return array_merge(self::DEFAULTS, array_filter($stored, fn ($v) => $v !== null));
        });
    }

    public static function get(string $key, $default = null)
    {
        return static::all_values()[$key] ?? $default;
    }

    public static function setMany(array $values): void
    {
        foreach ($values as $k => $v) {
            static::updateOrCreate(['key' => $k], ['value' => is_bool($v) ? ($v ? '1' : '0') : $v]);
        }
        Cache::forget('settings.all');
    }
}
