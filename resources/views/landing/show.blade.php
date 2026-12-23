@php
    $title = ($product->lp_headline ?: $product->name).' – '.$settings['site_name'];
    $metaDescription = $product->lp_subheadline ?: $product->short_description;
    $ogImage = $product->image_url;
    $offers = $product->sellable_offers;
    $selected = $offers->firstWhere('id', (int) old('offer_id')) ?? $offers->firstWhere('is_default', true) ?? $offers->first();
    $cheapest = $offers->sortBy('price')->first();
    $shipping = ['inside_dhaka' => (int) $settings['shipping_inside_dhaka'], 'outside_dhaka' => (int) $settings['shipping_outside_dhaka']];
    $bullets = $product->lp_bullets ?: [];
    $colors = collect($product->colors ?? [])->filter(fn ($c) => filled($c['name'] ?? null))->values()->all();
    $features = $product->lp_features ?: [
        ['icon' => 'bi-patch-check-fill', 'title' => '১০০% কোয়ালিটি', 'text' => 'যেমন ছবিতে দেখছেন, ঠিক তেমনই পাবেন।'],
        ['icon' => 'bi-cash-coin', 'title' => 'ক্যাশ অন ডেলিভারি', 'text' => 'পণ্য হাতে পেয়ে, দেখে তারপর টাকা দিন।'],
        ['icon' => 'bi-truck', 'title' => 'দ্রুত ডেলিভারি', 'text' => 'ঢাকায় ১–২ দিন, সারা দেশে ২–৪ দিনে।'],
        ['icon' => 'bi-arrow-repeat', 'title' => 'সহজ রিটার্ন', 'text' => 'সমস্যা হলে ৭ দিনের মধ্যে রিটার্ন।'],
    ];
    $faqs = $product->lp_faqs ?: [
        ['q' => 'ডেলিভারি কত দিনে পাব?', 'a' => 'ঢাকার ভিতরে ১–২ দিন, ঢাকার বাইরে ২–৪ দিন।'],
        ['q' => 'টাকা কখন দিতে হবে?', 'a' => 'পণ্য হাতে পেয়ে, দেখে তারপর টাকা দিন (ক্যাশ অন ডেলিভারি)।'],
        ['q' => 'পছন্দ না হলে কী করব?', 'a' => '৭ দিনের মধ্যে সহজ রিটার্ন/এক্সচেঞ্জ সুবিধা আছে।'],
    ];
    $freeMin = (int) $settings['free_shipping_min'];
    $freeQty = (int) ($settings['free_shipping_min_qty'] ?? 0);
@endphp
<!doctype html>
<html lang="bn">
<head>
    @include('partials.head')
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ filemtime(public_path('css/landing.css')) }}">
</head>
<body class="lp">
@if (! empty($settings['gtm_id']))
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $settings['gtm_id'] }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
@endif

<div class="lp-topbar">
    <i class="bi bi-fire"></i> আজকের অফার শেষ হতে বাকি
    <span class="lp-timer font-en" data-countdown><b data-h>00</b>:<b data-m>00</b>:<b data-s>00</b></span>
</div>

<header class="lp-header">
    <div class="container-lg d-flex align-items-center justify-content-between py-2">
        <a href="{{ route('home') }}" class="d-flex align-items-center gap-2" aria-label="{{ $settings['site_name'] }}">
            <img src="{{ asset('images/logo2-256.webp') }}" alt="{{ $settings['site_name'] }}" width="48" height="48">
        </a>
        <a href="tel:{{ $settings['phone'] }}" class="lp-btn-call-pill"><i class="bi bi-telephone-fill"></i> কল করুন</a>
    </div>
</header>

