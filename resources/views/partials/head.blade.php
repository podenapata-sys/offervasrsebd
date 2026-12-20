<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $title ?? $settings['site_name'] }}</title>
<meta name="description" content="{{ $metaDescription ?? $settings['tagline'] }}">
@if (! empty($settings['facebook_domain_verification']))<meta name="facebook-domain-verification" content="{{ $settings['facebook_domain_verification'] }}">
@endif
<meta name="theme-color" content="#08273f">
<meta property="og:site_name" content="{{ $settings['site_name'] }}">
<meta property="og:title" content="{{ $title ?? $settings['site_name'] }}">
<meta property="og:image" content="{{ $ogImage ?? asset('images/logo2-512.png') }}">
<link rel="icon" type="image/png" href="{{ asset('images/favicon2.png') }}">
<link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon2.png') }}">
<link rel="preload" href="{{ asset('vendor/fonts/hind-siliguri-bengali-400-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ asset('vendor/fonts/fonts.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
@include('partials.tracking-head')
@if (static_site())
@php($ovConfig = ['base' => rtrim(url('/'), '/'), 'phone' => $settings['phone']])
<script>window.OV = {!! json_encode($ovConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!};</script>
<script src="{{ asset('js/config.js') }}?v={{ time() }}"></script>
<script src="{{ asset('js/store.js') }}?v={{ filemtime(public_path('js/store.js')) }}" defer></script>
@endif
