@extends('layouts.app')
@php($title = 'সার্চ – '.$settings['site_name'])
@section('body_class', 'ov-page-search')

@section('content')
<div class="container-xl py-4">
    <div class="ov-section-head flex-wrap">
        <div><h2 id="ov-search-title">সার্চ</h2><p id="ov-search-count"></p></div>
    </div>
    <div id="ov-search-empty" class="ov-panel ov-empty d-none">
        <i class="bi bi-search"></i>
        <p class="mt-2 mb-3">কোনো পণ্য পাওয়া যায়নি।</p>
        <a href="{{ route('products') }}" class="btn btn-ov">সকল পণ্য দেখুন</a>
    </div>
    <div class="ov-grid" id="ov-search-grid"></div>
</div>
@endsection