{{-- COVER BANNER --}}
<section class="lp-cover">
    <div class="container-lg">
        @if ($product->lp_cover)
            @php $ver = fn ($f) => ($path = \Illuminate\Support\Facades\Storage::disk('public')->path($f)) && is_file($path) ? '?v=' . substr(md5_file($path), 0, 8) : ''; @endphp
            <div class="lp-cover-photo{{ $product->lp_cover_float ? ' has-float' : '' }}">
                <picture>
                    @if ($product->lp_cover_mobile)<source media="(max-width: 767.98px)" srcset="{{ \App\Models\Product::url($product->lp_cover_mobile) }}{{ $ver($product->lp_cover_mobile) }}">@endif
                    <img src="{{ \App\Models\Product::url($product->lp_cover) }}{{ $ver($product->lp_cover) }}" alt="{{ $product->lp_headline ?: $product->name }}" width="1600" height="780">
                </picture>
                @if ($product->lp_cover_float)
                    <picture class="lp-cover-float" aria-hidden="true">
                        @if ($product->lp_cover_float_mobile)<source media="(max-width: 767.98px)" srcset="{{ \App\Models\Product::url($product->lp_cover_float_mobile) }}{{ $ver($product->lp_cover_float_mobile) }}">@endif
                        <img src="{{ \App\Models\Product::url($product->lp_cover_float) }}{{ $ver($product->lp_cover_float) }}" alt="" width="1600" height="780">
                    </picture>
                @endif
                @if ($product->lp_cover_text)
                    <div class="lp-cover-text">
                        <span class="tag"><i class="bi bi-fire"></i> আজকের স্পেশাল অফার</span>
                        <div class="h">{{ $product->lp_headline ?: $product->name }}</div>
                        <div class="sub">
                            @if ($freeQty > 1)<span><i class="bi bi-truck"></i> {{ $freeQty === 2 ? '২' : $freeQty }}টা নিলে ফ্রি ডেলিভারি</span>@endif
                            <span><i class="bi bi-cash-coin"></i> ক্যাশ অন ডেলিভারি</span>
                        </div>
                        <a href="#order" class="lp-cta mt-3"><span>এখনই অর্ডার করুন</span><i class="bi bi-arrow-right-circle-fill fs-4"></i></a>
                    </div>
                @endif
            </div>
        @else
            <div class="lp-cover-art">
                <div class="txt">
                    <span class="tag"><i class="bi bi-fire"></i> আজকের স্পেশাল অফার</span>
                    <div class="h">{{ $product->lp_headline ?: $product->name }}</div>
                    <div class="sub">
                        <span>মাত্র <b class="font-en">৳{{ number_format($cheapest->price) }}</b> থেকে</span>
                        @if ($freeQty > 1)<span><i class="bi bi-truck"></i> {{ $freeQty === 2 ? '২' : $freeQty }}টা নিলে ফ্রি ডেলিভারি</span>@endif
                        <span><i class="bi bi-cash-coin"></i> ক্যাশ অন ডেলিভারি</span>
                    </div>
                </div>
                <span class="b1"></span><span class="b2"></span><span class="b3"></span>
            </div>
        @endif
    </div>
</section>

