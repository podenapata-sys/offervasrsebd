@extends('layouts.app')
@php($title = 'অর্ডার ট্র্যাক করুন – '.$settings['site_name'])
@php($flow = ['pending', 'confirmed', 'shipped', 'delivered'])

@section('content')
<div class="container-xl py-4" style="max-width: 760px">
    <div class="ov-panel">
        <h1 class="h4 fw-bold mb-3" style="color: var(--ov-navy)"><i class="bi bi-truck"></i> অর্ডার ট্র্যাক করুন</h1>
        <form method="post" action="{{ route('order.track') }}" class="row g-2">
            @csrf
            <div class="col-sm-5"><input class="form-control font-en @error('order_number') is-invalid @enderror" name="order_number" value="{{ old('order_number', $order->order_number ?? '') }}" placeholder="অর্ডার নম্বর (OV...)" required></div>
            <div class="col-sm-4"><input class="form-control font-en" name="phone" value="{{ old('phone', $order->phone ?? '') }}" placeholder="মোবাইল নম্বর" required inputmode="tel"></div>
            <div class="col-sm-3 d-grid"><button class="btn btn-ov">দেখুন</button></div>
            @error('order_number')<div class="col-12 text-danger small">{{ $message }}</div>@enderror
        </form>
    </div>

    @if ($order)
        <div class="ov-panel mt-3">
            <div class="d-flex justify-content-between flex-wrap gap-2 mb-4">
                <div>অর্ডার <b class="font-en">{{ $order->order_number }}</b><br><small class="text-muted font-en">{{ $order->created_at->format('d M Y, h:i A') }}</small></div>
                <div class="text-end">অবস্থা<br><b style="color: var(--ov-blue)">{{ $order->status_label_bn }}</b></div>
            </div>
            @if (in_array($order->status, ['cancelled', 'returned']))
                <div class="alert alert-secondary mb-0">এই অর্ডারটি {{ $order->status_label_bn }} হয়েছে। প্রশ্ন থাকলে <a href="tel:{{ $settings['phone'] }}">{{ $settings['phone'] }}</a> নম্বরে কল করুন।</div>
            @else
                @php($at = array_search($order->status === 'processing' ? 'confirmed' : $order->status, $flow))
                <div class="ov-status-steps">
                    @foreach ($flow as $i => $s)
                        <div class="s {{ $i <= $at ? 'done' : '' }}"><div class="dot">@if ($i <= $at)<i class="bi bi-check-lg"></i>@endif</div>{{ \App\Models\Order::STATUS_BN[$s] }}</div>
                    @endforeach
                </div>
                @if ($order->tracking_code)
                    <p class="mt-4 mb-0 small">কুরিয়ার: <b>{{ $order->courier }}</b> · ট্র্যাকিং কোড: <b class="font-en">{{ $order->tracking_code }}</b></p>
                @endif
            @endif
            <hr>
            @foreach ($order->items as $i)
                <div class="d-flex justify-content-between small py-1"><span>{{ $i->name }} × {{ $i->quantity }}</span><span class="font-en">৳{{ number_format($i->line_total) }}</span></div>
            @endforeach
            <div class="d-flex justify-content-between fw-bold mt-2"><span>সর্বমোট</span><span class="font-en">৳{{ number_format($order->total) }}</span></div>
        </div>
    @endif
</div>
@endsection
