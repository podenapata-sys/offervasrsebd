@extends('layouts.app')
@php($title = 'পাওয়া যায়নি – '.$settings['site_name'])
@section('body_class', 'ov-page-404')

@section('content')
<div class="container-xl py-5" style="max-width: 640px">
    <div class="ov-panel ov-empty">
        <i class="bi bi-signpost-split"></i>
        <h1 class="h4 mt-2">পেজটি পাওয়া যায়নি</h1>
        <p class="mb-3 text-muted">লিংকটি ভুল অথবা পণ্যটি আর নেই।</p>
        <a href="{{ route('home') }}" class="btn btn-ov">হোমে যান</a>
    </div>
</div>
@endsection
