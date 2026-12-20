<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function __invoke(Request $request)
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $request->query('ids'))));
        $orders = Order::with('items')->whereIn('id', $ids)->orderBy('id')->get();
        abort_if($orders->isEmpty(), 404);

        return view('admin.invoices', compact('orders'));
    }
}
