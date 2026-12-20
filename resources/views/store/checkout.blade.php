@extends('layouts.app')
@php($title = 'চেকআউট – '.$settings['site_name'])
@php($subtotal = $lines->sum('line_total'))

@section('content')
<div class="container-xl py-4">
    <h1 class="h4 fw-bold mb-1" style="color: var(--ov-navy)">অর্ডার কনফার্ম করুন</h1>
    <p class="text-muted mb-3">নিচের ফর্মটি পূরণ করে "অর্ডার কনফার্ম করুন" বাটনে ক্লিক করুন। পণ্য হাতে পেয়ে টাকা দিবেন।</p>
    <form method="post" action="{{ route('checkout.place') }}" id="ov-checkout" class="row g-3">
        @csrf
        <div class="col-lg-7">
            <div class="ov-panel">
                <h2 class="h6 fw-bold mb-3"><i class="bi bi-person-lines-fill text-primary"></i> ডেলিভারি তথ্য</h2>
                @include('partials.customer-fields')
            </div>
        </div>
        <div class="col-lg-5">
            <div class="ov-panel ov-summary position-sticky" style="top: 130px">
                <h2 class="h6 fw-bold mb-3"><i class="bi bi-receipt text-primary"></i> অর্ডার সারাংশ</h2>
                @foreach ($lines as $l)
                    <div class="d-flex gap-2 align-items-center mb-2">
                        <img src="{{ $l['image'] }}" alt="" width="48" height="48" class="rounded-2" style="object-fit: cover">
                        <div class="flex-grow-1 small">{{ $l['name'] }} <span class="text-muted font-en">× {{ $l['qty'] }}</span></div>
                        <b class="font-en small">৳{{ number_format($l['line_total']) }}</b>
                    </div>
                @endforeach
                <div class="row-line mt-2"><span>সাবটোটাল</span><b class="font-en">৳{{ number_format($subtotal) }}</b></div>
                <div class="row-line"><span>ডেলিভারি চার্জ</span><b class="font-en" id="ov-ship">৳{{ $shipping[old('shipping_zone', 'inside_dhaka')] }}</b></div>
                <div class="row-line grand"><span>সর্বমোট</span><span class="font-en" id="ov-total">৳{{ number_format($subtotal + $shipping[old('shipping_zone', 'inside_dhaka')]) }}</span></div>
                <button class="btn btn-ov btn-lg w-100 mt-3" id="ov-submit"><i class="bi bi-check2-circle"></i> অর্ডার কনফার্ম করুন</button>
                <p class="small text-muted text-center mt-2 mb-0"><i class="bi bi-shield-check"></i> ক্যাশ অন ডেলিভারি – পণ্য হাতে পেয়ে টাকা দিন</p>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
ovTrack('InitiateCheckout', { value: {{ $subtotal }}, currency: 'BDT', num_items: {{ $lines->sum('qty') }} });
(function () {
    const sub = {{ $subtotal }}, fmt = n => '৳' + n.toLocaleString('en');
    document.querySelectorAll('input[name=shipping_zone]').forEach(r => r.addEventListener('change', () => {
        const s = +r.dataset.shipping;
        document.getElementById('ov-ship').textContent = s ? fmt(s) : 'ফ্রি';
        document.getElementById('ov-total').textContent = fmt(sub + s);
    }));
    document.getElementById('ov-checkout').addEventListener('submit', e => {
        const b = document.getElementById('ov-submit');
        if (b.disabled) { e.preventDefault(); return; }
        b.disabled = true; b.innerHTML = '<span class="spinner-border spinner-border-sm"></span> অপেক্ষা করুন...';
    });
})();
</script>
@endpush
