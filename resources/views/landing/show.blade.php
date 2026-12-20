@php
    $title = ($product->lp_headline ?: $product->name).' – '.$settings['site_name'];
    $metaDescription = $product->lp_subheadline ?: $product->short_description;
    $ogImage = $product->image_url;
    $offers = $product->sellable_offers;
    $selected = $offers->firstWhere('id', (int) old('offer_id')) ?? $offers->firstWhere('is_default', true) ?? $offers->first();
    $cheapest = $offers->sortBy('price')->first();
    $shipping = ['inside_dhaka' => (int) $settings['shipping_inside_dhaka'], 'outside_dhaka' => (int) $settings['shipping_outside_dhaka']];
    $bullets = $product->lp_bullets ?: [];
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
            <img src="{{ asset('images/logo-256.webp') }}" alt="{{ $settings['site_name'] }}" width="48" height="48">
        </a>
        <a href="tel:{{ $settings['phone'] }}" class="lp-btn-call-pill"><i class="bi bi-telephone-fill"></i> কল করুন</a>
    </div>
</header>

{{-- HERO --}}
<section class="lp-hero">
    <div class="container-lg">
        <div class="row g-4 align-items-center">
            <div class="col-lg-6 order-2 order-lg-1">
                <span class="lp-pill"><i class="bi bi-patch-check-fill"></i> ১০০% গ্যারান্টি · ক্যাশ অন ডেলিভারি</span>
                <h1 class="lp-title">{{ $product->lp_headline ?: $product->name }}</h1>
                @if ($product->lp_subheadline)<p class="lp-lead">{{ $product->lp_subheadline }}</p>@endif
                @if ($bullets)
                    <ul class="lp-bullets">
                        @foreach ($bullets as $b)<li>{{ $b }}</li>@endforeach
                    </ul>
                @endif
                <div class="lp-price font-en">
                    <span class="now">৳{{ number_format($cheapest->price) }}</span>
                    @if ($cheapest->old_price > $cheapest->price)
                        <span class="was">৳{{ number_format($cheapest->old_price) }}</span>
                        <span class="off">৳{{ number_format($cheapest->old_price - $cheapest->price) }} সাশ্রয়</span>
                    @endif
                </div>
                <div class="d-flex align-items-center gap-2 mt-3">
                    <a href="#order" class="lp-cta"><span>এখনই অর্ডার করুন</span><b class="font-en">৳{{ number_format($cheapest->price) }}</b></a>
                    <a href="tel:{{ $settings['phone'] }}" class="lp-call-round" aria-label="Call"><i class="bi bi-telephone-fill"></i></a>
                </div>
                <div class="lp-mini-trust">
                    <span><i class="bi bi-cash-coin"></i> ক্যাশ অন ডেলিভারি</span>
                    <span><i class="bi bi-truck"></i> সারা দেশে ডেলিভারি</span>
                </div>
            </div>
            <div class="col-lg-6 order-1 order-lg-2">
                <div class="lp-hero-img">
                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" width="700" height="700">
                    <span class="chip c1">❄️ শীতে উষ্ণ আরাম</span>
                    <span class="chip c2">🧡 নরম ও আরামদায়ক</span>
                </div>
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

{{-- SPECS / DESCRIPTION --}}
@if ($product->lp_specs || $product->description)
    <section class="lp-section pt-0">
        <div class="container-lg">
            <div class="lp-specs">
                <div class="row g-4 align-items-center">
                    <div class="col-md-5">
                        <div class="lp-specs-img"><img src="{{ $product->gallery_urls[1] ?? $product->image_url }}" alt="{{ $product->name }}" loading="lazy"></div>
                    </div>
                    <div class="col-md-7">
                        <h2 class="lp-h2 text-white mb-3">{{ $product->lp_specs ? 'স্পেসিফিকেশন' : 'পণ্যের বিবরণ' }}</h2>
                        @if ($product->lp_specs)
                            <table class="w-100">
                                @foreach ($product->lp_specs as $s)
                                    <tr><td>{{ $s['label'] }}</td><td>{{ $s['value'] }}</td></tr>
                                @endforeach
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

@if (count($product->gallery_urls) > 2)
    <section class="lp-section pt-0">
        <div class="container-lg">
            <div class="lp-gallery">
                @foreach (array_slice($product->gallery_urls, 1) as $url)<img src="{{ $url }}" alt="" loading="lazy">@endforeach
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

