@extends('layouts.app')

@section('content')
<div class="container-xl py-4">
    <nav aria-label="breadcrumb" class="mb-2">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">হোম</a></li>
            <li class="breadcrumb-item active">{{ $title }}</li>
        </ol>
    </nav>
    <div class="ov-section-head flex-wrap">
        <div><h2>{{ $title }}</h2><p>{{ $products->total() }}টি পণ্য</p></div>
        <form method="get" class="d-flex gap-2 align-items-center">
            @isset($q)<input type="hidden" name="q" value="{{ $q }}">@endisset
            <label for="sort" class="small text-muted text-nowrap">সাজান:</label>
            <select id="sort" name="sort" class="form-select form-select-sm" @unless (static_site()) onchange="this.form.submit()" @endunless>
                @foreach (['default' => 'জনপ্রিয়', 'newest' => 'নতুন', 'price_asc' => 'দাম: কম → বেশি', 'price_desc' => 'দাম: বেশি → কম'] as $k => $v)
                    <option value="{{ $k }}" @selected(request('sort', 'default') === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </form>
    </div>

    @if ($products->isEmpty())
        <div class="ov-panel ov-empty">
            <i class="bi bi-search"></i>
            <p class="mt-2 mb-3">কোনো পণ্য পাওয়া যায়নি।</p>
            <a href="{{ route('products') }}" class="btn btn-ov">সকল পণ্য দেখুন</a>
        </div>
    @else
        <div class="ov-grid">
            @foreach ($products as $product)
                @include('partials.product-card')
            @endforeach
        </div>
        @unless (static_site())<div class="mt-4 d-flex justify-content-center">{{ $products->links() }}</div>@endunless
    @endif
</div>
@endsection
