@extends('layouts.app')
@php($title = 'কার্ট – '.$settings['site_name'])
@section('body_class', 'ov-page-cart')

@section('content')
<div class="container-xl py-4">
    <h1 class="h4 fw-bold mb-3" style="color: var(--ov-navy)"><i class="bi bi-bag"></i> আপনার কার্ট</h1>
    <div id="ov-cart-empty" class="ov-panel ov-empty d-none">
        <i class="bi bi-bag-x"></i>
        <p class="mt-2 mb-3">আপনার কার্ট খালি।</p>
        <a href="{{ route('products') }}" class="btn btn-ov">কেনাকাটা শুরু করুন</a>
    </div>
    <div id="ov-cart" class="row g-3 d-none">
        <div class="col-lg-8"><div class="ov-panel p-0" id="ov-cart-lines"></div></div>
        <div class="col-lg-4">
            <div class="ov-panel ov-summary">
                <div class="row-line"><span>সাবটোটাল</span><b class="font-en" id="ov-cart-sub"></b></div>
                <div class="row-line text-muted small"><span>ডেলিভারি চার্জ</span><span>চেকআউটে হিসাব হবে</span></div>
                <a href="{{ route('checkout') }}" class="btn btn-ov btn-lg w-100 mt-3">অর্ডার করুন <i class="bi bi-arrow-right"></i></a>
                <a href="{{ route('products') }}" class="btn btn-link w-100 mt-1">আরও কেনাকাটা করুন</a>
            </div>
        </div>
    </div>
</div>
@endsection
