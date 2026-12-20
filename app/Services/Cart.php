<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductOffer;
use Illuminate\Support\Collection;

/**
 * Session cart. Each line is a product, optionally bought as a bundle offer.
 */
class Cart
{
    private const KEY = 'cart';

    public function add(Product $product, int $qty = 1, ?ProductOffer $offer = null): void
    {
        $lines = session(self::KEY, []);
        $key = $product->id.'-'.($offer?->id ?? 0);
        $lines[$key] = [
            'product_id' => $product->id,
            'offer_id' => $offer?->id,
            'qty' => min(99, ($lines[$key]['qty'] ?? 0) + max(1, $qty)),
        ];
        session([self::KEY => $lines]);
    }

    public function update(string $key, int $qty): void
    {
        $lines = session(self::KEY, []);
        if (isset($lines[$key])) {
            if ($qty < 1) {
                unset($lines[$key]);
            } else {
                $lines[$key]['qty'] = min(99, $qty);
            }
        }
        session([self::KEY => $lines]);
    }

    public function remove(string $key): void
    {
        $this->update($key, 0);
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
    }

    public function count(): int
    {
        return (int) collect(session(self::KEY, []))->sum('qty');
    }

    /** @return Collection<int, array> resolved lines with live prices */
    public function lines(): Collection
    {
        $raw = session(self::KEY, []);
        $products = Product::active()->whereIn('id', collect($raw)->pluck('product_id'))->get()->keyBy('id');
        $offers = ProductOffer::whereIn('id', collect($raw)->pluck('offer_id')->filter())->get()->keyBy('id');

        return collect($raw)->map(function ($l, $key) use ($products, $offers) {
            $product = $products[$l['product_id']] ?? null;
            if (! $product) {
                return null;
            }
            $offer = $l['offer_id'] ? ($offers[$l['offer_id']] ?? null) : null;

            return OrderService::line($product, $offer, $l['qty']) + ['key' => $key];
        })->filter()->values();
    }
}
