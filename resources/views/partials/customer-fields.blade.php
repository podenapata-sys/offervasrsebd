{{-- Shared order form fields (checkout + landing page). Expects $shipping = ['inside_dhaka' => int, 'outside_dhaka' => int] --}}
@php($payMethods = \App\Http\Requests\PlaceOrderRequest::paymentMethods())
<div class="mb-3">
    <label class="form-label" for="customer_name">আপনার নাম <span class="text-danger">*</span></label>
    <input class="form-control @error('customer_name') is-invalid @enderror" id="customer_name" name="customer_name" value="{{ old('customer_name') }}" placeholder="আপনার নাম লিখুন" required maxlength="100" autocomplete="name">
    @error('customer_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="mb-3">
    <label class="form-label" for="phone">মোবাইল নম্বর <span class="text-danger">*</span></label>
    <input class="form-control font-en @error('phone') is-invalid @enderror" id="phone" name="phone" value="{{ old('phone') }}" placeholder="01632932249" required inputmode="tel" maxlength="20" autocomplete="tel">
    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="mb-3">
    <label class="form-label" for="address">সম্পূর্ণ ঠিকানা <span class="text-danger">*</span></label>
    <textarea class="form-control @error('address') is-invalid @enderror" id="address" name="address" rows="2" placeholder="বাসা/রোড, এলাকা, থানা, জেলা" required maxlength="500" autocomplete="street-address">{{ old('address') }}</textarea>
    @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="mb-3">
    <span class="form-label d-block">ডেলিভারি এলাকা <span class="text-danger">*</span></span>
    <div class="ov-zone">
        @foreach (\App\Models\Order::ZONES as $zone => $label)
            <label>
                <input type="radio" name="shipping_zone" value="{{ $zone }}" data-shipping="{{ $shipping[$zone] }}" @checked(old('shipping_zone', 'inside_dhaka') === $zone) required>
                <span>{{ $label }}<br><small class="font-en fw-semibold">{{ $shipping[$zone] ? '৳'.$shipping[$zone] : 'ফ্রি' }}</small></span>
            </label>
        @endforeach
    </div>
    @error('shipping_zone')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
</div>
@if (count($payMethods) > 1)
    <div class="mb-3">
        <span class="form-label d-block">পেমেন্ট</span>
        <div class="d-grid gap-2">
            @foreach ($payMethods as $m)
                <label class="ov-offer py-2">
                    <input type="radio" name="payment_method" value="{{ $m }}" @checked(old('payment_method', 'cod') === $m) onchange="document.getElementById('ov-trx').classList.toggle('d-none', this.value === 'cod')">
                    <div class="flex-grow-1">
                        <div class="lbl">{{ \App\Models\Order::PAYMENT_METHODS[$m] }}</div>
                        @if ($m !== 'cod')<small class="text-muted">সেন্ড মানি করুন: <b class="font-en">{{ $settings[$m.'_number'] }}</b>, তারপর ট্রানজেকশন আইডি দিন</small>@endif
                    </div>
                </label>
            @endforeach
        </div>
        <div id="ov-trx" class="mt-2 {{ old('payment_method', 'cod') === 'cod' ? 'd-none' : '' }}">
            <input class="form-control font-en @error('transaction_id') is-invalid @enderror" name="transaction_id" value="{{ old('transaction_id') }}" placeholder="Transaction ID (TrxID)" maxlength="50">
            @error('transaction_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
@endif
<div class="mb-3">
    <label class="form-label" for="customer_note">নোট (ঐচ্ছিক)</label>
    <input class="form-control" id="customer_note" name="customer_note" value="{{ old('customer_note') }}" placeholder="সাইজ, রঙ বা অন্য কিছু জানাতে চাইলে লিখুন" maxlength="500">
</div>