{{-- ORDER --}}
<section class="lp-section lp-order-wrap" id="order">
    <div class="container-lg">
        <div class="text-center mb-3">
            <h2 class="lp-h2">আজই অর্ডার করুন</h2>
            <p class="lp-sub">অর্ডার কনফার্ম করতে নিচের ফর্মটি পূরণ করুন — আমরা কল করে নিশ্চিত করব</p>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                <span class="lp-chip"><i class="bi bi-cash-coin"></i> ক্যাশ অন ডেলিভারি</span>
                <span class="lp-chip"><i class="bi bi-truck"></i> দ্রুত ডেলিভারি</span>
                <span class="lp-chip"><i class="bi bi-telephone"></i> কল করে অর্ডার</span>
            </div>
        </div>

        <form method="post" action="{{ route('landing.order', $product) }}" id="lp-form" class="lp-order" data-ov-order="{{ $product->id }}">
            @csrf
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="lp-step"><span>১</span> প্যাকেজ বেছে নিন <small>পছন্দের প্যাকেজে ক্লিক করুন</small></div>
                    <div class="d-grid gap-3 mb-3 lp-offers">
                        @foreach ($offers as $o)
                            <label class="lp-offer {{ $o->free_delivery ? 'is-free' : '' }}">
                                @if ($o->free_delivery)<span class="lp-free-tag"><i class="bi bi-truck"></i> ফ্রি ডেলিভারি</span>@endif
                                <input type="radio" name="offer_id" value="{{ $o->id }}" data-price="{{ $o->price }}" data-pieces="{{ max(1, (int) $o->quantity) }}" data-free="{{ $o->free_delivery ? 1 : 0 }}" data-label="{{ $o->label }}" @checked($o === $selected || ($o->id && $selected && $o->id === $selected->id))>
                                <img src="{{ $product->image_url }}" alt="" width="56" height="56">
                                <div class="flex-grow-1 min-w-0">
                                    <div class="lbl">{{ $product->lp_headline ?: $product->name }}@if ($offers->count() > 1 || $o->id) <span class="text-muted">({{ $o->label }})</span>@endif</div>
                                    <div class="price font-en"><span class="now">৳{{ number_format($o->price) }}</span>@if ($o->old_price > $o->price)<span class="was">৳{{ number_format($o->old_price) }}</span>@endif</div>
                                    @if ($o->badge)<span class="lp-badge">{{ $o->badge }}</span>@endif
                                </div>
                                <span class="lp-check"><i class="bi bi-check-lg"></i></span>
                            </label>
                        @endforeach
                    </div>
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <span class="fw-semibold">পরিমাণ:</span>
                        <div class="lp-qty">
                            <button type="button" data-step="-1" aria-label="Decrease">−</button>
                            <input type="number" name="qty" id="lp-qty" value="{{ old('qty', 1) }}" min="1" max="20" aria-label="Quantity">
                            <button type="button" data-step="1" aria-label="Increase">+</button>
                        </div>
                    </div>

                    <div class="lp-step"><span>২</span> আপনার তথ্য</div>
                    @include('partials.customer-fields')
                    <input type="text" name="website" tabindex="-1" autocomplete="off" class="d-none" aria-hidden="true">

                    <div class="lp-step mt-2"><span>৩</span> অর্ডার সারাংশ</div>
                    <div class="lp-summary">
                        <div class="d-flex gap-2 align-items-center pb-2 mb-2 border-bottom">
                            <img src="{{ $product->image_url }}" alt="" width="44" height="44" class="rounded-2" style="object-fit: cover">
                            <div class="small flex-grow-1"><div class="fw-semibold">{{ $product->name }}</div><span class="text-muted" id="lp-sum-label">{{ $selected->label }}</span> <span class="font-en text-muted">× <span id="lp-sum-qty">1</span></span></div>
                        </div>
                        <div class="row-line"><span>সাবটোটাল</span><span class="font-en" id="lp-sub">৳0</span></div>
                        <div class="row-line"><span>ডেলিভারি চার্জ</span><span class="font-en" id="lp-ship">৳0</span></div>
                        <div class="row-line grand"><span>সর্বমোট</span><span class="font-en" id="lp-total">৳0</span></div>
                    </div>
                    <button class="lp-cta w-100 mt-3" id="lp-submit"><span><i class="bi bi-bag-check-fill"></i> অর্ডার কনফার্ম করুন</span><b class="font-en" id="lp-total-btn">৳0</b></button>
                    <p class="small text-muted text-center mt-2 mb-0"><i class="bi bi-shield-lock"></i> আপনার তথ্য সম্পূর্ণ নিরাপদ · পণ্য হাতে পেয়ে টাকা দিন</p>
                </div>

                <div class="col-lg-5">
                    <div class="lp-side">
                        <div class="lp-side-product">
                            <img src="{{ $product->image_url }}" alt="" width="72" height="72">
                            <div><div class="fw-semibold">{{ $product->lp_headline ?: $product->name }}</div><div class="price font-en"><span class="now">৳{{ number_format($cheapest->price) }}</span>@if ($cheapest->old_price > $cheapest->price)<span class="was">৳{{ number_format($cheapest->old_price) }}</span>@endif</div></div>
                        </div>
                        <div class="lp-or"><span>অথবা</span></div>
                        <a href="tel:{{ $settings['phone'] }}" class="lp-btn-call w-100"><i class="bi bi-telephone-fill"></i> কল করে অর্ডার করুন</a>
                        @if ($settings['whatsapp'])<a href="https://wa.me/{{ $settings['whatsapp'] }}?text={{ rawurlencode('আমি অর্ডার করতে চাই: '.$product->name) }}" class="lp-btn-wa w-100 mt-2" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> WhatsApp এ অর্ডার</a>@endif

                        <div class="accordion lp-faq mt-4" id="lp-faq">
                            @foreach ($faqs as $f)
                                <div class="accordion-item">
                                    <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq{{ $loop->index }}">{{ $f['q'] }}</button></h3>
                                    <div id="faq{{ $loop->index }}" class="accordion-collapse collapse" data-bs-parent="#lp-faq"><div class="accordion-body small">{{ $f['a'] }}</div></div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>

