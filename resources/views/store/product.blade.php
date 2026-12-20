@extends('layouts.app')
@php($title = ($product->meta_title ?: $product->name).' – '.$settings['site_name'])
@php($metaDescription = $product->meta_description ?: ($product->short_description ?: \Illuminate\Support\Str::limit(strip_tags((string) $product->description), 160)))
@php($ogImage = $product->image_url)
@php($offers = $product->offers)
@php($defaultOffer = $offers->firstWhere('is_default', true) ?? $offers->first())
@section('body_class', 'has-sticky-buy')

@section('content')
<div class="container-xl py-3">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">হোম</a></li>
            @if ($product->category)
                <li class="breadcrumb-item"><a href="{{ route('category.show', $product->category) }}">{{ $product->category->name }}</a></li>
            @endif
            <li class="breadcrumb-item active text-truncate" style="max-width: 50vw">{{ $product->name }}</li>
        </ol>
    </nav>

    <div class="ov-panel">
        <div class="row g-4">
            <div class="col-md-6 col-lg-5">
                <div class="ov-gallery">
                    <div class="main"><img id="ov-main-img" src="{{ $product->gallery_urls[0] }}" alt="{{ $product->name }}" width="700" height="700"></div>
                    @if (count($product->gallery_urls) > 1)
                        <div class="thumbs">
                            @foreach ($product->gallery_urls as $url)
                                <button type="button" class="{{ $loop->first ? 'active' : '' }}" onclick="document.getElementById('ov-main-img').src='{{ $url }}';this.parentNode.querySelectorAll('button').forEach(b=>b.classList.remove('active'));this.classList.add('active')"><img src="{{ $url }}" alt="" loading="lazy"></button>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
            <div class="col-md-6 col-lg-7 ov-pd">
                <h1>{{ $product->name }}</h1>
                @if ($product->short_description)<p class="text-muted mb-2">{{ $product->short_description }}</p>@endif
                <div class="price font-en my-2" id="ov-price">
                    <span class="now">৳{{ number_format($defaultOffer->price ?? $product->price) }}</span>
                    @if (($defaultOffer->old_price ?? $product->old_price) > ($defaultOffer->price ?? $product->price))
                        <span class="was">৳{{ number_format($defaultOffer->old_price ?? $product->old_price) }}</span>
                        <span class="ov-save">সাশ্রয় ৳{{ number_format(($defaultOffer->old_price ?? $product->old_price) - ($defaultOffer->price ?? $product->price)) }}</span>
                    @endif
                </div>
                <div class="d-flex flex-wrap gap-3 small mb-3">
                    @if ($product->free_delivery)<span class="text-success fw-semibold"><i class="bi bi-truck"></i> ফ্রি ডেলিভারি</span>@endif
                    @if ($product->in_stock)<span class="text-success"><i class="bi bi-check-circle-fill"></i> স্টকে আছে</span>
                    @else<span class="text-danger"><i class="bi bi-x-circle-fill"></i> স্টক শেষ</span>@endif
                    @if ($product->sku)<span class="text-muted font-en">SKU: {{ $product->sku }}</span>@endif
                </div>

                <form method="post" action="{{ route('cart.add', $product) }}" id="ov-buy-form" data-ov-add="{{ $product->id }}">
                    @csrf
                    @if ($offers->isNotEmpty())
                        <div class="d-grid gap-2 mb-3">
                            @foreach ($offers as $o)
                                <label class="ov-offer">
                                    <input type="radio" name="offer_id" value="{{ $o->id }}" data-price="{{ $o->price }}" data-old="{{ $o->old_price }}" @checked($defaultOffer && $o->id === $defaultOffer->id)>
                                    <div class="flex-grow-1">
                                        <div class="lbl">{{ $o->label }}</div>
                                        @if ($o->free_delivery)<div class="free"><i class="bi bi-truck"></i> ফ্রি ডেলিভারি</div>@endif
                                    </div>
                                    <div class="price font-en"><span class="now">৳{{ number_format($o->price) }}</span>@if ($o->saving)<span class="was">৳{{ number_format($o->old_price) }}</span>@endif</div>
                                    @if ($o->badge)<span class="tag">{{ $o->badge }}</span>@endif
                                </label>
                            @endforeach
                        </div>
                    @endif
                    @php($pickColor = ! empty($product->colors))
                    <div class="d-flex align-items-center gap-3 mb-3 {{ $pickColor ? 'd-none' : '' }}">
                        <span class="fw-semibold">পরিমাণ:</span>
                        <div class="ov-qty">
                            <button type="button" onclick="const i=this.nextElementSibling;i.value=Math.max(1,+i.value-1)" aria-label="Decrease">−</button>
                            <input type="number" name="qty" value="1" min="1" max="99" aria-label="Quantity">
                            <button type="button" onclick="const i=this.previousElementSibling;i.value=Math.min(99,+i.value+1)" aria-label="Increase">+</button>
                        </div>
                    </div>
                    <div class="d-grid gap-2">
                        @if ($pickColor)
                            <a class="btn btn-ov btn-lg" href="{{ route('landing.show', $product) }}#order"><i class="bi bi-palette-fill"></i> কালার বেছে অর্ডার করুন</a>
                        @else
                            <button class="btn btn-ov btn-lg" name="buy_now" value="1" @disabled(! $product->in_stock)><i class="bi bi-bag-check-fill"></i> অর্ডার করুন</button>
                            <button class="btn btn-ov-outline" @disabled(! $product->in_stock)><i class="bi bi-cart-plus"></i> কার্টে যোগ করুন</button>
                        @endif
                        <div class="row g-2">
                            @if ($settings['whatsapp'])
                                <div class="col-sm-6"><a class="btn btn-wa w-100" target="_blank" rel="noopener" href="https://wa.me/{{ $settings['whatsapp'] }}?text={{ rawurlencode('আমি এই পণ্যটি অর্ডার করতে চাই: '.$product->name.' – '.route('product.show', $product)) }}"><i class="bi bi-whatsapp"></i> WhatsApp এ অর্ডার</a></div>
                            @endif
                            <div class="col-sm-6"><a class="btn btn-call w-100" href="tel:{{ $settings['phone'] }}"><i class="bi bi-telephone-fill"></i> কল করুন: <span class="font-en">{{ $settings['phone'] }}</span></a></div>
                            @if ($settings['messenger_url'])
                                <div class="col-12"><a class="btn btn-messenger w-100" target="_blank" rel="noopener" href="{{ $settings['messenger_url'] }}"><i class="bi bi-messenger"></i> মেসেঞ্জারে মেসেজ করুন</a></div>
                            @endif
                        </div>
                    </div>
                </form>

                <table class="ov-info-table w-100 mt-3 small">
                    <tr><td><i class="bi bi-geo-alt text-primary"></i> ঢাকার ভিতরে ডেলিভারি</td><td class="text-end fw-semibold font-en">৳{{ $settings['shipping_inside_dhaka'] }}</td></tr>
                    <tr><td><i class="bi bi-geo text-primary"></i> ঢাকার বাইরে ডেলিভারি</td><td class="text-end fw-semibold font-en">৳{{ $settings['shipping_outside_dhaka'] }}</td></tr>
                    @if ((int) ($settings['free_shipping_min_qty'] ?? 0) > 1)
                        <tr><td><i class="bi bi-gift text-primary"></i> ফ্রি ডেলিভারি</td><td class="text-end fw-semibold">{{ $settings['free_shipping_min_qty'] }}টা বা বেশি পণ্য অর্ডারে</td></tr>
                    @endif
                    @if ((int) $settings['free_shipping_min'] > 0)
                        <tr><td><i class="bi bi-gift text-primary"></i> ফ্রি ডেলিভারি</td><td class="text-end fw-semibold font-en">৳{{ $settings['free_shipping_min'] }}+ অর্ডারে</td></tr>
                    @endif
                    @if ($settings['bkash_number'])
                        <tr><td><i class="bi bi-wallet2 text-primary"></i> বিকাশ নম্বর</td><td class="text-end fw-semibold font-en">{{ $settings['bkash_number'] }}</td></tr>
                    @endif
                </table>
            </div>
        </div>
    </div>

    @if ($product->description || $product->video_url)
        <div class="ov-panel mt-3">
            <h2 class="h5 fw-bold mb-3" style="color: var(--ov-navy)">পণ্যের বিবরণ</h2>
            <div class="ov-desc">{!! clean_html($product->description) !!}</div>
            @if ($product->video_url && ($embed = video_embed_url($product->video_url)))
                <div class="ratio ratio-16x9 mt-3"><iframe src="{{ $embed }}" title="Product video" allowfullscreen loading="lazy"></iframe></div>
            @endif
        </div>
    @endif

    @if ($related->isNotEmpty())
        <section class="mt-4">
            <div class="ov-section-head"><div><h2>আরও পণ্য দেখুন</h2><p>আপনার পছন্দ হতে পারে</p></div></div>
            <div class="ov-grid">
                @foreach ($related as $product_)
                    @include('partials.product-card', ['product' => $product_])
                @endforeach
            </div>
        </section>
    @endif
