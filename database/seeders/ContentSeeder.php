<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Page;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $disk = Storage::disk('public');

        foreach (['banner-1', 'banner-2'] as $i => $name) {
            $path = "banners/{$name}.webp";
            $disk->put($path, file_get_contents(__DIR__."/images/{$name}.webp"));
            Banner::updateOrCreate(['image' => $path], [
                'title' => $i === 0 ? 'Mega Sale – up to 80% off' : 'Winter deals – free delivery',
                'link' => $i === 0 ? '/products' : '/hot-deals',
                'sort_order' => $i,
                'is_active' => true,
            ]);
        }

        $pages = [
            'about-us' => ['আমাদের সম্পর্কে', <<<'HTML'
<p><strong>Offer Verse BD</strong> – Smart Deals, Better Choices.</p>
<p>আমরা সারা বাংলাদেশে সাশ্রয়ী মূল্যে মানসম্মত গ্যাজেট, কিচেন, হেলথ ও বিউটি পণ্য পৌঁছে দিই। প্রতিটি অর্ডার পণ্য হাতে পেয়ে মূল্য পরিশোধের সুবিধাসহ (ক্যাশ অন ডেলিভারি)।</p>
<ul>
<li>যেমন দেখবেন, তেমনই পাবেন</li>
<li>সারা দেশে দ্রুত ডেলিভারি</li>
<li>৭ দিনের সহজ রিটার্ন</li>
</ul>
HTML],
            'delivery-policy' => ['ডেলিভারি পলিসি', <<<'HTML'
<ul>
<li>ঢাকার ভিতরে ডেলিভারি ১–২ কার্যদিবস, ঢাকার বাইরে ২–৪ কার্যদিবস।</li>
<li>অর্ডার করার পর আমাদের প্রতিনিধি ফোন করে অর্ডার কনফার্ম করবেন।</li>
<li>ডেলিভারি চার্জ চেকআউট পেজে দেখানো হয়। নির্দিষ্ট অফারে ফ্রি ডেলিভারি প্রযোজ্য।</li>
<li>পণ্য হাতে পেয়ে, দেখে তারপর মূল্য পরিশোধ করুন।</li>
</ul>
HTML],
            'return-policy' => ['রিটার্ন পলিসি', <<<'HTML'
<ul>
<li>পণ্য হাতে পাওয়ার ৭ দিনের মধ্যে রিটার্ন/এক্সচেঞ্জ করা যাবে।</li>
<li>পণ্য অব্যবহৃত ও আসল প্যাকেটে থাকতে হবে।</li>
<li>ভুল বা ত্রুটিপূর্ণ পণ্যের ক্ষেত্রে রিটার্ন চার্জ আমরা বহন করব।</li>
<li>রিটার্নের জন্য আমাদের হটলাইনে কল করুন বা WhatsApp-এ মেসেজ দিন।</li>
</ul>
HTML],
            'warranty-policy' => ['ওয়ারেন্টি পলিসি', <<<'HTML'
<p>যেসব পণ্যে ওয়ারেন্টি উল্লেখ আছে, সেগুলোর ক্ষেত্রে নির্দিষ্ট সময়ের মধ্যে উৎপাদনজনিত ত্রুটি হলে বিনামূল্যে রিপ্লেসমেন্ট দেওয়া হবে। শারীরিক ক্ষতি, পানিতে নষ্ট বা ভুল ব্যবহারের ক্ষেত্রে ওয়ারেন্টি প্রযোজ্য নয়।</p>
HTML],
            'privacy-policy' => ['প্রাইভেসি পলিসি', <<<'HTML'
<p>অর্ডার প্রসেস ও ডেলিভারির জন্য আমরা শুধু আপনার নাম, মোবাইল নম্বর ও ঠিকানা সংগ্রহ করি। এই তথ্য কুরিয়ার পার্টনার ছাড়া অন্য কারো সাথে শেয়ার করা হয় না।</p>
HTML],
        ];

        foreach ($pages as $slug => [$title, $content]) {
            Page::updateOrCreate(['slug' => $slug], ['title' => $title, 'content' => $content, 'is_active' => true]);
        }
    }
}