{{-- HERO: product photos + package & colour picker --}}
<section class="lp-hero" id="order">
    <div class="container-lg">
        <form method="post" action="{{ route('landing.order', $product) }}" id="lp-form" autocomplete="off" data-ov-order="{{ $product->id }}">
            @csrf
            <input type="hidden" name="qty" value="1">
            <input type="text" name="website" tabindex="-1" autocomplete="off" class="d-none" aria-hidden="true">
            <div class="row g-4 align-items-start">
                <div class="col-lg-6">
                    @php($photos = $product->gallery_urls)
                    <div class="lp-photos">
                        <div class="main" id="lp-main" style="--bg: url('{{ $photos[0] }}')">
                            <img id="lp-main-img" src="{{ $photos[0] }}" alt="{{ $product->name }}" width="700" height="875">
                            @if (count($photos) > 1)
                                <button type="button" class="nav prev" data-go="-1" aria-label="আগের ছবি"><i class="bi bi-chevron-left"></i></button>
                                <button type="button" class="nav next" data-go="1" aria-label="পরের ছবি"><i class="bi bi-chevron-right"></i></button>
                                <span class="count font-en"><span id="lp-photo-n">1</span>/{{ count($photos) }}</span>
                            @endif
                        </div>
                        @if (count($photos) > 1)
                            <div class="thumbs">
                                @foreach ($photos as $url)
                                    <button type="button" class="{{ $loop->first ? 'active' : '' }}" data-src="{{ $url }}" aria-label="ছবি {{ $loop->iteration }}"><img src="{{ $url }}" alt="" loading="lazy" width="80" height="80"></button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="lp-order lp-pick">
                        <h1 class="lp-pick-title">{{ $product->lp_headline ?: $product->name }}</h1>
                        <div class="lp-price font-en mt-0 mb-3">
                            <span class="now">৳{{ number_format($cheapest->price) }}</span>
                            @if ($cheapest->old_price > $cheapest->price)
                                <span class="was">৳{{ number_format($cheapest->old_price) }}</span>
                                <span class="off">৳{{ number_format($cheapest->old_price - $cheapest->price) }} সাশ্রয়</span>
                            @endif
                        </div>
                        <div class="lp-step"><span>১</span> প্যাকেজ বেছে নিন</div>
                        <div class="d-grid gap-3 lp-offers">
                            @foreach ($offers as $o)
                                @php($pcs = max(1, (int) $o->quantity))
                                <label class="lp-offer {{ $o->free_delivery ? 'is-free' : '' }}">
                                    @if ($o->free_delivery)<span class="lp-free-tag"><i class="bi bi-truck"></i> ফ্রি ডেলিভারি</span>@endif
                                    <input type="radio" name="offer_id" value="{{ $o->id }}" data-price="{{ $o->price }}" data-pieces="{{ $pcs }}" data-free="{{ $o->free_delivery ? 1 : 0 }}" data-label="{{ $o->label }}" @checked($o === $selected || ($o->id && $selected && $o->id === $selected->id))>
                                    @if ($product->image)
                                        <img src="{{ $product->image_url }}" alt="" width="56" height="56">
                                    @else
                                        <span class="lp-pcs font-en">{{ $pcs }}<small>পিস</small></span>
                                    @endif
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="lbl">{{ $o->label }}@if ($pcs > 1) <span class="lp-each font-en">(৳{{ number_format(round($o->price / $pcs)) }}/পিস)</span>@endif</div>
                                        <div class="price font-en"><span class="now">৳{{ number_format($o->price) }}</span>@if ($o->old_price > $o->price)<span class="was">৳{{ number_format($o->old_price) }}</span>@endif</div>
                                        @if ($o->badge)<span class="lp-badge">{{ $o->badge }}</span>@endif
                                    </div>
                                    <span class="lp-check"><i class="bi bi-check-lg"></i></span>
                                </label>
                            @endforeach
                        </div>
                        <button type="button" class="lp-upsell d-none" id="lp-upsell"><i class="bi bi-gift-fill"></i> <span></span> <b>নিন <i class="bi bi-arrow-right"></i></b></button>

                        @if ($colors)
                            <div class="lp-colors" id="lp-colors">
                                <div class="lp-colors-head">
                                    <span><i class="bi bi-palette-fill"></i> কালার বাছুন</span>
                                    <span class="lp-color-need" id="lp-color-need"></span>
                                </div>
                                @foreach ($colors as $c)
                                    <div class="lp-color" data-color="{{ $c['name'] }}" @if (! empty($c['image'])) data-img="{{ \App\Models\Product::url($c['image']) }}" @endif>
                                        <span class="sw" style="--c: {{ preg_match('/^#[0-9a-fA-F]{3,8}$/', $c['hex'] ?? '') ? $c['hex'] : '#22c4f0' }}"></span>
                                        <span class="nm">{{ $c['name'] }}</span>
                                        <div class="lp-qty">
                                            <button type="button" data-c="-1" aria-label="{{ $c['name'] }} কমান">−</button>
                                            <input type="number" name="colors[{{ $c['name'] }}]" value="{{ $loop->first ? max(1, (int) $selected->quantity) : 0 }}" min="0" readonly aria-label="{{ $c['name'] }}">
                                            <button type="button" data-c="1" aria-label="{{ $c['name'] }} বাড়ান"><i class="bi bi-plus-lg"></i></button>
                                        </div>
                                    </div>
                                @endforeach
                                @error('colors')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                            </div>
                        @endif
                        <a href="#lp-info" class="lp-cta w-100 mt-3 d-lg-none"><span>পরের ধাপ: আপনার তথ্য</span><b class="font-en lp-total-chip">৳0</b></a>
                    </div>
                </div>
            </div>

            <div class="lp-order mt-4" id="lp-info">
                <div class="row g-4">
                    <div class="col-lg-7">
                        <div class="lp-step"><span>২</span> আপনার তথ্য</div>
                        @include('partials.customer-fields')
                    </div>
                    <div class="col-lg-5">
                        <div class="lp-step"><span>৩</span> অর্ডার সারাংশ</div>
                        <div class="lp-summary">
                            <div class="pb-2 mb-2 border-bottom small">
                                <div class="fw-semibold">{{ $product->lp_headline ?: $product->name }}</div>
                                <span class="text-muted" id="lp-sum-label">{{ $selected->label }}</span>
                                <div class="text-muted" id="lp-sum-colors"></div>
                            </div>
                            <div class="row-line"><span>সাবটোটাল</span><span class="font-en" id="lp-sub">৳0</span></div>
                            <div class="row-line"><span>ডেলিভারি চার্জ</span><span class="font-en" id="lp-ship">৳0</span></div>
                            <div class="row-line grand"><span>সর্বমোট</span><span class="font-en" id="lp-total">৳0</span></div>
                        </div>
                        <button class="lp-cta w-100 mt-3" id="lp-submit"><span><i class="bi bi-bag-check-fill"></i> অর্ডার কনফার্ম করুন</span><b class="font-en lp-total-chip" id="lp-total-btn">৳0</b></button>
                        <p class="small text-muted text-center mt-2 mb-0"><i class="bi bi-shield-lock"></i> আপনার তথ্য সম্পূর্ণ নিরাপদ · পণ্য হাতে পেয়ে টাকা দিন</p>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>