</div>

<div class="ov-sticky-buy d-md-none">
    <a class="btn btn-call" href="tel:{{ $settings['phone'] }}" style="flex: 0 0 56px"><i class="bi bi-telephone-fill"></i></a>
    @if (! empty($product->colors))
        <a class="btn btn-ov" href="{{ route('landing.show', $product) }}#order"><i class="bi bi-bag-check-fill"></i> অর্ডার করুন</a>
    @else
        <button class="btn btn-ov" form="ov-buy-form" name="buy_now" value="1" @disabled(! $product->in_stock)><i class="bi bi-bag-check-fill"></i> অর্ডার করুন</button>
    @endif
</div>
@endsection

@push('scripts')
<script>
ovTrack('ViewContent', { content_ids: ['{{ $product->id }}'], content_name: @json($product->name), content_type: 'product', value: {{ $product->price }}, currency: 'BDT' });
document.querySelectorAll('#ov-buy-form input[name=offer_id]').forEach(r => r.addEventListener('change', () => {
    const p = +r.dataset.price, o = +r.dataset.old || 0, el = document.getElementById('ov-price');
    el.innerHTML = '<span class="now">৳' + p.toLocaleString('en') + '</span>' + (o > p ? '<span class="was">৳' + o.toLocaleString('en') + '</span><span class="ov-save">সাশ্রয় ৳' + (o - p).toLocaleString('en') + '</span>' : '');
}));
document.getElementById('ov-buy-form').addEventListener('submit', () => ovTrack('AddToCart', { content_ids: ['{{ $product->id }}'], content_type: 'product', currency: 'BDT', value: {{ $product->price }} }));
</script>
@endpush
