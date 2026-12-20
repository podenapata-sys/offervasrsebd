<?php

namespace App\Http\Controllers;

use App\Http\Requests\PlaceOrderRequest;
use App\Models\Product;
use App\Services\OrderService;

class LandingController extends Controller
{
    public function show(Product $product)
    {
        abort_unless($product->is_active, 404);
        $product->increment('views');
        $product->load('offers');

        return view('landing.show', compact('product'));
    }

    public function order(PlaceOrderRequest $request, Product $product)
    {
        abort_unless($product->is_active, 404);
        $data = $request->validate([
            'offer_id' => 'nullable|integer',
            'qty' => 'required|integer|min:1|max:20',
        ]);

        $offer = null;
        if ($product->offers()->exists()) {
            $offer = $product->offers()->find($data['offer_id'] ?? 0) ?? $product->offers()->orderBy('sort_order')->first();
        }

        if ($dup = $request->recentDuplicate()) {
            return redirect()->route('order.thanks', $dup->order_number);
        }

        $order = OrderService::place(collect([OrderService::line($product, $offer, (int) $data['qty'])]), $request->customer(), 'landing');
        PlaceOrderRequest::remember($order);

        return redirect()->route('order.thanks', $order->order_number);
    }
}
