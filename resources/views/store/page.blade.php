@extends('layouts.app')
@php($title = $page->title.' – '.$settings['site_name'])

@section('content')
<div class="container-xl py-4" style="max-width: 860px">
    <div class="ov-panel">
        <h1 class="h3 fw-bold mb-3" style="color: var(--ov-navy)">{{ $page->title }}</h1>
        <div class="ov-desc">{!! clean_html($page->content) !!}</div>
    </div>
</div>
@endsection