<footer class="lp-footer text-center">
    <img src="{{ asset('images/logo-256.webp') }}" alt="" width="52" height="52" class="mb-2">
    <div class="fw-bold">{{ $settings['site_name'] }}</div>
    <div class="small">{{ $settings['address'] }} · <a href="tel:{{ $settings['phone'] }}" class="font-en">{{ $settings['phone'] }}</a></div>
    <div class="small mt-1 font-en">© {{ date('Y') }} {{ $settings['site_name'] }}</div>
</footer>

<div class="lp-sticky d-lg-none">
    <a href="tel:{{ $settings['phone'] }}" class="lp-call-round" aria-label="Call"><i class="bi bi-telephone-fill"></i></a>
    <a href="#order" class="lp-cta flex-grow-1"><span>এখনই অর্ডার করুন</span><b class="font-en">৳{{ number_format($cheapest->price) }}</b></a>
</div>

<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}" defer></script>
<script>
ovTrack('ViewContent', { content_ids: ['{{ $product->id }}'], content_name: @json($product->name), content_type: 'product', value: {{ $cheapest->price }}, currency: 'BDT' });
(function () {
    const form = document.getElementById('lp-form'), qty = document.getElementById('lp-qty');
    const freeMin = {{ $freeMin }}, freeQty = {{ $freeQty }}, productFree = {{ $product->free_delivery ? 'true' : 'false' }};
    const fmt = n => '৳' + n.toLocaleString('en');
    let tracked = false;
    function recalc() {
        const o = form.querySelector('input[name=offer_id]:checked') || form.querySelector('input[name=offer_id]');
        const z = form.querySelector('input[name=shipping_zone]:checked');
        const q = Math.max(1, Math.min(20, +qty.value || 1)); qty.value = q;
        const sub = (+o.dataset.price) * q;
        const free = o.dataset.free === '1' || productFree || (freeMin > 0 && sub >= freeMin) || (freeQty > 0 && (+o.dataset.pieces || 1) * q >= freeQty);
        const ship = free ? 0 : (z ? +z.dataset.shipping : 0);
        document.getElementById('lp-sub').textContent = fmt(sub);
        document.getElementById('lp-ship').textContent = ship ? fmt(ship) : 'ফ্রি';
        document.getElementById('lp-total').textContent = fmt(sub + ship);
        const tb = document.getElementById('lp-total-btn'); if (tb) tb.textContent = fmt(sub + ship);
        document.getElementById('lp-sum-label').textContent = o.dataset.label;
        document.getElementById('lp-sum-qty').textContent = q;
        form.querySelectorAll('.ov-zone input').forEach(r => r.nextElementSibling.querySelector('small').textContent = free ? 'ফ্রি' : (r.dataset.shipping > 0 ? fmt(+r.dataset.shipping) : 'ফ্রি'));
        return sub + ship;
    }
    form.addEventListener('change', recalc);
    form.querySelectorAll('[data-step]').forEach(b => b.addEventListener('click', () => { qty.value = +qty.value + (+b.dataset.step); recalc(); }));
    form.addEventListener('focusin', () => { if (!tracked) { tracked = true; ovTrack('InitiateCheckout', { value: recalc(), currency: 'BDT', content_ids: ['{{ $product->id }}'] }); } });
    @unless (static_site())
    form.addEventListener('submit', e => {
        const b = document.getElementById('lp-submit');
        if (b.disabled) { e.preventDefault(); return; }
        b.disabled = true; b.innerHTML = '<span class="spinner-border spinner-border-sm"></span> অপেক্ষা করুন...';
    });
    @endunless
    form.querySelectorAll('input[name=payment_method]').forEach(r => r.addEventListener('change', () => document.getElementById('ov-trx')?.classList.toggle('d-none', r.value === 'cod')));
    recalc();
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
        document.getElementById('order').scrollIntoView();
    @endif
})();
</script>
</body>
</html>
