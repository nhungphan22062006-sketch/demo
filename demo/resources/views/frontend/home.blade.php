@extends('layouts.frontend')

@section('title', 'TATA Fast Food - Đặt Gà Rán, Burger & Combo Trực Tuyến')

@section('content')
<!-- Hero Banners Carousel -->
@if($banners->isNotEmpty())
<div id="heroCarousel" class="carousel slide mb-4 mb-md-5 rounded-4 overflow-hidden shadow" data-bs-ride="carousel">
    <div class="carousel-indicators">
        @foreach($banners as $index => $banner)
        <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="{{ $index }}" class="{{ $index === 0 ? 'active' : '' }}"></button>
        @endforeach
    </div>
    <div class="carousel-inner">
        @foreach($banners as $index => $banner)
        <div class="carousel-item {{ $index === 0 ? 'active' : '' }}">
            <img src="{{ $banner->image }}" class="d-block hero-banner-img" alt="{{ $banner->title }}">
            <div class="carousel-caption bg-dark bg-opacity-50 rounded-3 p-2 p-md-3">
                <h5 class="fw-bold text-warning mb-1 fs-6 fs-md-4">{{ $banner->title }}</h5>
                @if($banner->link)
                <a href="{{ $banner->link }}" class="btn btn-warning btn-sm fw-bold px-3 px-md-4 rounded-pill mt-1">Đặt Ngay</a>
                @endif
            </div>
        </div>
        @endforeach
    </div>
    <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
        <span class="carousel-control-prev-icon"></span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
        <span class="carousel-control-next-icon"></span>
    </button>
</div>
@endif

<!-- Categories Section -->
<div class="mb-4 mb-md-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="fw-bold mb-0 text-tata"><i class="bi bi-grid-fill me-2"></i> Danh Mục Món Ăn</h4>
        <a href="{{ route('products.index') }}" class="text-decoration-none fw-semibold text-secondary small">Xem tất cả <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-3">
        @foreach($categories as $category)
        <div class="col-6 col-md-4 col-lg">
            <a href="{{ route('products.index', ['danh-muc' => $category->slug]) }}" class="text-decoration-none">
                <div class="card h-100 text-center border-0 shadow-sm p-3 rounded-4 bg-white hover-shadow transition">
                    <div class="fs-1 text-tata mb-2">
                        @if(str_contains(strtolower($category->slug), 'combo'))
                        <i class="bi bi-box2-heart"></i>
                        @elseif(str_contains(strtolower($category->slug), 'ga'))
                        <i class="bi bi-fire"></i>
                        @elseif(str_contains(strtolower($category->slug), 'burger'))
                        <i class="bi bi-egg-fried"></i>
                        @elseif(str_contains(strtolower($category->slug), 'kem'))
                        <i class="bi bi-slash-circle"></i>
                        @else
                        <i class="bi bi-cup-straw"></i>
                        @endif
                    </div>
                    <h6 class="fw-bold text-dark mb-1">{{ $category->name }}</h6>
                    <small class="text-muted">{{ $category->products_count ?? $category->products()->active()->count() }} món</small>
                </div>
            </a>
        </div>
        @endforeach
    </div>
</div>

<!-- Special Promotion Coupons Banner -->
@if($coupons->isNotEmpty())
<div class="card border-0 bg-warning bg-opacity-25 rounded-4 p-3 mb-5 shadow-sm">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <h5 class="fw-bold text-dark mb-1"><i class="bi bi-ticket-perforated-fill text-danger me-2"></i> Mã Giảm Giá Đặc Biệt Hôm Nay!</h5>
            <p class="text-muted mb-0 small">Nhập mã khi thanh toán để nhận ngay ưu đãi từ TATA.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @foreach($coupons as $cp)
            <div class="bg-white border border-warning rounded-3 px-3 py-1 shadow-sm d-flex align-items-center">
                <strong class="text-danger me-2">{{ $cp->code }}</strong>
                <span class="small text-muted">
                    @if($cp->discount_type === 'percent')
                    Giảm {{ (int)$cp->discount_value }}% (Đơn từ {{ number_format($cp->min_order) }}đ)
                    @else
                    Giảm {{ number_format($cp->discount_value) }}đ
                    @endif
                </span>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endif