{{-- ABOUT THE PRODUCT --}}
<section class="lp-section pb-0">
    <div class="container-lg">
        <div class="lp-intro">
                    <span class="lp-pill"><i class="bi bi-patch-check-fill"></i> ১০০% গ্যারান্টি · ক্যাশ অন ডেলিভারি</span>
                    <h2 class="lp-title">{{ $product->lp_headline ?: $product->name }}</h2>
                    @if ($product->lp_subheadline)<p class="lp-lead">{{ $product->lp_subheadline }}</p>@endif
                    @if ($bullets)
                        <ul class="lp-bullets mt-3">
                            @foreach ($bullets as $b)<li>{{ $b }}</li>@endforeach
                        </ul>
                    @endif
                    <div class="lp-mini-trust">
                        <span><i class="bi bi-cash-coin"></i> ক্যাশ অন ডেলিভারি</span>
                        <span><i class="bi bi-truck"></i> ২টা বা বেশি নিলে ফ্রি ডেলিভারি</span>
                        <span><i class="bi bi-arrow-repeat"></i> ৭ দিনে রিটার্ন</span>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <a href="tel:{{ $settings['phone'] }}" class="lp-btn-call"><i class="bi bi-telephone-fill"></i> কল করে অর্ডার</a>
                        @if ($settings['whatsapp'])<a href="https://wa.me/{{ $settings['whatsapp'] }}?text={{ rawurlencode('আমি অর্ডার করতে চাই: '.$product->name) }}" class="lp-btn-wa" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> WhatsApp</a>@endif
                    </div>

        </div>
    </div>
</section>

{{-- WHY SPECIAL --}}
<section class="lp-section">
    <div class="container-lg">
        <div class="text-center mb-4">
            <h2 class="lp-h2">কেন এটি স্পেশাল?</h2>
            <p class="lp-sub mb-0">প্রতিদিনের ব্যবহারে আরাম, মান ও নির্ভরযোগ্যতা</p>
        </div>
        <div class="row g-3">
            @foreach ($features as $f)
                <div class="col-6 col-lg-3">
                    <div class="lp-feature f{{ $loop->index % 4 }}">
                        <span class="ic"><i class="bi {{ $f['icon'] ?? 'bi-star-fill' }}"></i></span>
                        <h3>{{ $f['title'] ?? '' }}</h3>
                        <p>{{ $f['text'] ?? '' }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- HOW TO ORDER (structure from 21st.dev "How It Works Steps") --}}
