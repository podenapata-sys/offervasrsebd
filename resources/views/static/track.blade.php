@extends('layouts.app')
@php($title = 'অর্ডার ট্র্যাক করুন – '.$settings['site_name'])
@section('body_class', 'ov-page-track')

@section('content')
<div class="container-xl py-4" style="max-width: 760px">
    <div class="ov-panel">
        <h1 class="h4 fw-bold mb-3" style="color: var(--ov-navy)"><i class="bi bi-truck"></i> অর্ডার ট্র্যাক করুন</h1>
        <form id="ov-track" class="row g-2">
            <div class="col-sm-5"><input class="form-control font-en" name="order_number" placeholder="অর্ডার নম্বর (OV...)" required></div>
            <div class="col-sm-4"><input class="form-control font-en" name="phone" placeholder="মোবাইল নম্বর" required inputmode="tel"></div>
            <div class="col-sm-3 d-grid"><button class="btn btn-ov">দেখুন</button></div>
            <div class="col-12 text-danger small d-none" id="ov-track-error"></div>
        </form>
    </div>
    <div class="ov-panel mt-3 d-none" id="ov-track-result"></div>
</div>
@endsection
