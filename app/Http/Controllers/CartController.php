<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Cart;
use App\Services\OrderService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private Cart $cart) {}

    public function index()
    {
        $lines = $this->cart->lines();

        return view('store.cart', [
            'lines' => $lines,
            'totals' => OrderService::totals($lines, 'inside_dhaka'),
        ]);
    }

    public function add(Request $request, Product $product)
    {
        abort_unless($product->is_active, 404);
        $data = $request->validate([
            'qty' => 'nullable|integer|min:1|max:99',
            'offer_id' => 'nullable|integer',
        ]);
        $offer = isset($data['offer_id']) ? $product->offers()->find($data['offer_id']) : null;
        $this->cart->add($product, (int) ($data['qty'] ?? 1), $offer);

        if ($request->boolean('buy_now')) {
            return redirect()->route('checkout');
        }
        if ($request->expectsJson()) {
            return response()->json(['count' => $this->cart->count()]);
        }

        return back()->with('cart_added', $product->name);
    }

    public function update(Request $request)
    {
        $data = $request->validate(['key' => 'required|string', 'qty' => 'required|integer|min:0|max:99']);
        $this->cart->update($data['key'], $data['qty']);

        return back();
    }

    public function remove(Request $request)
    {
        $this->cart->remove((string) $request->input('key'));

        return back();
    }
}