<section class="lp-section lp-steps-sec">
    <div class="container-lg">
        <div class="text-center mb-4">
            <span class="lp-kicker">কীভাবে অর্ডার করবেন</span>
            <h2 class="lp-h2 mt-1">মাত্র ৪ ধাপে অর্ডার</h2>
        </div>
        <ol class="lp-steps">
            <li><span class="n">১</span><div><h3>প্যাকেজ ও কালার বাছুন</h3><p>পছন্দের অফার আর কালার সিলেক্ট করুন</p></div></li>
            <li><span class="n">২</span><div><h3>নাম, নম্বর ও ঠিকানা দিন</h3><p>অগ্রিম টাকা লাগবে না, ৩০ সেকেন্ডেই শেষ</p></div></li>
            <li><span class="n">৩</span><div><h3>ফোনে কনফার্মেশন</h3><p>আমাদের টিম কল করে অর্ডার কনফার্ম করবে</p></div></li>
            <li><span class="n">৪</span><div><h3>হাতে পেয়ে টাকা দিন</h3><p>পণ্য দেখে ক্যাশ অন ডেলিভারিতে পেমেন্ট</p></div></li>
        </ol>
        <div class="text-center mt-4">
            <a href="#order" class="lp-cta lp-steps-cta"><span>এখনই অর্ডার করুন</span><i class="bi bi-arrow-up-circle-fill fs-4"></i></a>
        </div>
    </div>
</section>

{{-- SPECS / DESCRIPTION --}}
@if ($product->lp_specs || $product->description)
    <section class="lp-section pt-0">
        <div class="container-lg">
            <div class="lp-specs">
                <div class="row g-4 align-items-center">
                    @if ($product->image)
                        <div class="col-md-5">
                            @if ($product->lp_spec_image)
                                @php($specPath = \Illuminate\Support\Facades\Storage::disk('public')->path($product->lp_spec_image))
                                <div class="lp-specs-img is-photo"><img src="{{ \App\Models\Product::url($product->lp_spec_image) }}{{ is_file($specPath) ? '?v=' . substr(md5_file($specPath), 0, 8) : '' }}" alt="{{ $product->name }}" loading="lazy"></div>
                            @else
                                <div class="lp-specs-img"><img src="{{ $product->gallery_urls[1] ?? $product->image_url }}" alt="{{ $product->name }}" loading="lazy"></div>
                            @endif
                        </div>
                    @endif
                    <div class="{{ $product->image ? 'col-md-7' : 'col-lg-10 mx-auto' }}">
                        <h2 class="lp-h2 text-white mb-3">{{ $product->lp_specs ? 'স্পেসিফিকেশন' : 'পণ্যের বিবরণ' }}</h2>
                        @if ($product->lp_specs)
                            <table class="w-100">
                                @foreach ($product->lp_specs as $s)
                                    <tr><td>{{ $s['label'] }}</td><td>{{ $s['value'] }}</td></tr>
                                @endforeach
                                @if ($colors)
                                    <tr><td>কালার</td><td>{{ collect($colors)->pluck('name')->implode(', ') }}</td></tr>
                                @endif
                            </table>
                        @else
                            <div class="lp-desc">{!! clean_html(\Illuminate\Support\Str::limit(strip_tags($product->description, '<p><br><ul><li><strong><b>'), 1200)) !!}</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
@endif


@if ($product->video_url && ($embed = video_embed_url($product->video_url)))
    <section class="lp-section pt-0">
        <div class="container-lg" style="max-width: 860px">
            <div class="ratio ratio-16x9 rounded-4 overflow-hidden shadow-sm"><iframe src="{{ $embed }}" title="Video" allowfullscreen loading="lazy"></iframe></div>
        </div>
    </section>
@endif

{{-- FAQ + CONTACT --}}
<section class="lp-section pt-0">
    <div class="container-lg" style="max-width: 860px">
        <h2 class="lp-h2 text-center mb-3">সাধারণ প্রশ্ন</h2>
        <div class="accordion lp-faq mb-4" id="lp-faq">
            @foreach ($faqs as $f)
                <div class="accordion-item">
                    <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq{{ $loop->index }}">{{ $f['q'] }}</button></h3>
                    <div id="faq{{ $loop->index }}" class="accordion-collapse collapse" data-bs-parent="#lp-faq"><div class="accordion-body small">{{ $f['a'] }}</div></div>
                </div>
            @endforeach
        </div>
        <div class="row g-2">
            <div class="col-sm-6"><a href="tel:{{ $settings['phone'] }}" class="lp-btn-call w-100"><i class="bi bi-telephone-fill"></i> কল করে অর্ডার করুন</a></div>
            @if ($settings['whatsapp'])<div class="col-sm-6"><a href="https://wa.me/{{ $settings['whatsapp'] }}?text={{ rawurlencode('আমি অর্ডার করতে চাই: '.$product->name) }}" class="lp-btn-wa w-100" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> WhatsApp এ অর্ডার</a></div>@endif
            @if ($settings['facebook_url'])<div class="col-12"><a href="{{ $settings['facebook_url'] }}" class="lp-btn-fb w-100" target="_blank" rel="noopener"><i class="bi bi-facebook"></i> আমাদের ফেসবুক পেজ দেখুন</a></div>@endif
        </div>
    </div>
