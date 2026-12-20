@extends('layouts.app')
@php($title = 'কার্ট – '.$settings['site_name'])

@section('content')
<div class="container-xl py-4">
    <h1 class="h4 fw-bold mb-3" style="color: var(--ov-navy)"><i class="bi bi-bag"></i> আপনার কার্ট</h1>
    @if ($lines->isEmpty())
        <div class="ov-panel ov-empty">
            <i class="bi bi-bag-x"></i>
            <p class="mt-2 mb-3">আপনার কার্ট খালি।</p>
            <a href="{{ route('products') }}" class="btn btn-ov">কেনাকাটা শুরু করুন</a>
        </div>
    @else
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="ov-panel p-0">
                    @foreach ($lines as $l)
                        <div class="d-flex gap-3 align-items-center p-3 {{ ! $loop->last ? 'border-bottom' : '' }}">
                            <img src="{{ $l['image'] }}" alt="" width="76" height="76" class="rounded-3 flex-none" style="object-fit: cover; background: var(--ov-ice)">
                            <div class="flex-grow-1 min-w-0">
                                <a href="{{ route('product.show', $l['product']) }}" class="fw-semibold text-body d-block">{{ $l['name'] }}</a>
                                <div class="price font-en small"><span class="now fs-6">৳{{ number_format($l['unit_price']) }}</span>@if ($l['old_price'] > $l['unit_price'])<span class="was">৳{{ number_format($l['old_price']) }}</span>@endif</div>
                                @if ($l['free_delivery'])<small class="text-success"><i class="bi bi-truck"></i> ফ্রি ডেলিভারি</small>@endif
                            </div>
                            <form method="post" action="{{ route('cart.update') }}" class="ov-qty">
                                @csrf
                                <input type="hidden" name="key" value="{{ $l['key'] }}">
                                <button name="qty" value="{{ $l['qty'] - 1 }}" aria-label="Decrease">−</button>
                                <input value="{{ $l['qty'] }}" readonly aria-label="Quantity">
                                <button name="qty" value="{{ $l['qty'] + 1 }}" aria-label="Increase">+</button>
                            </form>
                            <div class="fw-bold font-en d-none d-sm-block text-end" style="min-width: 80px">৳{{ number_format($l['line_total']) }}</div>
                            <form method="post" action="{{ route('cart.remove') }}">
                                @csrf
                                <input type="hidden" name="key" value="{{ $l['key'] }}">
                                <button class="btn btn-sm btn-link text-danger" aria-label="Remove"><i class="bi bi-trash3"></i></button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="col-lg-4">
                <div class="ov-panel ov-summary">
                    <div class="row-line"><span>সাবটোটাল</span><b class="font-en">৳{{ number_format($totals['subtotal']) }}</b></div>
                    <div class="row-line text-muted small"><span>ডেলিভারি চার্জ</span><span>চেকআউটে হিসাব হবে</span></div>
                    <a href="{{ route('checkout') }}" class="btn btn-ov btn-lg w-100 mt-3" onclick="ovTrack('InitiateCheckout', {value: {{ $totals['subtotal'] }}, currency: 'BDT'})">অর্ডার করুন <i class="bi bi-arrow-right"></i></a>
                    <a href="{{ route('products') }}" class="btn btn-link w-100 mt-1">আরও কেনাকাটা করুন</a>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
