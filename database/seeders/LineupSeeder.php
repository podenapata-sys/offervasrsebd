<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * The live line-up: only these products are shown in the store.
 * Everything else imported from the old site stays in the admin, hidden.
 */
class LineupSeeder extends Seeder
{
    public const LIVE_SKUS = ['QS-372', 'QS-363', 'OV-GLOVES'];

    /** Copy an image shipped in database/seeders/images to the public disk. */
    private function image(string $file, string $to): string
    {
        Storage::disk('public')->put($to, file_get_contents(database_path('seeders/images/'.$file)));

        return $to;
    }

    public function run(): void
    {
        Product::whereNotIn('sku', self::LIVE_SKUS)->update(['is_active' => false, 'is_featured' => false, 'is_hot_deal' => false]);

        $faqs = [
            ['q' => 'ডেলিভারি কত দিনে পাব?', 'a' => 'ঢাকার ভিতরে ১–২ দিন, ঢাকার বাইরে ২–৪ দিন।'],
            ['q' => 'টাকা কখন দিতে হবে?', 'a' => 'পণ্য হাতে পেয়ে, দেখে তারপর টাকা দিন (ক্যাশ অন ডেলিভারি)।'],
            ['q' => 'পছন্দ না হলে কী করব?', 'a' => '৭ দিনের মধ্যে সহজ রিটার্ন/এক্সচেঞ্জ সুবিধা আছে।'],
        ];

        // 1. Cat sleeping bag (keeps its landing content from CatalogSeeder)
        $bag = Product::where('sku', 'QS-372')->first();
        if ($bag) {
            $bag->forceFill([
                'price' => 390, 'old_price' => 690,
                'is_active' => true, 'is_featured' => true, 'is_hot_deal' => true, 'sort_order' => 30,
                'image' => $this->image('catbag-all-v3.webp', 'products/catbag-all-v3.webp'),
                'lp_cover' => $this->image('catbag-bg.webp', 'covers/catbag-bg.webp'),
                'lp_cover_mobile' => $this->image('catbag-bg-m.webp', 'covers/catbag-bg-m.webp'),
                'lp_cover_float' => $this->image('catbag-cats.webp', 'covers/catbag-cats.webp'),
                'lp_cover_float_mobile' => $this->image('catbag-cats-m.webp', 'covers/catbag-cats-m.webp'),
                'lp_cover_text' => true,
                'lp_spec_image' => $this->image('catbag-specs.webp', 'specs/catbag-specs.webp'),
                'gallery' => [
                    $this->image('catbag-pink-v3.webp', 'products/catbag-pink-v3.webp'),
                    $this->image('catbag-cyan-v3.webp', 'products/catbag-cyan-v3.webp'),
                    $this->image('catbag-yellow-v4.webp', 'products/catbag-yellow-v4.webp'),
                ],
                'colors' => [
                    ['name' => 'পিংক', 'hex' => '#ff7eb6', 'image' => 'products/catbag-pink-v3.webp'],
                    ['name' => 'সায়ান', 'hex' => '#22c4f0', 'image' => 'products/catbag-cyan-v3.webp'],
                    ['name' => 'হলুদ', 'hex' => '#ffd43b', 'image' => 'products/catbag-yellow-v4.webp'],
                ],
            ])->save();
            $this->syncOffers($bag, [
                ['label' => '১ পিস', 'quantity' => 1, 'price' => 390, 'old_price' => 690, 'free_delivery' => false, 'is_default' => true, 'sort_order' => 1],
                ['label' => '২ পিস', 'quantity' => 2, 'price' => 750, 'old_price' => 1380, 'free_delivery' => true, 'badge' => 'জনপ্রিয়', 'sort_order' => 2],
                ['label' => '৩ পিস', 'quantity' => 3, 'price' => 1100, 'old_price' => 2070, 'free_delivery' => true, 'sort_order' => 3],
                ['label' => '৪ পিস', 'quantity' => 4, 'price' => 1450, 'old_price' => 2760, 'free_delivery' => true, 'badge' => 'সেরা সাশ্রয়', 'sort_order' => 4],
            ]);
        }

        // 2. 3-in-1 winter hood
        $hood = Product::where('sku', 'QS-363')->first();
        if ($hood) {
            $hood->forceFill([
                'name' => '3-in-1 Winter Hood (মাস্ক + হুড + স্কার্ফ)',
                'slug' => '3-in-1-winter-hood',
                'price' => 290,
                'old_price' => 590,
                'image' => $this->image('hood-black-front-v3.webp', 'products/hood-black-front-v3.webp'),
                'lp_spec_image' => $this->image('hood-specs.webp', 'specs/hood-specs.webp'),
                'lp_cover' => $this->image('hood-cover-v2.webp', 'covers/hood-cover-v2.webp'),
                'lp_cover_mobile' => $this->image('hood-cover-m.webp', 'covers/hood-cover-m.webp'),
                'lp_cover_text' => false,
                'gallery' => [
                    $this->image('hood-black-girl-v3.webp', 'products/hood-black-girl-v3.webp'),
                    $this->image('hood-black-side-v3.webp', 'products/hood-black-side-v3.webp'),
                    $this->image('hood-black-flat-v3.webp', 'products/hood-black-flat-v3.webp'),
                ],
                'colors' => [
                    ['name' => 'কালো', 'hex' => '#1b1f24', 'image' => 'products/hood-black-front-v3.webp'],
                ],
                'short_description' => 'মাস্ক, হুড আর স্কার্ফ – তিনটি একসাথে। শীত ও বাতাস থেকে মাথা, কান, মুখ ও ঘাড়ের সম্পূর্ণ সুরক্ষা।',
                'is_active' => true, 'is_featured' => true, 'is_hot_deal' => true, 'free_delivery' => false, 'sort_order' => 20,
                'lp_enabled' => true,
                'lp_headline' => '3-in-1 Winter Hood',
                'lp_subheadline' => 'মাস্ক + হুড + স্কার্ফ – সব একসাথে। শীতের ঠান্ডা বাতাসে মাথা, কান, মুখ ও ঘাড় থাকবে সম্পূর্ণ উষ্ণ। বাইক চালানো, সকালে হাঁটা বা অফিস যাতায়াতে পারফেক্ট।',
                'lp_bullets' => ['ডাবল লেয়ার ফ্লিস লাইনিং – ভেতরে নরম ও উষ্ণ', 'মাস্ক ডিজাইন – নাক ও মুখ ঢেকে রাখে', 'বাতাস প্রতিরোধী, হালকা পানি প্রতিরোধী', 'অ্যাডজাস্টেবল ড্রস্ট্রিং – সবার মাথায় ফিট'],
                'lp_features' => [
                    ['icon' => 'bi-snow', 'title' => 'শীত থেকে পুরো সুরক্ষা', 'text' => 'মাথা, কান, মুখ আর ঘাড় – একটাতেই সব ঢাকা।'],
                    ['icon' => 'bi-wind', 'title' => 'বাতাস প্রতিরোধী', 'text' => 'বাইকে বা খোলা জায়গায় ঠান্ডা বাতাস ঢুকতে দেয় না।'],
                    ['icon' => 'bi-thermometer-half', 'title' => 'উষ্ণতা ধরে রাখে', 'text' => 'ঘন ফ্লিস আস্তরণ শরীরের তাপ ধরে রাখে।'],
                    ['icon' => 'bi-person-check-fill', 'title' => 'নারী-পুরুষ সবার জন্য', 'text' => 'ইউনিসেক্স ডিজাইন, ফ্রি সাইজ, স্টাইলিশ লুক।'],
                ],
                'lp_specs' => [
                    ['label' => 'ধরন', 'value' => '৩-ইন-১ হুড (মাস্ক + হুড + স্কার্ফ)'],
                    ['label' => 'লাইনিং', 'value' => 'ডাবল লেয়ার ফ্লিস'],
                    ['label' => 'সাইজ', 'value' => 'ফ্রি সাইজ (অ্যাডজাস্টেবল)'],
                    ['label' => 'উপযুক্ত', 'value' => 'নারী ও পুরুষ'],
                    ['label' => 'ব্যবহার', 'value' => 'বাইক, হাঁটা, ভ্রমণ, অফিস'],
                ],
                'lp_faqs' => $faqs,
            ])->save();
            $this->syncOffers($hood, [
                ['label' => '১ পিস', 'quantity' => 1, 'price' => 290, 'old_price' => 590, 'free_delivery' => false, 'is_default' => true, 'sort_order' => 1],
                ['label' => '২ পিস', 'quantity' => 2, 'price' => 550, 'old_price' => 1180, 'free_delivery' => true, 'badge' => 'জনপ্রিয়', 'sort_order' => 2],
                ['label' => '৩ পিস', 'quantity' => 3, 'price' => 800, 'old_price' => 1770, 'free_delivery' => true, 'sort_order' => 3],
                ['label' => '৪ পিস', 'quantity' => 4, 'price' => 1050, 'old_price' => 2360, 'free_delivery' => true, 'badge' => 'সেরা সাশ্রয়', 'sort_order' => 4],
            ]);
        }

        // 3. Winter hand gloves – hidden until its price is set in the admin.
        $gloves = Product::firstOrNew(['sku' => 'OV-GLOVES']);
        if (! $gloves->exists) {
            $gloves->forceFill([
                'category_id' => $hood?->category_id,
                'name' => 'Winter Hand Gloves',
                'slug' => 'winter-hand-gloves',
                'price' => 0,
                'old_price' => 0,
                'short_description' => 'শীতে হাত রাখুন উষ্ণ ও নিরাপদ। নরম আস্তরণ, ভালো গ্রিপ – বাইক চালানো ও দৈনন্দিন ব্যবহারে উপযোগী।',
                'is_active' => false, 'is_featured' => true, 'is_hot_deal' => true, 'sort_order' => 10,
                'lp_enabled' => true,
                'lp_headline' => 'Winter Hand Gloves',
                'lp_subheadline' => 'শীতের সকালে বাইক চালানো বা বাইরে কাজ – হাত থাকবে উষ্ণ, আঙুল থাকবে সচল। নরম আস্তরণ আর মজবুত গ্রিপ।',
                'lp_bullets' => ['ভেতরে নরম উষ্ণ আস্তরণ', 'বাতাস প্রতিরোধী বাইরের লেয়ার', 'ভালো গ্রিপ – বাইক চালাতে সুবিধা', 'ফ্রি সাইজ, নারী-পুরুষ সবার জন্য'],
                'lp_features' => [
                    ['icon' => 'bi-snow', 'title' => 'হাত রাখে উষ্ণ', 'text' => 'নরম আস্তরণ ঠান্ডা ঢুকতে দেয় না।'],
                    ['icon' => 'bi-wind', 'title' => 'বাতাস প্রতিরোধী', 'text' => 'বাইকে ঠান্ডা বাতাসেও আরাম।'],
                    ['icon' => 'bi-hand-index-thumb-fill', 'title' => 'মজবুত গ্রিপ', 'text' => 'হ্যান্ডেল ও জিনিস শক্ত করে ধরতে সুবিধা।'],
                    ['icon' => 'bi-person-check-fill', 'title' => 'সবার জন্য', 'text' => 'ফ্রি সাইজ, নারী ও পুরুষ উভয়ের জন্য।'],
                ],
                'lp_specs' => [
                    ['label' => 'ধরন', 'value' => 'উইন্টার হ্যান্ড গ্লাভস'],
                    ['label' => 'সাইজ', 'value' => 'ফ্রি সাইজ'],
                    ['label' => 'উপযুক্ত', 'value' => 'নারী ও পুরুষ'],
                    ['label' => 'ব্যবহার', 'value' => 'বাইক, হাঁটা, দৈনন্দিন'],
                ],
                'lp_faqs' => $faqs,
            ])->save();
        }

        // Gloves: no photos until the owner sends real ones. The store shows the branded placeholder instead.
        Product::where('sku', 'OV-GLOVES')->update(['image' => null, 'gallery' => null]);

        // Home banner: the owner's hero image only.
        Banner::query()->update(['is_active' => false]);
        $this->image('hero-main.webp', 'banners/hero-main.webp');
        Banner::updateOrCreate(['image' => 'banners/hero-main.webp'], ['title' => 'একটার বেশি অর্ডারে ফ্রি ডেলিভারি', 'mobile_image' => null, 'link' => '/products', 'is_active' => true, 'sort_order' => 1]);
    }

    /**
     * Update bundles in place (matched by piece count) so their ids never change:
     * the website and the order script both refer to bundles by id.
     */
    private function syncOffers(Product $product, array $rows): void
    {
        $keep = [];
        foreach ($rows as $row) {
            $offer = $product->offers()->updateOrCreate(['quantity' => $row['quantity']], $row + ['badge' => null]);
            $keep[] = $offer->id;
        }
        $product->offers()->whereNotIn('id', $keep)->delete();
    }
}
