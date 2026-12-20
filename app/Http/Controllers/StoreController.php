<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class StoreController extends Controller
{
    private function listing(Builder $query, Request $request)
    {
        $sort = $request->query('sort', 'default');
        match ($sort) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'newest' => $query->latest('id'),
            default => $query->orderByDesc('sort_order')->latest('id'),
        };

        return $query->paginate(static_site() ? 5000 : 24)->withQueryString();
    }

    public function home()
    {
        return view('store.home', [
            'banners' => Banner::where('is_active', true)->orderBy('sort_order')->get(),
            'hotDeals' => Product::active()->where('is_hot_deal', true)->orderByDesc('sort_order')->take(10)->get(),
            'featured' => Product::active()->where('is_featured', true)->orderByDesc('sort_order')->take(12)->get(),
            'products' => Product::active()->orderByDesc('sort_order')->latest('id')->paginate(24),
        ]);
    }

    public function products(Request $request)
    {
        return view('store.listing', [
            'title' => 'সকল পণ্য',
            'products' => $this->listing(Product::active(), $request),
        ]);
    }

    public function hotDeals(Request $request)
    {
        return view('store.listing', [
            'title' => '🔥 হট ডিল',
            'products' => $this->listing(Product::active()->where('is_hot_deal', true), $request),
        ]);
    }

    public function search(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $query = Product::active();
        if ($q !== '') {
            foreach (preg_split('/\s+/u', $q) as $word) {
                $query->where(fn ($w) => $w->where('name', 'like', "%{$word}%")->orWhere('sku', $word));
            }
        }

        return view('store.listing', [
            'title' => $q !== '' ? "\"{$q}\" এর ফলাফল" : 'সার্চ',
            'products' => $this->listing($query, $request),
            'q' => $q,
        ]);
    }

    public function category(Category $category, Request $request)
    {
        abort_unless($category->is_active, 404);
        $ids = $category->children()->pluck('id')->push($category->id);

        return view('store.listing', [
            'title' => $category->name,
            'category' => $category,
            'products' => $this->listing(Product::active()->whereIn('category_id', $ids), $request),
        ]);
    }

    public function product(Product $product)
    {
        abort_unless($product->is_active, 404);
        $product->increment('views');
        $product->load('offers', 'category');

        $related = Product::active()->whereKeyNot($product->id)
            ->when($product->category_id, fn ($q) => $q->where('category_id', $product->category_id))
            ->inRandomOrder()->take(8)->get();
        if ($related->count() < 4) {
            $related = $related->merge(Product::active()->whereKeyNot($product->id)->where('is_featured', true)->take(8 - $related->count())->get());
        }

        return view('store.product', compact('product', 'related'));
    }

    public function page(Page $page)
    {
        abort_unless($page->is_active, 404);

        return view('store.page', compact('page'));
    }

    public function sitemap(): Response
    {
        $urls = collect([route('home'), route('products'), route('hot-deals')])
            ->merge(Category::active()->withLiveProducts()->get()->map(fn ($c) => route('category.show', $c)))
            ->merge(Product::active()->get(['slug'])->map(fn ($p) => route('product.show', $p)))
            ->merge(Page::where('is_active', true)->get(['slug'])->map(fn ($p) => route('page.show', $p)));

        $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
            .$urls->map(fn ($u) => '<url><loc>'.e($u).'</loc></url>')->join('').'</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}
