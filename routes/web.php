<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\StoreController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StoreController::class, 'home'])->name('home');
Route::get('/products', [StoreController::class, 'products'])->name('products');
Route::get('/hot-deals', [StoreController::class, 'hotDeals'])->name('hot-deals');
Route::get('/search', [StoreController::class, 'search'])->name('search');
Route::get('/category/{category:slug}', [StoreController::class, 'category'])->name('category.show');
Route::get('/product/{product:slug}', [StoreController::class, 'product'])->name('product.show');
Route::get('/page/{page:slug}', [StoreController::class, 'page'])->name('page.show');
Route::get('/sitemap.xml', [StoreController::class, 'sitemap'])->name('sitemap');

// Landing pages for ads: one product, order form on the page.
Route::get('/lp/{product:slug}', [LandingController::class, 'show'])->name('landing.show');
Route::post('/lp/{product:slug}/order', [LandingController::class, 'order'])->middleware('throttle:orders')->name('landing.order');

Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/add/{product:slug}', [CartController::class, 'add'])->name('cart.add');
Route::post('/cart/update', [CartController::class, 'update'])->name('cart.update');
Route::post('/cart/remove', [CartController::class, 'remove'])->name('cart.remove');

Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
Route::post('/checkout', [CheckoutController::class, 'place'])->middleware('throttle:orders')->name('checkout.place');
Route::get('/order/{orderNumber}/thank-you', [CheckoutController::class, 'thankYou'])->name('order.thanks');
Route::match(['get', 'post'], '/track-order', [CheckoutController::class, 'track'])->middleware('throttle:20,1')->name('order.track');

Route::get('/admin/invoices', InvoiceController::class)->middleware('auth')->name('admin.invoices');

// Keep old links (Facebook posts, ads, Google) working: /public/product/{slug}/{id} → /product/{slug}
Route::get('/public/product/{slug}/{id?}', fn (string $slug) => redirect()->route('product.show', $slug, 301));
Route::get('/public/{path?}', fn (?string $path = null) => redirect('/'.($path ?? ''), 301))->where('path', '.*');
