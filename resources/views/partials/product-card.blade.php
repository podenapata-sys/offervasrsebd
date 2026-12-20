@php($free = $product->free_delivery)
<div class="ov-card" data-price="{{ $product->price }}" data-id="{{ $product->id }}">
    <div class="badges">
        @if ($product->discount)
            <span class="ov-badge-off">৳{{ number_format($product->discount) }} ছাড়</span>
        @else
            <span></span>
        @endif
        @if ($free)
            <span class="ov-badge-free"><i class="bi bi-truck"></i> ফ্রি</span>
        @endif
    </div>
    <a class="img" href="{{ route('product.show', $product) }}">
        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy" decoding="async" width="400" height="400">
    </a>
    <div class="body">
        <a class="name" href="{{ route('product.show', $product) }}">{{ $product->name }}</a>
        <div class="price font-en">
            <span class="now">৳{{ number_format($product->price) }}</span>
            @if ($product->discount)<span class="was">৳{{ number_format($product->old_price) }}</span>@endif
        </div>
        <div class="actions">
            @if (! empty($product->colors))
                <a class="btn btn-ov w-100" href="{{ route('landing.show', $product) }}#order"><i class="bi bi-bag-check-fill"></i> অর্ডার করুন</a>
            @else
            <form method="post" action="{{ route('cart.add', $product) }}" data-ov-add="{{ $product->id }}" onsubmit="ovTrack('AddToCart', {content_ids: ['{{ $product->id }}'], content_type: 'product', value: {{ $product->price }}, currency: 'BDT'})">
                @csrf
                <input type="hidden" name="buy_now" value="1">
                <button class="btn btn-ov w-100"><i class="bi bi-bag-check-fill"></i> অর্ডার করুন</button>
            </form>
            @endif
            <a class="btn btn-ov-outline w-100" href="{{ route('product.show', $product) }}">বিস্তারিত দেখুন</a>
        </div>
    </div>
</div>
