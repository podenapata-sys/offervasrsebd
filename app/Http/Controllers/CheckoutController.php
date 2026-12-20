<?php

namespace App\Http\Controllers;

use App\Http\Requests\PlaceOrderRequest;
use App\Models\Order;
use App\Services\Cart;
use App\Services\OrderService;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(private Cart $cart) {}

    public function show()
    {
        $lines = $this->cart->lines();
        if ($lines->isEmpty()) {
            return redirect()->route('cart.index');
        }

        return view('store.checkout', [
            'lines' => $lines,
            'shipping' => [
                'inside_dhaka' => OrderService::shippingFor($lines, 'inside_dhaka'),
                'outside_dhaka' => OrderService::shippingFor($lines, 'outside_dhaka'),
            ],
        ]);
    }

    public function place(PlaceOrderRequest $request)
    {
        $lines = $this->cart->lines();
        if ($lines->isEmpty()) {
            return redirect()->route('cart.index');
        }
        if ($dup = $request->recentDuplicate()) {
            return redirect()->route('order.thanks', $dup->order_number);
        }

        $order = OrderService::place($lines, $request->customer(), 'store');
        $this->cart->clear();
        PlaceOrderRequest::remember($order);

        return redirect()->route('order.thanks', $order->order_number);
    }

    public function thankYou(string $orderNumber)
    {
        abort_unless(in_array($orderNumber, session('placed_orders', [])), 404);
        $order = Order::with('items')->where('order_number', $orderNumber)->firstOrFail();
        $firstView = ! in_array($orderNumber, session('tracked_purchases', []));
        if ($firstView) {
            session()->push('tracked_purchases', $orderNumber);
        }

        return view('store.thank-you', ['order' => $order, 'firePurchase' => $firstView]);
    }

    public function track(Request $request)
    {
        $order = null;
        if ($request->isMethod('post')) {
            $data = $request->validate([
                'order_number' => 'required|string|max:30',
                'phone' => 'required|string|max:20',
            ]);
            $order = Order::with('items')
                ->where('order_number', strtoupper(trim($data['order_number'])))
                ->where('phone', OrderService::normalisePhone($data['phone']))
                ->first();
            if (! $order) {
                return back()->withInput()->withErrors(['order_number' => 'এই অর্ডার নম্বর ও মোবাইল নম্বরে কোনো অর্ডার পাওয়া যায়নি।']);
            }
        }

        return view('store.track', compact('order'));
    }
}
