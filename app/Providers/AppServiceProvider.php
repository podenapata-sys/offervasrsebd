<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Setting;
use App\Services\Cart;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Cart::class);
    }

    public function boot(): void
    {
        // Stop order-form spam: 6 orders a minute and 30 an hour per IP.
        RateLimiter::for('orders', fn (Request $r) => [
            Limit::perMinute(6)->by($r->ip()),
            Limit::perHour(30)->by($r->ip()),
        ]);

        View::composer(['layouts.*', 'store.*', 'landing.*', 'admin.*', 'static.*'], function ($view) {
            static $shared;
            $shared ??= [
                'settings' => Setting::all_values(),
                'menuCategories' => Cache::remember('menu.categories', 600, fn () => Category::active()
                    ->where('show_in_menu', true)->whereNull('parent_id')->withLiveProducts()->orderBy('sort_order')->get()),
                'footerPages' => Cache::remember('menu.pages', 600, fn () => Page::where('is_active', true)
                    ->where('show_in_footer', true)->get(['title', 'slug'])),
            ];
            $view->with($shared)->with('cartCount', app(Cart::class)->count());
        });

        // Hiding or showing a product can empty or fill a category in the menu.
        \App\Models\Product::saved(fn () => Cache::forget('menu.categories'));
        \App\Models\Product::deleted(fn () => Cache::forget('menu.categories'));

        foreach ([Category::class, Page::class] as $model) {
            $model::saved(fn () => Cache::forget($model === Category::class ? 'menu.categories' : 'menu.pages'));
            $model::deleted(fn () => Cache::forget($model === Category::class ? 'menu.categories' : 'menu.pages'));
        }
    }
}
