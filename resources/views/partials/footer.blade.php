<footer class="ov-footer">
    <div class="container-xl py-5">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <img class="logo-badge" src="{{ asset('images/logo2-256.webp') }}" alt="{{ $settings['site_name'] }}" width="84" height="84">
                    <div>
                        <div class="h5 text-white mb-0 font-en fw-bold">{{ $settings['site_name'] }}</div>
                        <small class="font-en">{{ $settings['tagline'] }}</small>
                    </div>
                </div>
                <p class="mb-3">{{ $settings['footer_about'] }}</p>
                <div class="ov-social d-flex gap-2">
                    @foreach (['facebook_url' => 'facebook', 'instagram_url' => 'instagram', 'youtube_url' => 'youtube'] as $key => $icon)
                        @if (! empty($settings[$key]))<a href="{{ $settings[$key] }}" target="_blank" rel="noopener" aria-label="{{ $icon }}"><i class="bi bi-{{ $icon }}"></i></a>@endif
                    @endforeach
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <h6>দ্রুত লিঙ্ক</h6>
                <ul>
                    <li><a href="{{ route('home') }}">হোম</a></li>
                    <li><a href="{{ route('products') }}">সকল পণ্য</a></li>
                    <li><a href="{{ route('hot-deals') }}">হট ডিল</a></li>
                    <li><a href="{{ route('order.track') }}">অর্ডার ট্র্যাক করুন</a></li>
                    <li><a href="{{ route('cart.index') }}">কার্ট</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-3">
                <h6>তথ্য</h6>
                <ul>
                    @foreach ($footerPages as $p)
                        <li><a href="{{ route('page.show', $p->slug) }}">{{ $p->title }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div class="col-lg-3">
                <h6>যোগাযোগ</h6>
                <ul>
                    <li><i class="bi bi-telephone-fill me-2"></i><a href="tel:{{ $settings['phone'] }}" class="font-en">{{ $settings['phone'] }}</a></li>
                    @if ($settings['whatsapp'])<li><i class="bi bi-whatsapp me-2"></i><a href="https://wa.me/{{ $settings['whatsapp'] }}" target="_blank" rel="noopener" class="font-en">+{{ $settings['whatsapp'] }}</a></li>@endif
                    <li><i class="bi bi-envelope-fill me-2"></i><a href="mailto:{{ $settings['email'] }}" class="font-en">{{ $settings['email'] }}</a></li>
                    <li><i class="bi bi-geo-alt-fill me-2"></i>{{ $settings['address'] }}</li>
                    <li><i class="bi bi-clock-fill me-2"></i>{{ $settings['hours'] }}</li>
                </ul>
            </div>
        </div>
    </div>
    <div class="bottom">
        <div class="container-xl py-3 d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <span class="font-en">© {{ date('Y') }} {{ $settings['site_name'] }}. All rights reserved.</span>
            <div class="ov-pay d-flex flex-wrap gap-2">
                <span>ক্যাশ অন ডেলিভারি</span><span>বিকাশ</span><span>নগদ</span><span>রকেট</span>
            </div>
        </div>
    </div>
</footer>