<!-- Featured Products Section -->
<div class="mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="fw-bold mb-0 text-tata"><i class="bi bi-star-fill text-warning me-2"></i> Món Bán Chạy & Nổi Bật</h4>
        <a href="{{ route('products.index') }}" class="text-decoration-none fw-semibold text-secondary small">Xem thực đơn đầy đủ <i class="bi bi-arrow-right"></i></a>
    </div>

    <div class="row g-3 g-md-4">
        @foreach($featuredProducts as $product)
        <div class="col-6 col-md-4 col-lg-3">
            <div class="card card-product position-relative">
                @if($product->stock_quantity <= 0)
                <span class="badge bg-dark position-absolute top-0 end-0 m-2">HẾT HÀNG</span>
                @elseif($product->has_sale)
                <span class="badge-sale">GIẢM GIÁ</span>
                @endif
                <a href="{{ route('products.show', $product->slug) }}">
                    <img src="{{ $product->image ?: 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?w=600&auto=format&fit=crop&q=80' }}" class="product-img" alt="{{ $product->name }}">
                </a>
                <div class="card-body d-flex flex-column p-2 p-sm-3">
                    <small class="text-muted mb-1 d-flex justify-content-between align-items-center gap-1">
                        <span class="text-truncate">{{ $product->category->name }}</span>
                        @if(($product->approved_reviews_count ?? 0) > 0)
                            <span class="text-warning fw-semibold text-nowrap"><i class="bi bi-star-fill"></i> {{ number_format((float) $product->approved_reviews_avg_rating, 1) }}</span>
                        @endif
                    </small>
                    <h6 class="fw-bold mb-2">
                        <a href="{{ route('products.show', $product->slug) }}" class="text-dark text-decoration-none text-truncate d-block" title="{{ $product->name }}">
                            {{ $product->name }}
                        </a>
                    </h6>
                    <p class="text-muted small text-truncate mb-2 mb-sm-3">{{ $product->description }}</p>

                    <div class="mt-auto d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <span class="fw-bold text-danger fs-6 fs-sm-5">{{ number_format($product->current_price) }}đ</span>
                            @if($product->has_sale)
                            <span class="text-muted text-decoration-line-through small d-block">{{ number_format($product->price) }}đ</span>
                            @endif
                        </div>
                        <a href="{{ route('products.show', $product->slug) }}" class="btn btn-tata btn-sm rounded-pill px-2 px-sm-3 text-nowrap">
                            <i class="bi bi-cart-plus me-1"></i> Chọn
                        </a>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>
</div>

<!-- Combo Highlights -->
@if($combos->isNotEmpty())
<div class="mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="fw-bold mb-0 text-tata"><i class="bi bi-box2-fill text-warning me-2"></i> Combo Siêu Tiết Kiệm</h4>
        <a href="{{ route('products.index', ['danh-muc' => 'combo']) }}" class="text-decoration-none fw-semibold text-secondary small">Xem thêm combo <i class="bi bi-arrow-right"></i></a>
    </div>

    <div class="row g-3 g-md-4">
        @foreach($combos as $combo)
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100 flex-md-row">
                <img src="{{ $combo->image ?: 'https://images.unsplash.com/photo-1569058242253-92a9c755a0ec?w=600&auto=format&fit=crop&q=80' }}" class="combo-card-img flex-shrink-0" alt="{{ $combo->name }}">
                <div class="card-body p-3 p-sm-4 d-flex flex-column justify-content-between">
                    <div>
                        <span class="badge bg-danger mb-2">HOT COMBO</span>
                        <h5 class="fw-bold text-dark">{{ $combo->name }}</h5>
                        <p class="text-muted small mb-3">{{ $combo->description }}</p>
                    </div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <span class="fw-bold text-danger fs-5 fs-sm-4">{{ number_format($combo->current_price) }}đ</span>
                            @if($combo->has_sale)
                            <span class="text-muted text-decoration-line-through small ms-2">{{ number_format($combo->price) }}đ</span>
                            @endif
                        </div>
                        <a href="{{ route('products.show', $combo->slug) }}" class="btn btn-tata rounded-pill px-3 px-sm-4">
                            Đặt Combo
                        </a>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endif

<!-- Why Choose TATA -->
<div class="bg-white rounded-4 p-4 shadow-sm mb-4">
    <div class="row g-4 text-center">
        <div class="col-md-4">
            <i class="bi bi-lightning-charge-fill text-warning fs-1 mb-2"></i>
            <h5 class="fw-bold">Giao Nhanh 30 Phút</h5>
            <p class="text-muted small mb-0">Đơn hàng được chuẩn bị nóng hổi và giao tới tận tay bạn trong thời gian nhanh nhất.</p>
        </div>
        <div class="col-md-4">
            <i class="bi bi-shield-check text-danger fs-1 mb-2"></i>
            <h5 class="fw-bold">An Toàn & Tươi Ngon</h5>
            <p class="text-muted small mb-0">100% gà tươi sạch nguồn gốc rõ ràng, chế biến theo quy trình an toàn thực phẩm nghiêm ngặt.</p>
        </div>
        <div class="col-md-4">
            <i class="bi bi-cash-stack text-success fs-1 mb-2"></i>
            <h5 class="fw-bold">Thanh Toán Linh Hoạt</h5>
            <p class="text-muted small mb-0">Hỗ trợ nhận món thanh toán tiền mặt (COD) hoặc chuyển khoản ngân hàng qua mã QR tiện lợi.</p>
        </div>
    </div>
</div>
@endsection