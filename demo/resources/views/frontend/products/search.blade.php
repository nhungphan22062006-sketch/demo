@extends('layouts.frontend')

@section('title', 'Tìm kiếm: ' . $keyword . ' - TATA Fast Food')

@section('content')
<div class="row mb-4">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none">Trang chủ</a></li>
                <li class="breadcrumb-item active" aria-current="page">Tìm kiếm món ăn</li>
            </ol>
        </nav>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4">
    <h4 class="fw-bold text-dark mb-1">
        Kết quả tìm kiếm cho: <span class="text-danger">"{{ $keyword }}"</span>
    </h4>
    <p class="text-muted small mb-3">Tìm thấy <strong>{{ $products->total() }}</strong> kết quả phù hợp trong thực đơn TATA.</p>

    <!-- Search filter form -->
    <form action="{{ route('products.search') }}" method="GET" class="row g-2">
        <div class="col-md-6">
            <input type="text" name="q" class="form-control" placeholder="Nhập tên món ăn..." value="{{ $keyword }}">
        </div>
        <div class="col-md-4">
            <select name="category_id" class="form-select">
                <option value="">Tất cả danh mục</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ $categoryId == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-tata w-100 fw-bold">Tìm lại</button>
        </div>
    </form>
</div>

@if($products->isEmpty())
    <div class="card border-0 shadow-sm rounded-4 p-5 text-center my-4">
        <i class="bi bi-search fs-1 text-muted mb-3"></i>
        <h5 class="fw-bold text-secondary">Không tìm thấy món ăn phù hợp với từ khóa "{{ $keyword }}".</h5>
        <p class="text-muted small">Hãy thử tìm với các từ khóa phổ biến: gà rán, burger, combo, khoai tây, nước suối...</p>
        <div class="mt-2">
            <a href="{{ route('products.index') }}" class="btn btn-tata rounded-pill px-4">Xem toàn bộ thực đơn</a>
        </div>
    </div>
@else
    <div class="row g-3 g-md-4 mb-4">
        @foreach($products as $product)
            <div class="col-6 col-md-4 col-lg-3">
                <div class="card card-product position-relative">
                    @if($product->has_sale)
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

    <div class="d-flex justify-content-center">
        {{ $products->links('pagination::bootstrap-5') }}
    </div>
@endif
@endsection
