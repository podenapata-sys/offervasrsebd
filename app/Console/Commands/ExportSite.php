<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;

/**
 * Renders the whole storefront to plain files for free static hosting
 * (GitHub Pages). Orders from the exported site go to the Google Apps
 * Script URL set in Admin → Settings → Website.
 */
class ExportSite extends Command
{
    protected $signature = 'site:export {--out=docs : Output folder, relative to the project} {--url= : Override the website address}';

    protected $description = 'Export the store as a static website (GitHub Pages)';

    private string $out;

    private int $count = 0;

    public function handle(Filesystem $fs): int
    {
        $settings = Setting::all_values();
        $site = rtrim($this->option('url') ?: $settings['site_url'], '/');
        if (! filter_var($site, FILTER_VALIDATE_URL)) {
            $this->error('Set a valid "Website address" in Admin → Settings → Website first.');

            return self::FAILURE;
        }
        if (empty($settings['order_api_url'])) {
            $this->warn('No Order Apps Script URL set: the exported site will show your phone number instead of taking orders.');
        }

        $out = $this->option('out');
        $this->out = str_starts_with($out, '/') ? rtrim($out, '/') : base_path($out);
        $fs->ensureDirectoryExists($this->out);
        $fs->cleanDirectory($this->out);

        config([
            'app.static_export' => true,
            'app.url' => $site,
            'session.driver' => 'array',
            'filesystems.disks.public.url' => $site.'/storage',
        ]);
        Storage::forgetDisk('public');
        URL::forceRootUrl($site);
        URL::forceScheme(parse_url($site, PHP_URL_SCHEME));

        // Rendering pages bumps view counters; undo that afterwards.
        DB::beginTransaction();
        try {
            $this->exportPages($site);
        } finally {
            DB::rollBack();
        }

        $this->copyAssets($fs);
        $fs->put($this->out.'/catalog.json', json_encode($this->catalog($settings), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $fs->put($this->out.'/robots.txt', "User-agent: *\nAllow: /\nSitemap: {$site}/sitemap.xml\n");
        $fs->put($this->out.'/.nojekyll', '');
        $host = parse_url($site, PHP_URL_HOST);
        if (! str_ends_with($host, '.github.io')) {
            $fs->put($this->out.'/CNAME', $host."\n");
        }

        $this->info("Exported {$this->count} pages to {$this->option('out')}/ for {$site}");

        return self::SUCCESS;
    }

    private function exportPages(string $site): void
    {
        $paths = ['/', '/products', '/hot-deals', '/sitemap.xml'];
        foreach (Category::active()->withLiveProducts()->get() as $c) {
            $paths[] = '/category/'.$c->slug;
        }
        foreach (Product::active()->get() as $p) {
            $paths[] = '/lp/'.$p->slug;
            // GitHub Pages cannot send a real redirect: old product links get a page that forwards to the landing page
            $to = e(route('landing.show', $p));
            $this->write('/product/'.$p->slug, "<!doctype html><meta charset=\"utf-8\"><title>{$p->name}</title><link rel=\"canonical\" href=\"{$to}\"><meta http-equiv=\"refresh\" content=\"0; url={$to}\"><script>location.replace(\"{$to}\" + location.hash)</script><a href=\"{$to}\">{$p->name}</a>");
        }
        foreach (Page::where('is_active', true)->get() as $p) {
            $paths[] = '/page/'.$p->slug;
        }

        $kernel = app(Kernel::class);
        $bar = $this->output->createProgressBar(count($paths));
        foreach ($paths as $path) {
            $response = $kernel->handle(Request::create($path));
            if ($response->getStatusCode() !== 200) {
                $this->warn(" skipped {$path} ({$response->getStatusCode()})");
            } else {
                $this->write($path, $response->getContent());
            }
            $bar->advance();
        }
        $bar->finish();
        $this->newLine();

        // Pages that work in the browser (cart, checkout, …) are rendered from views.
        View::share('errors', new ViewErrorBag);
        foreach (['/cart' => 'cart', '/checkout' => 'checkout', '/thank-you' => 'thank-you',
            '/track-order' => 'track', '/search' => 'search', '/404' => '404'] as $path => $view) {
            app()->instance('request', Request::create($path));
            $this->write($path, view('static.'.$view)->render());
        }
    }

    private function write(string $path, string $html): void
    {
        $file = match (true) {
            $path === '/' => 'index.html',
            str_contains(basename($path), '.') => ltrim($path, '/'),
            default => ltrim($path, '/').'.html',
        };
        app(Filesystem::class)->ensureDirectoryExists(dirname($this->out.'/'.$file));
        file_put_contents($this->out.'/'.$file, $html);
        $this->count++;
    }

    private function copyAssets(Filesystem $fs): void
    {
        foreach (['css', 'images', 'vendor'] as $dir) {
            $fs->copyDirectory(public_path($dir), $this->out.'/'.$dir);
        }
        $fs->ensureDirectoryExists($this->out.'/js');
        $fs->copy(public_path('js/store.js'), $this->out.'/js/store.js');
        $api = Setting::get('order_api_url', '');
        $fs->put($this->out.'/js/config.js', "// Paste your Google Apps Script Web app URL between the quotes (or set it in Admin → Settings → Website).\nwindow.OV_API = ".json_encode($api, JSON_UNESCAPED_SLASHES).";\n");
        $fs->copyDirectory(Storage::disk('public')->path(''), $this->out.'/storage');
        $fs->delete($this->out.'/storage/.gitignore');
    }

    /** Prices, offers and delivery rules: the Apps Script reads this file to price every order. */
    private function catalog(array $s): array
    {
        $products = Product::active()->with(['offers', 'category'])->orderByDesc('sort_order')->latest('id')->get();

        return [
            'generated_at' => now()->toIso8601String(),
            'settings' => [
                'site_name' => $s['site_name'],
                'phone' => $s['phone'],
                'shipping_inside_dhaka' => (int) $s['shipping_inside_dhaka'],
                'shipping_outside_dhaka' => (int) $s['shipping_outside_dhaka'],
                'free_shipping_min' => (int) $s['free_shipping_min'],
                'free_shipping_min_qty' => (int) ($s['free_shipping_min_qty'] ?? 0),
                'enable_bkash' => (bool) $s['enable_bkash'],
                'enable_nagad' => (bool) $s['enable_nagad'],
                'bkash_number' => $s['bkash_number'],
                'nagad_number' => $s['nagad_number'],
            ],
            'products' => $products->map(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'url' => route('landing.show', $p),
                'image' => $p->image_url,
                'category' => $p->category?->name,
                'price' => (int) $p->price,
                'old_price' => (int) $p->old_price,
                'free_delivery' => (bool) $p->free_delivery,
                'in_stock' => (bool) $p->in_stock,
                'colors' => \App\Services\OrderService::colorNames($p),
                'lp_url' => route('landing.show', $p),
                'offers' => $p->offers->map(fn ($o) => [
                    'id' => $o->id,
                    'label' => $o->label,
                    'quantity' => (int) $o->quantity,
                    'price' => (int) $o->price,
                    'old_price' => (int) $o->old_price,
                    'free_delivery' => (bool) $o->free_delivery,
                ])->values(),
            ])->values(),
        ];
    }
}
