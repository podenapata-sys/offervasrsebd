@extends('layouts.app')
@php($title = 'চেকআউট – '.$settings['site_name'])
@php($shipping = ['inside_dhaka' => (int) $settings['shipping_inside_dhaka'], 'outside_dhaka' => (int) $settings['shipping_outside_dhaka']])
@section('body_class', 'ov-page-checkout')

@section('content')
<div class="container-xl py-4">
    <div id="ov-cart-empty" class="ov-panel ov-empty d-none">
        <i class="bi bi-bag-x"></i>
        <p class="mt-2 mb-3">আপনার কার্ট খালি।</p>
        <a href="{{ route('products') }}" class="btn btn-ov">কেনাকাটা শুরু করুন</a>
    </div>
    <div id="ov-checkout-wrap" class="d-none">
        <h1 class="h4 fw-bold mb-1" style="color: var(--ov-navy)">অর্ডার কনফার্ম করুন</h1>
        <p class="text-muted mb-3">নিচের ফর্মটি পূরণ করে "অর্ডার কনফার্ম করুন" বাটনে ক্লিক করুন। পণ্য হাতে পেয়ে টাকা দিবেন।</p>
        <form id="ov-checkout" class="row g-3" novalidate>
            <div class="col-lg-7">
                <div class="ov-panel">
                    <h2 class="h6 fw-bold mb-3"><i class="bi bi-person-lines-fill text-primary"></i> ডেলিভারি তথ্য</h2>
                    @include('partials.customer-fields')
                    <input type="text" name="website" tabindex="-1" autocomplete="off" class="d-none" aria-hidden="true">
                </div>
            </div>
            <div class="col-lg-5">
                <div class="ov-panel ov-summary position-sticky" style="top: 130px">
                    <h2 class="h6 fw-bold mb-3"><i class="bi bi-receipt text-primary"></i> অর্ডার সারাংশ</h2>
                    <div id="ov-co-lines"></div>
                    <div class="row-line mt-2"><span>সাবটোটাল</span><b class="font-en" id="ov-sub"></b></div>
                    <div class="row-line"><span>ডেলিভারি চার্জ</span><b class="font-en" id="ov-ship"></b></div>
                    <div class="row-line grand"><span>সর্বমোট</span><span class="font-en" id="ov-total"></span></div>
                    <div class="alert alert-danger small mt-3 mb-0 d-none" id="ov-form-error"></div>
                    <button class="btn btn-ov btn-lg w-100 mt-3" id="ov-submit"><i class="bi bi-check2-circle"></i> অর্ডার কনফার্ম করুন</button>
                    <p class="small text-muted text-center mt-2 mb-0"><i class="bi bi-shield-check"></i> ক্যাশ অন ডেলিভারি – পণ্য হাতে পেয়ে টাকা দিন</p>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
