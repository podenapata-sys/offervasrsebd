@extends('layouts.app')
@php($title = 'ধন্যবাদ! – '.$settings['site_name'])

@section('content')
<div class="container-xl py-4" style="max-width: 760px">
    <div class="ov-panel text-center">
        <div class="mx-auto mb-3 d-grid" style="width: 76px; height: 76px; border-radius: 50%; background: var(--ov-ice); place-items: center; color: var(--ov-blue); font-size: 2.4rem"><i class="bi bi-check-lg"></i></div>
        <h1 class="h3 fw-bold" style="color: var(--ov-navy)">ধন্যবাদ, {{ $order->customer_name }}!</h1>
        <p class="mb-1">আপনার অর্ডারটি সফলভাবে গ্রহণ করা হয়েছে।</p>
        <p class="text-muted">আমাদের প্রতিনিধি শীঘ্রই <b class="font-en">{{ $order->phone }}</b> নম্বরে কল করে অর্ডার কনফার্ম করবেন।</p>
        <div class="d-inline-block px-4 py-2 rounded-3 mb-3" style="background: var(--ov-ice)">অর্ডার নম্বর: <b class="font-en fs-5" style="color: var(--ov-navy)">{{ $order->order_number }}</b></div>
    </div>
    <div class="ov-panel ov-summary mt-3">
        @foreach ($order->items as $i)
            <div class="row-line"><span>{{ $i->name }} <span class="text-muted font-en">× {{ $i->quantity }}</span></span><b class="font-en">৳{{ number_format($i->line_total) }}</b></div>
        @endforeach
        <div class="row-line"><span>ডেলিভারি চার্জ</span><b class="font-en">{{ $order->shipping_charge ? '৳'.number_format($order->shipping_charge) : 'ফ্রি' }}</b></div>
        <div class="row-line grand"><span>সর্বমোট (ডেলিভারির সময় দিবেন)</span><span class="font-en">৳{{ number_format($order->total) }}</span></div>
        <div class="small text-muted mt-2"><i class="bi bi-geo-alt"></i> {{ $order->address }}</div>
    </div>
    <div class="d-flex flex-wrap gap-2 justify-content-center mt-3">
        <a href="{{ route('home') }}" class="btn btn-ov">আরও কেনাকাটা করুন</a>
        <a href="{{ route('order.track') }}" class="btn btn-ov-outline">অর্ডার ট্র্যাক করুন</a>
    </div>
</div>
@endsection

@if ($firePurchase)
@push('scripts')
<script>ovTrack('Purchase', { value: {{ $order->total }}, currency: 'BDT', content_ids: @json($order->items->pluck('product_id')->map(fn ($id) => (string) $id)), content_type: 'product', order_id: @json($order->order_number) });</script>
@endpush
@endif
