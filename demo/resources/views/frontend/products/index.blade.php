@extends('layouts.frontend')

@section('title', 'Thực Đơn TATA Fast Food - Món Ngon Đa Dạng')

@section('content')
<div class="row mb-4">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none">Trang chủ</a></li>
                <li class="breadcrumb-item active" aria-current="page">Thực đơn món ăn</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row g-4">
    <!-- Filter Sidebar -->
    <div class="col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 mb-3 mb-lg-4">
            <h5 class="fw-bold mb-3 text-tata"><i class="bi bi-funnel-fill me-2"></i> Danh Mục Món</h5>
            <div class="list-group list-group-flush d-flex flex-row flex-lg-column overflow-auto gap-2 gap-lg-0 pb-1 pb-lg-0">
                <a href="{{ route('products.index') }}" class="list-group-item list-group-item-action border-0 rounded-3 mb-lg-1 text-nowrap w-auto w-lg-100 {{ !request('danh-muc') ? 'bg-tata text-white fw-bold' : '' }}">
                    Tất cả sản phẩm
                </a>
                @foreach($categories as $cat)
                    <a href="{{ route('products.index', ['danh-muc' => $cat->slug, 'sap-xep' => request('sap-xep')]) }}"
                       class="list-group-item list-group-item-action border-0 rounded-3 mb-lg-1 text-nowrap w-auto w-lg-100 {{ request('danh-muc') === $cat->slug ? 'bg-tata text-white fw-bold' : '' }}">
                        {{ $cat->name }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4 p-3 bg-light d-none d-lg-block">
            <h6 class="fw-bold mb-2"><i class="bi bi-telephone-fill text-danger me-2"></i> Cần Hỗ Trợ?</h6>
            <p class="small text-muted mb-2">Gọi ngay hotline để được nhân viên tư vấn chọn món và giao tận nơi.</p>
            <div class="fw-bold text-danger fs-5">1900 1234</div>
        </div>
    </div>

    <!-- Product Grid -->
    <div class="col-lg-9">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
            <div>
                <h3 class="fw-bold text-dark mb-0">
                    {{ $selectedCategory ? $selectedCategory->name : 'Tất Cả Món Ăn' }}
                </h3>
                <small class="text-muted">Tìm thấy {{ $products->total() }} món ngon phù hợp</small>
            </div>

            <!-- Sorting Dropdown -->
            <form action="{{ route('products.index') }}" method="GET" class="d-flex align-items-center">
                @if(request('danh-muc'))
                    <input type="hidden" name="danh-muc" value="{{ request('danh-muc') }}">
                @endif
                <label class="me-2 small fw-semibold text-secondary text-nowrap">Sắp xếp:</label>
                <select name="sap-xep" class="form-select form-select-sm rounded-pill" onchange="this.form.submit()">
                    <option value="latest" {{ $sort === 'latest' ? 'selected' : '' }}>Mới nhất</option>
                    <option value="price_asc" {{ $sort === 'price_asc' ? 'selected' : '' }}>Giá tăng dần</option>
                    <option value="price_desc" {{ $sort === 'price_desc' ? 'selected' : '' }}>Giá giảm dần</option>
                </select>
            </form>
        </div>

        @if($products->isEmpty())
            <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
                <i class="bi bi-emoji-neutral fs-1 text-muted mb-3"></i>
                <h5 class="fw-bold text-secondary">Chưa có sản phẩm nào trong danh mục này.</h5>
                <p class="text-muted small">Vui lòng chọn danh mục khác hoặc quay lại trang chủ.</p>
                <div class="mt-2">
                    <a href="{{ route('products.index') }}" class="btn btn-tata rounded-pill px-4">Xem tất cả món</a>
                </div>
            </div>
        @else
            <div class="row g-3 g-md-4 mb-4">
                @foreach($products as $product)
                    <div class="col-6 col-md-4">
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

            <!-- Pagination -->
            <div class="d-flex justify-content-center">
                {{ $products->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>
</div>
@endsection
