<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Imports the existing catalogue (220 products, 41 categories) captured from
 * the old store, with images in database/seeders/images/{old_id}.webp.
 */
class CatalogSeeder extends Seeder
{
    /** Categories shown in the main menu; the rest stay reachable but hidden from the menu. */
    private const MENU = [1, 2, 4, 5, 10, 6, 14, 42];

    public function run(): void
    {
        $data = json_decode(file_get_contents(__DIR__.'/catalog.json'), true);
        $disk = Storage::disk('public');

        $categoryOf = [];
        $hot = [];
        $catModels = [];
        foreach ($data['categories'] as $i => $c) {
            $cat = Category::updateOrCreate(['slug' => Str::slug($c['name'])], [
                'name' => $c['name'],
                'sort_order' => ($k = array_search($c['id'], self::MENU)) !== false ? $k : 100 + $i,
                'show_in_menu' => in_array($c['id'], self::MENU) || $c['id'] === 3,
                'is_active' => true,
            ]);
            $catModels[$c['id']] = $cat;
            foreach ($c['product_ids'] as $pid) {
                if ($c['id'] === 3) {
                    $hot[$pid] = true;

                    continue;
                }
                // Prefer the most specific (smallest) category a product appears in.
                if (! isset($categoryOf[$pid]) || count($c['product_ids']) < $categoryOf[$pid][1]) {
                    $categoryOf[$pid] = [$c['id'], count($c['product_ids'])];
                }
            }
        }

        $newest = collect($data['products'])->pluck('id')->sortDesc()->take(12)->all();

        foreach ($data['products'] as $p) {
            $image = null;
            $src = __DIR__."/images/{$p['id']}.webp";
            if (is_file($src)) {
                $image = "products/{$p['id']}.webp";
                $disk->put($image, file_get_contents($src));
            }
            $catId = $categoryOf[$p['id']][0] ?? ($hot[$p['id']] ?? false ? 3 : null);
            $free = (bool) preg_match('/(ফ্রি|ফ্রী|free)\s*(ডেলিভারি|delivari|delivery)/iu', $p['name']);

            Product::updateOrCreate(['sku' => 'QS-'.$p['id']], [
                'name' => $p['name'],
                'slug' => $p['slug'] ?: null,
                'category_id' => $catId ? $catModels[$catId]->id : null,
                'price' => $p['price'],
                'old_price' => $p['old_price'],
                'description' => $p['description'],
                'image' => $image,
                'is_active' => true,
                'is_featured' => in_array($p['id'], $newest),
                'is_hot_deal' => isset($hot[$p['id']]),
                'free_delivery' => $free,
                'sort_order' => 10000 - $p['id'],
            ]);
        }

        $this->catBedLandingPage();
    }

    /**
     * Demo of the bundle + landing-page model: the old store listed the cat bed three
     * times (1 pc / 2 pcs / 3 pcs). Here it is one product with three offers.
     */
    private function catBedLandingPage(): void
    {
        $bed = Product::where('sku', 'QS-372')->first();
        if (! $bed) {
            return;
        }
        Product::whereIn('sku', ['QS-373', 'QS-374'])->update(['is_active' => false]);

        $bed->update([
            'name' => 'Cozy Warm Sleeping Bag for Cats',
            'slug' => 'cozy-warm-sleeping-bag-for-cats',
            'short_description' => 'নরম, উষ্ণ ও আরামদায়ক — শীতে আপনার পোষা বিড়ালের জন্য পারফেক্ট বিছানা।',
            'is_featured' => true,
            'lp_enabled' => true,
            'lp_headline' => 'Cozy Warm Sleeping Bag for Cats',
            'lp_subheadline' => 'শীতে আপনার আদরের বিড়ালকে রাখুন উষ্ণ ও আরামে। নরম কাপড়, ঘন তুলার ফিলিং আর সহজে ধোয়া যায় এমন ডিজাইন।',
            'lp_bullets' => [
                'নরম ও আরামদায়ক কটন ফেব্রিক',
                'শীতে উষ্ণ রাখে, গরমে আরামদায়ক',
                'মেশিনে বা হাতে সহজে ধোয়া যায়',
                'ছোট ও মাঝারি সাইজের বিড়ালের জন্য উপযুক্ত',
            ],
            'lp_features' => [
                ['icon' => 'bi-heart-fill', 'title' => 'অত্যন্ত আরামদায়ক', 'text' => 'নরম ফেব্রিক ও ঘন ফিলিং — আপনার বিড়াল ঘুমাবে নিশ্চিন্তে।'],
                ['icon' => 'bi-snow', 'title' => 'শীতে উষ্ণ রাখে', 'text' => 'ঠান্ডা মেঝে থেকে আলাদা রাখে, শরীরের তাপ ধরে রাখে।'],
                ['icon' => 'bi-droplet-half', 'title' => 'সহজে পরিষ্কার', 'text' => 'হাতে বা মেশিনে ধুয়ে ফেলা যায়, দ্রুত শুকায়।'],
                ['icon' => 'bi-palette-fill', 'title' => 'সুন্দর ডিজাইন', 'text' => 'বিভিন্ন রঙ ও প্রিন্ট — ঘরের সৌন্দর্যও বাড়ায়।'],
            ],
            'lp_specs' => [
                ['label' => 'ধরন', 'value' => 'স্লিপিং ব্যাগ / ক্যাট বেড'],
                ['label' => 'ম্যাটেরিয়াল', 'value' => 'সফট কটন + প্লাশ'],
                ['label' => 'উপযুক্ত', 'value' => 'ছোট ও মাঝারি বিড়াল'],
                ['label' => 'রং', 'value' => 'বিভিন্ন প্রিন্ট (স্টক অনুযায়ী)'],
                ['label' => 'ওয়াশেবল', 'value' => 'হ্যাঁ'],
            ],
            'lp_faqs' => [
                ['q' => 'ডেলিভারি কত দিনে পাব?', 'a' => 'ঢাকার ভিতরে ১–২ দিন, ঢাকার বাইরে ২–৪ দিন।'],
                ['q' => 'টাকা কখন দিতে হবে?', 'a' => 'পণ্য হাতে পেয়ে, দেখে তারপর টাকা দিন (ক্যাশ অন ডেলিভারি)।'],
                ['q' => 'পছন্দ না হলে কী করব?', 'a' => '৭ দিনের মধ্যে সহজ রিটার্ন/এক্সচেঞ্জ সুবিধা আছে।'],
            ],
        ]);

        $bed->offers()->delete();
        $bed->offers()->createMany([
            ['label' => '১ পিস', 'quantity' => 1, 'price' => 490, 'old_price' => 550, 'sort_order' => 0, 'is_default' => true],
            ['label' => '২ পিস (ফ্রি ডেলিভারি)', 'quantity' => 2, 'price' => 890, 'old_price' => 1100, 'free_delivery' => true, 'badge' => 'জনপ্রিয়', 'sort_order' => 1],
            ['label' => '৩ পিস (ফ্রি ডেলিভারি)', 'quantity' => 3, 'price' => 1250, 'old_price' => 1650, 'free_delivery' => true, 'badge' => 'সেরা সাশ্রয়', 'sort_order' => 2],
        ]);
    }
}