</section>

<footer class="lp-footer text-center">
    <img src="{{ asset('images/logo2-256.webp') }}" alt="" width="52" height="52" class="mb-2">
    <div class="fw-bold">{{ $settings['site_name'] }}</div>
    <div class="small">{{ $settings['address'] }} · <a href="tel:{{ $settings['phone'] }}" class="font-en">{{ $settings['phone'] }}</a></div>
    @if ($settings['facebook_url'])<div class="small mt-1"><a href="{{ $settings['facebook_url'] }}" target="_blank" rel="noopener"><i class="bi bi-facebook"></i> Facebook</a></div>@endif
    <div class="small mt-1 font-en">© {{ date('Y') }} {{ $settings['site_name'] }}</div>
</footer>

<div class="lp-sticky d-lg-none">
    <a href="tel:{{ $settings['phone'] }}" class="lp-call-round" aria-label="Call"><i class="bi bi-telephone-fill"></i></a>
    <a href="#lp-info" class="lp-cta flex-grow-1"><span>অর্ডার করুন</span><b class="font-en lp-total-chip">৳{{ number_format($cheapest->price) }}</b></a>
</div>

<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}" defer></script>
<script>
ovTrack('ViewContent', { content_ids: ['{{ $product->id }}'], content_name: @json($product->name), content_type: 'product', value: {{ $cheapest->price }}, currency: 'BDT' });
(function () {
    const form = document.getElementById('lp-form');
    const freeMin = {{ $freeMin }}, freeQty = {{ $freeQty }}, productFree = {{ $product->free_delivery ? 'true' : 'false' }};
    const fmt = n => '৳' + n.toLocaleString('en');
    const bn = n => String(n).replace(/\d/g, d => '০১২৩৪৫৬৭৮৯'[d]);
    const colorRows = [...form.querySelectorAll('.lp-color')];
    const needEl = document.getElementById('lp-color-need');
    let tracked = false;
    const offer = () => form.querySelector('input[name=offer_id]:checked') || form.querySelector('input[name=offer_id]');
    const pieces = () => +offer().dataset.pieces || 1;
    const count = r => +r.querySelector('input').value || 0;
    const setCount = (r, n) => { r.querySelector('input').value = n; };
    const colorSum = () => colorRows.reduce((a, r) => a + count(r), 0);

    // Keep the colour total equal to the pieces in the chosen package
    function fitColors() {
        if (!colorRows.length) return;
        let diff = pieces() - colorSum();
        if (diff > 0) {
            const r = colorRows.find(x => count(x) > 0) || colorRows[0];
            setCount(r, count(r) + diff);
        }
        for (let i = colorRows.length - 1; i >= 0 && diff < 0; i--) {
            const take = Math.min(count(colorRows[i]), -diff);
            setCount(colorRows[i], count(colorRows[i]) - take); diff += take;
        }
    }
    function colorsOk() { return !colorRows.length || colorSum() === pieces(); }
    function colorText() {
        return colorRows.filter(r => count(r) > 0).map(r => r.dataset.color + ' ×' + count(r)).join(', ');
    }
    function paintColors() {
        if (!colorRows.length) return;
        const left = pieces() - colorSum();
        colorRows.forEach(r => {
            r.classList.toggle('on', count(r) > 0);
            r.querySelector('[data-c="-1"]').disabled = count(r) === 0;
        });
        needEl.classList.toggle('bad', left !== 0);
        needEl.textContent = left > 0 ? 'আরও ' + bn(left) + 'টা কালার বাছুন' : (left < 0 ? bn(-left) + 'টা কমান' : '✓ ' + bn(pieces()) + 'টা কালার বাছা হয়েছে');
        document.getElementById('lp-sum-colors').textContent = colorText() ? 'কালার: ' + colorText() : '';
    }
    colorRows.forEach(r => r.addEventListener('click', e => {
        const b = e.target.closest('button[data-c]');
        if (!b) return;
        if (b.dataset.c === '-1') { if (count(r) > 0) setCount(r, count(r) - 1); }
        else {
            if (colorSum() >= pieces()) {
                // full: move one piece over from the colour that has the most
                const from = colorRows.filter(x => x !== r && count(x) > 0).sort((x, y) => count(y) - count(x))[0];
                if (!from) return;
                setCount(from, count(from) - 1);
            }
            setCount(r, count(r) + 1);
        }
        paintColors();
    }));

    function recalc() {
        const o = offer();
        const z = form.querySelector('input[name=shipping_zone]:checked');
        const sub = +o.dataset.price;
        const free = o.dataset.free === '1' || productFree || (freeMin > 0 && sub >= freeMin) || (freeQty > 0 && pieces() >= freeQty);
        const ship = free ? 0 : (z ? +z.dataset.shipping : 0);
        document.getElementById('lp-sub').textContent = fmt(sub);
        document.getElementById('lp-ship').textContent = ship ? fmt(ship) : 'ফ্রি';
        document.getElementById('lp-total').textContent = fmt(sub + ship);
        document.querySelectorAll('.lp-total-chip').forEach(el => { el.textContent = fmt(sub + ship); });
        document.getElementById('lp-sum-label').textContent = o.dataset.label;
        form.querySelectorAll('.ov-zone input').forEach(r => r.nextElementSibling.querySelector('small').textContent = free ? 'ফ্রি' : (r.dataset.shipping > 0 ? fmt(+r.dataset.shipping) : 'ফ্রি'));
        paintColors();
        upsell(sub + ship);
        document.querySelectorAll('.lp-total-chip').forEach(el => { el.classList.remove('bump'); void el.offsetWidth; el.classList.add('bump'); });
        return sub + ship;
    }
    // "Add ৳X more for one more piece + free delivery" nudge while a single piece is chosen
    const upBtn = document.getElementById('lp-upsell');
    let upTarget = null;
    function upsell(total) {
        const o = offer();
        upTarget = [...form.querySelectorAll('input[name=offer_id]')].find(r => r.dataset.free === '1' && +r.dataset.pieces === pieces() + 1);
        const show = upTarget && o.dataset.free !== '1';
        upBtn.classList.toggle('d-none', !show);
        if (show) upBtn.querySelector('span').textContent = 'আর মাত্র ' + fmt(+upTarget.dataset.price - total).replace(/\d/g, d => '০১২৩৪৫৬৭৮৯'[d]) + ' দিলে ' + bn(+upTarget.dataset.pieces) + 'টা + ফ্রি ডেলিভারি';
    }
    upBtn.addEventListener('click', () => { if (upTarget) { upTarget.checked = true; upTarget.dispatchEvent(new Event('change', { bubbles: true })); upTarget.closest('.lp-offer').animate([{ transform: 'scale(.97)' }, { transform: 'scale(1)' }], { duration: 250 }); } });

    // Fade sections in as they scroll into view
    if ('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const els = document.querySelectorAll('.lp-intro, .lp-section h2, .lp-section .col-6, .lp-steps li, .lp-specs-img, .lp-specs, .accordion-item');
        const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }), { rootMargin: '0px 0px -8% 0px' });
        els.forEach((el, i) => { el.classList.add('lp-rv'); el.style.transitionDelay = (i % 4) * 70 + 'ms'; io.observe(el); });
    }
    form.querySelectorAll('input[name=offer_id]').forEach(r => r.addEventListener('change', () => { fitColors(); recalc(); }));
    form.addEventListener('change', recalc);
    // Block the order (both here and in the static-site script) until the colours add up
    form.addEventListener('submit', e => {
        if (colorsOk()) return;
        e.preventDefault(); e.stopImmediatePropagation();
        paintColors();
        document.getElementById('lp-colors').scrollIntoView({ behavior: 'smooth', block: 'center' });
    }, true);
    form.addEventListener('focusin', () => { if (!tracked) { tracked = true; ovTrack('InitiateCheckout', { value: recalc(), currency: 'BDT', content_ids: ['{{ $product->id }}'] }); } });
    @unless (static_site())
    form.addEventListener('submit', e => {
        const b = document.getElementById('lp-submit');
        if (b.disabled) { e.preventDefault(); return; }
        b.disabled = true; b.innerHTML = '<span class="spinner-border spinner-border-sm"></span> অপেক্ষা করুন...';
    });
    @endunless
    form.querySelectorAll('input[name=payment_method]').forEach(r => r.addEventListener('change', () => document.getElementById('ov-trx')?.classList.toggle('d-none', r.value === 'cod')));
    fitColors(); recalc();
    // Photo viewer: thumbnails, arrows, swipe, and the picked colour's photo comes to the front
    const thumbs = [...document.querySelectorAll('.lp-photos .thumbs button')];
    const photos = thumbs.map(t => t.dataset.src);
    const mainBox = document.getElementById('lp-main'), mainImg = document.getElementById('lp-main-img');
    let shown = 0;
    function showPhoto(i) {
        if (!photos.length) return;
        shown = (i + photos.length) % photos.length;
        mainImg.src = photos[shown];
        mainBox.style.setProperty('--bg', `url('${photos[shown]}')`);
        thumbs.forEach((t, k) => t.classList.toggle('active', k === shown));
        const n = document.getElementById('lp-photo-n'); if (n) n.textContent = shown + 1;
    }
    // photos of the frame's shape (4:5) fill it; photos of another shape are shown whole on a blurred fill
    function fitPhoto() {
        if (!mainImg || !mainImg.naturalWidth) return;
        const r = mainImg.naturalWidth / mainImg.naturalHeight, box = mainBox.clientWidth / mainBox.clientHeight;
        mainImg.classList.toggle('fill', Math.abs(r - box) / box < .15);
    }
    if (mainImg) { mainImg.addEventListener('load', fitPhoto); fitPhoto(); }
    thumbs.forEach((t, k) => t.addEventListener('click', () => showPhoto(k)));
    mainBox.querySelectorAll('[data-go]').forEach(b => b.addEventListener('click', () => showPhoto(shown + (+b.dataset.go))));
    let touchX = null;
    mainBox.addEventListener('touchstart', e => { touchX = e.touches[0].clientX; }, { passive: true });
    mainBox.addEventListener('touchend', e => {
        if (touchX === null) return;
        const dx = e.changedTouches[0].clientX - touchX; touchX = null;
        if (Math.abs(dx) > 40) showPhoto(shown + (dx < 0 ? 1 : -1));
    });
    // picking a colour brings its photo to the front - not on phones, where the photo is out of view
    colorRows.forEach(r => r.addEventListener('click', e => {
        if (window.matchMedia('(max-width: 767.98px)').matches) return;
        if (!r.dataset.img || (e.target.closest('[data-c="-1"]'))) return;
        const k = photos.indexOf(r.dataset.img);
        if (k >= 0) showPhoto(k);
    }));
    // Browsers may restore an earlier choice after load or on Back: re-sync then
    window.addEventListener('pageshow', () => { fitColors(); recalc(); });
    setTimeout(() => { fitColors(); recalc(); }, 0);
    // Daily countdown to midnight (Dhaka time) for "today's offer"
    const cd = document.querySelector('[data-countdown]');
    if (cd) {
        const tick = () => {
            const now = new Date(), dhaka = new Date(now.getTime() + (now.getTimezoneOffset() + 360) * 60000);
            const left = Math.max(0, 86400 - (dhaka.getHours() * 3600 + dhaka.getMinutes() * 60 + dhaka.getSeconds()));
            const pad = n => String(n).padStart(2, '0');
            cd.querySelector('[data-h]').textContent = pad(Math.floor(left / 3600));
            cd.querySelector('[data-m]').textContent = pad(Math.floor(left % 3600 / 60));
            cd.querySelector('[data-s]').textContent = pad(left % 60);
        };
        tick(); setInterval(tick, 1000);
    }
    @if ($errors->any())
        document.getElementById('{{ $errors->has('colors') ? 'lp-colors' : 'lp-info' }}')?.scrollIntoView();
    @endif
})();
</script>
</body>
</html>
