<!doctype html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <title>Invoice{{ $orders->count() > 1 ? 's' : '' }} – {{ $orders->pluck('order_number')->join(', ') }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/fonts/fonts.css') }}">
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Hind Siliguri', 'Poppins', sans-serif; color: #13283b; margin: 0; background: #eef3f7; font-size: 14px; }
        .bar { position: sticky; top: 0; background: #08273f; color: #fff; padding: 10px 16px; display: flex; justify-content: space-between; align-items: center; }
        .bar button { background: #28c6ef; color: #08273f; border: 0; padding: 8px 18px; border-radius: 8px; font-weight: 700; cursor: pointer; }
        .inv { background: #fff; width: 190mm; margin: 16px auto; padding: 14mm; border-radius: 6px; page-break-after: always; }
        .head { display: flex; justify-content: space-between; align-items: center; border-bottom: 3px solid #28c6ef; padding-bottom: 10px; }
        .head img { width: 64px; height: 64px; }
        .brand { display: flex; gap: 10px; align-items: center; }
        .brand b { font-family: Poppins; font-size: 20px; color: #08273f; display: block; }
        .num { text-align: right; }
        .num b { font-family: Poppins; font-size: 18px; color: #1c80bd; }
        .cols { display: flex; justify-content: space-between; gap: 20px; margin: 16px 0; }
        h4 { margin: 0 0 4px; color: #2978a6; font-size: 12px; text-transform: uppercase; letter-spacing: .05em; font-family: Poppins; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #eaf8fd; text-align: left; padding: 8px; font-size: 12px; color: #08273f; }
        td { padding: 8px; border-bottom: 1px solid #dde8f0; }
        .r { text-align: right; font-family: Poppins; }
        .tot td { border: 0; padding: 4px 8px; }
        .grand td { font-size: 17px; font-weight: 700; color: #08273f; border-top: 2px solid #08273f; padding-top: 8px; }
        .cod { margin-top: 14px; background: #08273f; color: #fff; padding: 10px 14px; border-radius: 8px; display: flex; justify-content: space-between; font-size: 16px; }
        .foot { margin-top: 18px; text-align: center; color: #5f7385; font-size: 12px; }
        @media print { body { background: #fff; } .bar { display: none; } .inv { margin: 0; width: auto; border-radius: 0; padding: 10mm; } }
    </style>
</head>
<body>
<div class="bar"><span>{{ $orders->count() }} invoice(s)</span><button onclick="window.print()">Print</button></div>
@foreach ($orders as $o)
    <div class="inv">
        <div class="head">
            <div class="brand"><img src="{{ asset('images/logo2-256.webp') }}" alt=""><div><b>{{ $settings['site_name'] }}</b><span>{{ $settings['phone'] }} · {{ $settings['address'] }}</span></div></div>
            <div class="num">INVOICE<br><b>{{ $o->order_number }}</b><br><span>{{ $o->created_at->format('d M Y') }}</span></div>
        </div>
        <div class="cols">
            <div>
                <h4>Deliver to</h4>
                <b>{{ $o->customer_name }}</b><br>
                <span style="font-family: Poppins">{{ $o->phone }}</span><br>
                {{ $o->address }}<br>
                <small>{{ \App\Models\Order::ZONES[$o->shipping_zone] ?? '' }}</small>
            </div>
            <div style="text-align: right">
                <h4>Payment</h4>
                {{ \App\Models\Order::PAYMENT_METHODS[$o->payment_method] ?? $o->payment_method }}
                @if ($o->transaction_id)<br><small>TrxID: {{ $o->transaction_id }}</small>@endif
                @if ($o->courier)<h4 style="margin-top: 8px">Courier</h4>{{ $o->courier }} {{ $o->tracking_code }}@endif
            </div>
        </div>
        <table>
            <thead><tr><th>Item</th><th class="r">Qty</th><th class="r">Price</th><th class="r">Total</th></tr></thead>
            <tbody>
                @foreach ($o->items as $i)
                    <tr><td>{{ $i->name }}</td><td class="r">{{ $i->quantity }}</td><td class="r">৳{{ number_format($i->unit_price) }}</td><td class="r">৳{{ number_format($i->line_total) }}</td></tr>
                @endforeach
            </tbody>
        </table>
        <table style="width: 50%; margin-left: auto; margin-top: 8px">
            <tr class="tot"><td>Subtotal</td><td class="r">৳{{ number_format($o->subtotal) }}</td></tr>
            <tr class="tot"><td>Delivery</td><td class="r">৳{{ number_format($o->shipping_charge) }}</td></tr>
            @if ($o->discount)<tr class="tot"><td>Discount</td><td class="r">−৳{{ number_format($o->discount) }}</td></tr>@endif
            <tr class="grand"><td>Total</td><td class="r">৳{{ number_format($o->total) }}</td></tr>
        </table>
        <div class="cod"><span>Collect from customer (COD)</span><b style="font-family: Poppins">৳{{ number_format($o->payment_method === 'cod' ? $o->total : 0) }}</b></div>
        @if ($o->customer_note)<p><b>Note:</b> {{ $o->customer_note }}</p>@endif
        <div class="foot">ধন্যবাদ! {{ $settings['site_name'] }} – {{ $settings['tagline'] }}</div>
    </div>
@endforeach
</body>
</html>
