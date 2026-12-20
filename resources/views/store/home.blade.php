@extends('layouts.app')
@php($title = $settings['site_name'].' – '.$settings['tagline'])

@section('content')
<div class="container-xl py-3">
    @if ($banners->isNotEmpty())
        <div id="ovHero" class="carousel slide ov-hero" data-bs-ride="carousel">
            @if ($banners->count() > 1)
                <div class="carousel-indicators">
                    @foreach ($banners as $b)
                        <button type="button" data-bs-target="#ovHero" data-bs-slide-to="{{ $loop->index }}" class="{{ $loop->first ? 'active' : '' }}" aria-label="Slide {{ $loop->iteration }}"></button>
                    @endforeach
                </div>
            @endif
            <div class="carousel-inner">
                @foreach ($banners as $b)
                    <div class="carousel-item {{ $loop->first ? 'active' : '' }}" data-bs-interval="5000">
                        <a href="{{ $b->link ? (str_starts_with($b->link, 'http') ? $b->link : url($b->link)) : '#' }}">
                            <picture>
                                <source media="(max-width: 575.98px)" srcset="{{ $b->mobile_image_url }}">
                                <img src="{{ $b->image_url }}" alt="{{ $b->title }}" @if(! $loop->first) loading="lazy" @endif width="1600" height="560">
                            </picture>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="ov-trust my-3">
        <div class="item"><i class="bi bi-cash-coin"></i><div><b>ক্যাশ অন ডেলিভারি</b><small>হাতে পেয়ে টাকা দিন</small></div></div>
        <div class="item"><i class="bi bi-truck"></i><div><b>দ্রুত ডেলিভারি</b><small>সারা বাংলাদেশে</small></div></div>
        <div class="item"><i class="bi bi-arrow-repeat"></i><div><b>সহজ রিটার্ন</b><small>৭ দিনের মধ্যে</small></div></div>
        <div class="item"><i class="bi bi-patch-check-fill"></i><div><b>যেমন দেখবেন</b><small>তেমনই পাবেন</small></div></div>
    </div>

    {{-- With a small line-up, show every product once instead of repeating them in three sections --}}
    @php($bigCatalog = $products->total() > 8)
    @if ($bigCatalog && $hotDeals->isNotEmpty())
        <section class="mt-4">
            <div class="ov-section-head">
                <div><h2>🔥 হট ডিল</h2><p>সীমিত সময়ের সেরা অফার</p></div>
                <a href="{{ route('hot-deals') }}">সব দেখুন <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="ov-grid">
                @foreach ($hotDeals->take(5) as $product)
                    @include('partials.product-card')
                @endforeach
            </div>
        </section>
    @endif

    @if ($bigCatalog && $featured->isNotEmpty())
        <section class="mt-5">
            <div class="ov-section-head">
                <div><h2>আপনার জন্য নির্বাচিত</h2><p>আমাদের সেরা ও জনপ্রিয় পণ্য</p></div>
            </div>
            <div class="ov-grid">
                @foreach ($featured as $product)
                    @include('partials.product-card')
                @endforeach
            </div>
        </section>
    @endif

    <section class="mt-5" id="all">
        <div class="ov-section-head">
            <div><h2>সকল পণ্য</h2><p>{{ $products->total() }}টি পণ্য</p></div>
            <a href="{{ route('products') }}">সব দেখুন <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="ov-grid">
            @foreach ($products as $product)
                @include('partials.product-card')
            @endforeach
        </div>
        @if (static_site())
            <div class="mt-4 text-center"><a href="{{ route('products') }}" class="btn btn-ov-outline">সকল পণ্য দেখুন <i class="bi bi-arrow-right"></i></a></div>
        @else
            <div class="mt-4 d-flex justify-content-center">{{ $products->fragment('all')->links() }}</div>
        @endif
    </section>
</div>
@endsection
