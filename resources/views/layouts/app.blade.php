<!doctype html>
<html lang="bn">
<head>
    @include('partials.head')
    @stack('head')
</head>
<body class="@yield('body_class')">
@if (! empty($settings['gtm_id']))
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $settings['gtm_id'] }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
@endif

@if ($settings['announcement'])
    <div class="ov-announce"><div class="track"><span>{{ $settings['announcement'] }}</span><span aria-hidden="true">{{ $settings['announcement'] }}</span></div></div>
@endif

<header class="ov-header">
    <div class="container-xl">
        <div class="inner">
            <a class="ov-logo d-flex align-items-center gap-2" href="{{ route('home') }}">
                <img src="{{ asset('images/logo2-256.webp') }}" alt="{{ $settings['site_name'] }}" width="54" height="54">
                <span class="name d-none d-sm-block">{{ $settings['site_name'] }}<small>{{ $settings['tagline'] }}</small></span>
            </a>
            <form class="ov-search" action="{{ route('search') }}" role="search">
                <input class="form-control" type="search" name="q" value="{{ $q ?? '' }}" placeholder="পণ্য সার্চ করুন..." aria-label="Search">
                <button type="submit" aria-label="Search"><i class="bi bi-search"></i></button>
            </form>
            <div class="ov-head-actions">
                <a class="ov-hotline" href="tel:{{ $settings['phone'] }}"><i class="bi bi-headset"></i><span>হটলাইন<b>{{ $settings['phone'] }}</b></span></a>
                <a class="ov-cart-btn" href="{{ route('cart.index') }}" aria-label="Cart"><i class="bi bi-bag"></i><span class="count" data-cart-count>{{ static_site() ? 0 : $cartCount }}</span></a>
            </div>
        </div>
    </div>
    <nav class="ov-catnav">
        <div class="container-xl">
            <div class="scroll">
                <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}"><i class="bi bi-house-door"></i> হোম</a>
                <a href="{{ route('hot-deals') }}" class="hot {{ request()->routeIs('hot-deals') ? 'active' : '' }}"><i class="bi bi-fire"></i> হট ডিল</a>
                @foreach ($menuCategories as $c)
                    @continue($c->id && $c->slug === 'hot-offer')
                    <a href="{{ route('category.show', $c) }}" class="{{ isset($category) && $category->id === $c->id ? 'active' : '' }}">{{ $c->name }}</a>
                @endforeach
                <a href="{{ route('products') }}" class="{{ request()->routeIs('products') ? 'active' : '' }}">সকল পণ্য</a>
            </div>
        </div>
    </nav>
</header>

@if (session('cart_added'))
    <div class="ov-toast" role="status" id="ov-toast"><i class="bi bi-check-circle-fill text-info"></i><span>কার্টে যোগ হয়েছে</span><a href="{{ route('checkout') }}">অর্ডার করুন →</a></div>
    <script>setTimeout(() => document.getElementById('ov-toast')?.remove(), 4500);</script>
@endif

<main>
    @yield('content')
</main>

@include('partials.footer')

<div class="ov-float">
    @if ($settings['whatsapp'])<a class="wa" href="https://wa.me/{{ $settings['whatsapp'] }}" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>@endif
    <a class="call" href="tel:{{ $settings['phone'] }}" aria-label="Call"><i class="bi bi-telephone-fill"></i></a>
</div>

<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}" defer></script>
@stack('scripts')
</body>
</html>
