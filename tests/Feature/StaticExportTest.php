<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class StaticExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_writes_pages_catalog_and_config(): void
    {
        $out = 'storage/framework/testing/site';
        $p = Product::create(['name' => 'Test Mug', 'price' => 500, 'old_price' => 800, 'lp_enabled' => true]);
        $p->offers()->create(['label' => '2 pcs', 'quantity' => 2, 'price' => 890, 'free_delivery' => true]);
        Product::create(['name' => 'Hidden', 'price' => 1, 'is_active' => false]);
        Setting::setMany(['order_api_url' => 'https://script.google.com/macros/s/abc/exec']);

        $this->artisan('site:export', ['--out' => $out, '--url' => 'https://shop.example.github.io/store'])->assertSuccessful();

        $dir = base_path($out);
        foreach (['index.html', 'products.html', "product/{$p->slug}.html", "lp/{$p->slug}.html", 'checkout.html', 'cart.html',
            'thank-you.html', 'track-order.html', 'search.html', '404.html', 'sitemap.xml', 'js/store.js', 'css/app.css'] as $f) {
            $this->assertFileExists("$dir/$f");
        }
        $this->assertFileDoesNotExist("$dir/CNAME", 'no CNAME for a github.io address');

        $home = File::get("$dir/index.html");
        $this->assertStringContainsString('https://shop.example.github.io/store/lp/'.$p->slug, $home);
        $this->assertStringNotContainsString('/store/product/', $home, 'cards link straight to the landing page');
        $this->assertStringNotContainsString('Hidden', $home);
        $this->assertStringContainsString('location.replace("https://shop.example.github.io/store/lp/'.$p->slug, File::get("$dir/product/{$p->slug}.html"));

        $catalog = json_decode(File::get("$dir/catalog.json"), true);
        $this->assertCount(1, $catalog['products']);
        $this->assertSame(890, $catalog['products'][0]['offers'][0]['price']);
        $this->assertStringContainsString('script.google.com/macros/s/abc/exec', File::get("$dir/js/config.js"));
        $this->assertSame(0, Product::find($p->id)->views, 'export does not count as a visit');

        File::deleteDirectory($dir);
    }
}
