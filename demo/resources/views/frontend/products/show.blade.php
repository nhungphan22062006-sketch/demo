@extends('layouts.frontend')

@section('title', $product->name . ' - TATA Fast Food')

@section('content')
<div class="row mb-4">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none">Trang chủ</a></li>
                <li class="breadcrumb-item"><a href="{{ route('products.index') }}" class="text-decoration-none">Thực đơn</a></li>
                <li class="breadcrumb-item"><a href="{{ route('products.index', ['danh-muc' => $product->category->slug]) }}" class="text-decoration-none">{{ $product->category->name }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $product->name }}</li>
            </ol>
        </nav>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-5">
    <div class="row g-4">
        <!-- Product Image -->
        <div class="col-md-5">
            @php
                $mainImgUrl = $product->image ?: 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?w=600&auto=format&fit=crop&q=80';
            @endphp
            <div class="rounded-4 overflow-hidden shadow-sm mb-3">
                <img id="mainProductImage" src="{{ $mainImgUrl }}" class="img-fluid w-100" style="object-fit: cover; max-height: 420px;" alt="{{ $product->name }}">
            </div>
            @if($product->images->isNotEmpty())
                <div class="d-flex flex-wrap gap-2">
                    <img src="{{ $mainImgUrl }}" class="rounded-3 border product-gallery-thumb border-danger" style="width: 68px; height: 68px; object-fit: cover; cursor: pointer;" alt="{{ $product->name }}" onclick="swapProductImage(this, @js($mainImgUrl))">
                    @foreach($product->images as $img)
                        <img src="{{ $img->image_path }}" class="rounded-3 border product-gallery-thumb" style="width: 68px; height: 68px; object-fit: cover; cursor: pointer;" alt="{{ $product->name }}" onclick="swapProductImage(this, @js($img->image_path))">
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Product Details and Options Form -->
        <div class="col-md-7">
            <div class="d-flex flex-wrap align-items-center gap-3 mb-2">
                <span class="badge bg-danger">{{ $product->category->name }}</span>
                <div id="productRatingBadge" class="small text-muted d-flex align-items-center gap-1">
                    @if($reviewsCount > 0)
                        <span class="text-warning fw-bold"><i class="bi bi-star-fill"></i> {{ number_format($averageRating, 1) }}</span>
                        <span>({{ $reviewsCount }} đánh giá)</span>
                    @else
                        <span><i class="bi bi-star text-warning"></i> Chưa có đánh giá</span>
                    @endif
                </div>
                @if($product->stock_quantity <= 0)
                    <span class="badge bg-secondary">Hết hàng</span>
                @elseif($product->stock_quantity <= 10)
                    <span class="badge bg-warning text-dark">Chỉ còn {{ $product->stock_quantity }} phần</span>
                @else
                    <span class="badge bg-success-subtle text-success border border-success-subtle">Còn hàng ({{ $product->stock_quantity }})</span>
                @endif
            </div>
            <h2 class="fw-bold text-dark mb-2">{{ $product->name }}</h2>

            <div class="d-flex align-items-baseline gap-3 mb-3">
                <span class="fs-2 fw-bold text-danger">{{ number_format($product->current_price) }}đ</span>
                @if($product->has_sale)
                    <span class="text-muted text-decoration-line-through fs-5">{{ number_format($product->price) }}đ</span>
                    <span class="badge bg-warning text-dark">Tiết kiệm {{ number_format($product->price - $product->sale_price) }}đ</span>
                @endif
            </div>

            <p class="text-secondary mb-4">{{ $product->description }}</p>

            <form action="{{ route('cart.add') }}" method="POST" id="addToCartForm">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">

                <!-- Options -->
                @if($product->options->isNotEmpty())
                    <div class="border rounded-4 p-3 mb-4 bg-light">
                        <h6 class="fw-bold mb-3"><i class="bi bi-sliders me-1"></i> Tùy chọn món ăn:</h6>
                        @foreach($product->options as $option)
                            <div class="mb-3">
                                <label class="form-label fw-semibold small mb-1">
                                    {{ $option->name }}
                                    @if($option->is_required)
                                        <span class="text-danger">* (Bắt buộc)</span>
                                    @endif
                                </label>
                                <div class="d-flex flex-wrap gap-2">
                                    @foreach($option->values as $vIndex => $val)
                                        <div class="form-check form-check-inline bg-white px-3 py-2 border rounded-pill shadow-sm">
                                            <input class="form-check-input" type="radio" name="options[{{ $option->id }}]" id="opt_{{ $val->id }}" value="{{ $val->id }}" {{ $vIndex === 0 ? 'checked' : '' }}>
                                            <label class="form-check-label small" for="opt_{{ $val->id }}">
                                                {{ $val->value }}
                                                @if($val->extra_price > 0)
                                                    <span class="text-danger fw-semibold">(+{{ number_format($val->extra_price) }}đ)</span>
                                                @endif
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <!-- Quantity and Add Button -->
                @if($product->stock_quantity > 0)
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <div class="input-group" style="width: 140px;">
                            <button class="btn btn-outline-secondary" type="button" onclick="let q = document.getElementById('qty'); if(q.value > 1) q.value--;">-</button>
                            <input type="number" id="qty" name="quantity" class="form-control text-center fw-bold" value="1" min="1" max="{{ min(50, $product->stock_quantity) }}">
                            <button class="btn btn-outline-secondary" type="button" onclick="let q = document.getElementById('qty'); if(parseInt(q.value, 10) < {{ min(50, $product->stock_quantity) }}) q.value++;">+</button>
                        </div>

                        <button type="submit" class="btn btn-tata btn-lg rounded-pill px-4 flex-grow-1 fw-bold" style="min-width: 200px;" id="addToCartBtn">
                            <i class="bi bi-bag-plus-fill me-2"></i> Thêm Vào Giỏ Hàng
                        </button>
                    </div>
                @else
                    <div class="alert alert-secondary mb-0 fw-semibold">
                        <i class="bi bi-x-circle me-1"></i> Món ăn này hiện đang tạm hết hàng. Vui lòng quay lại sau!
                    </div>
                @endif
                <div id="addToCartFeedback" class="mt-2 small d-none"></div>
            </form>

            <hr class="my-4">

            <div class="d-flex flex-wrap gap-2 gap-sm-4 small text-muted">
                <div><i class="bi bi-check-circle-fill text-success me-1"></i> Chế biến nóng hổi ngay khi đặt</div>
                <div><i class="bi bi-clock-history text-primary me-1"></i> Giao hàng trong 30 phút</div>
            </div>
        </div>
    </div>
</div>

<!-- Customer Reviews Section -->
<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-5" id="reviewsSection">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-chat-square-quote-fill text-tata me-2"></i> Đánh Giá Khách Hàng
            </h4>
            <div class="small text-muted" id="reviewSummaryText">
                @if($reviewsCount > 0)
                    Điểm trung bình <strong class="text-warning">{{ number_format($averageRating, 1) }}/5.0</strong> từ <strong>{{ $reviewsCount }}</strong> đánh giá thực tế
                @else
                    Chưa có đánh giá nào cho món ăn này.
                @endif
            </div>
        </div>
        <div class="d-flex align-items-center gap-2 bg-light px-3 py-2 rounded-pill">
            <span class="fs-5 fw-bold text-warning" id="reviewAverageScore">{{ $reviewsCount > 0 ? number_format($averageRating, 1) : '0.0' }}</span>
            <i class="bi bi-star-fill text-warning"></i>
            <span class="small text-muted">(<span id="reviewTotalCount">{{ $reviewsCount }}</span>)</span>
        </div>
    </div>

    <div class="row g-4">
        <!-- Review Form -->
        <div class="col-lg-5">
            <div class="bg-light rounded-4 p-3 p-md-4 h-100">
                <h6 class="fw-bold mb-3">Gửi đánh giá của bạn</h6>
                @auth
                    <form action="{{ route('products.reviews.store', $product->slug) }}" method="POST" enctype="multipart/form-data" id="reviewForm">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label small fw-semibold d-block">Chọn số sao <span class="text-danger">*</span></label>
                            <div class="d-flex flex-wrap gap-2" id="starRatingSelector">
                                @for($star = 1; $star <= 5; $star++)
                                    <input type="radio" class="btn-check" name="rating" id="star_{{ $star }}" value="{{ $star }}" {{ (int) old('rating', 5) === $star ? 'checked' : '' }}>
                                    <label class="btn btn-outline-warning btn-sm rounded-pill px-3 fw-semibold" for="star_{{ $star }}">
                                        {{ $star }} <i class="bi bi-star-fill"></i>
                                    </label>
                                @endfor
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nhận xét chi tiết <span class="text-danger">*</span></label>
                            <textarea name="comment" id="reviewCommentInput" rows="3" class="form-control @error('comment') is-invalid @enderror" placeholder="Chia sẻ cảm nhận về hương vị, khẩu phần, độ nóng hổi..." required>{{ old('comment') }}</textarea>
                            @error('comment')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Ảnh đính kèm (tùy chọn, tối đa 2MB)</label>
                            <input type="file" name="image" id="reviewImageInput" class="form-control form-control-sm @error('image') is-invalid @enderror" accept="image/jpeg,image/png,image/webp">
                            @error('image')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div id="reviewFormAlert" class="alert small py-2 d-none"></div>

                        <button type="submit" class="btn btn-tata rounded-pill w-100 fw-bold" id="submitReviewBtn">
                            <i class="bi bi-send-fill me-1"></i> Gửi Đánh Giá
                        </button>
                    </form>
                @else
                    <div class="text-center py-4">
                        <i class="bi bi-person-lock fs-2 text-secondary mb-2 d-block"></i>
                        <p class="small text-muted mb-3">Vui lòng đăng nhập tài khoản khách hàng để gửi đánh giá món ăn.</p>
                        <a href="{{ route('login') }}" class="btn btn-tata btn-sm rounded-pill px-4 fw-semibold">Đăng nhập ngay</a>
                    </div>
                @endauth
            </div>
        </div>

        <!-- Reviews List -->
        <div class="col-lg-7">
            <div id="reviewsList" class="d-flex flex-column gap-3">
                @forelse($reviews as $rev)
                    <div class="border rounded-4 p-3 bg-white">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div class="d-flex align-items-center gap-2">
                                @if($rev->user?->avatar)
                                    <img src="{{ $rev->user->avatar }}" alt="{{ $rev->user->name }}" class="rounded-circle border" style="width: 38px; height: 38px; object-fit: cover;">
                                @else
                                    <div class="rounded-circle bg-tata text-white d-flex align-items-center justify-content-center fw-bold" style="width: 38px; height: 38px;">
                                        {{ mb_strtoupper(mb_substr($rev->user?->name ?? 'K', 0, 1)) }}
                                    </div>
                                @endif
                                <div>
                                    <div class="fw-bold small d-flex align-items-center gap-2 flex-wrap">
                                        <span>{{ $rev->user?->name ?? 'Khách hàng' }}</span>
                                        @if($rev->is_verified_purchase)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">Đã mua món này</span>
                                        @endif
                                    </div>
                                    <small class="text-muted">{{ $rev->created_at?->format('d/m/Y H:i') }}</small>
                                </div>
                            </div>
                            <div class="text-warning small text-nowrap">
                                @for($i = 1; $i <= 5; $i++)
                                    <i class="bi {{ $i <= $rev->rating ? 'bi-star-fill' : 'bi-star text-muted' }}"></i>
                                @endfor
                            </div>
                        </div>
                        <p class="mb-0 small text-dark">{{ $rev->comment }}</p>
                        @if($rev->image)
                            <div class="mt-2">
                                <img src="{{ $rev->image }}" alt="Ảnh đánh giá" class="rounded-3 border" style="max-width: 140px; max-height: 110px; object-fit: cover;">
                            </div>
                        @endif
                        @if($rev->admin_reply)
                            <div class="mt-3 p-2 p-sm-3 bg-light rounded-3 border-start border-3 border-danger">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-1">
                                    <span class="fw-bold small text-danger">
                                        <i class="bi bi-shop me-1"></i> Phản hồi từ TATA Fast Food
                                    </span>
                                    @if($rev->replied_at)
                                        <small class="text-muted">{{ $rev->replied_at->format('d/m/Y H:i') }}</small>
                                    @endif
                                </div>
                                <p class="mb-0 small text-dark">{{ $rev->admin_reply }}</p>
                            </div>
                        @endif
                    </div>
                @empty
                    <div id="noReviewsPlaceholder" class="text-center text-muted py-5 border rounded-4 bg-light">
                        <i class="bi bi-chat-heart fs-1 d-block mb-2 text-secondary"></i>
                        <div class="fw-semibold">Chưa có đánh giá nào cho món ăn này.</div>
                        <div class="small">Hãy là người đầu tiên chia sẻ cảm nhận của bạn!</div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Related Products -->
@if($relatedProducts->isNotEmpty())
    <div class="mb-4">
        <h4 class="fw-bold text-tata mb-3"><i class="bi bi-heart-fill text-danger me-2"></i> Có Thể Bạn Thích</h4>
        <div class="row g-3 g-md-4">
            @foreach($relatedProducts as $rel)
                <div class="col-6 col-md-3">
                    <div class="card card-product">
                        <a href="{{ route('products.show', $rel->slug) }}">
                            <img src="{{ $rel->image ?: 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?w=600&auto=format&fit=crop&q=80' }}" class="product-img" alt="{{ $rel->name }}">
                        </a>
                        <div class="card-body p-2 p-sm-3 d-flex flex-column">
                            <h6 class="fw-bold mb-2">
                                <a href="{{ route('products.show', $rel->slug) }}" class="text-dark text-decoration-none text-truncate d-block">
                                    {{ $rel->name }}
                                </a>
                            </h6>
                            <div class="mt-auto d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <span class="fw-bold text-danger fs-6">{{ number_format($rel->current_price) }}đ</span>
                                <a href="{{ route('products.show', $rel->slug) }}" class="btn btn-sm btn-outline-tata rounded-pill px-2 px-sm-3">Xem</a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
    function swapProductImage(thumbEl, src) {
        const mainImg = document.getElementById('mainProductImage');
        if (mainImg && src) {
            mainImg.src = src;
        }
        document.querySelectorAll('.product-gallery-thumb').forEach(el => {
            el.classList.remove('border-danger');
        });
        if (thumbEl) {
            thumbEl.classList.add('border-danger');
        }
    }

    (function () {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        // AJAX Add to Cart
        const cartForm = document.getElementById('addToCartForm');
        const cartFeedback = document.getElementById('addToCartFeedback');
        const cartBtn = document.getElementById('addToCartBtn');
        if (cartForm && cartBtn) {
            cartForm.addEventListener('submit', async function (e) {
                e.preventDefault();
                cartBtn.disabled = true;
                const origHtml = cartBtn.innerHTML;
                cartBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Đang thêm...';

                try {
                    const res = await fetch(cartForm.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: new FormData(cartForm),
                    });
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.message || 'Không thể thêm vào giỏ hàng.');

                    if (typeof window.updateNavbarCartBadge === 'function') {
                        window.updateNavbarCartBadge(data.cart_count);
                    }
                    if (cartFeedback) {
                        cartFeedback.className = 'mt-2 small alert alert-success py-2 px-3 mb-0 d-flex justify-content-between align-items-center flex-wrap gap-2';
                        cartFeedback.innerHTML = '<span><i class="bi bi-check-circle-fill me-1"></i> ' + (data.message || 'Đã thêm vào giỏ hàng.') + '</span><a href="{{ route('cart.index') }}" class="fw-bold text-success text-decoration-underline">Xem giỏ hàng</a>';
                    }
                } catch (err) {
                    if (cartFeedback) {
                        cartFeedback.className = 'mt-2 small alert alert-danger py-2 px-3 mb-0';
                        cartFeedback.textContent = err.message || 'Có lỗi xảy ra, vui lòng thử lại.';
                    }
                } finally {
                    cartBtn.disabled = false;
                    cartBtn.innerHTML = origHtml;
                }
            });
        }

        // AJAX Customer Review Submission
        const reviewForm = document.getElementById('reviewForm');
        const reviewAlert = document.getElementById('reviewFormAlert');
        const submitReviewBtn = document.getElementById('submitReviewBtn');
        const reviewsList = document.getElementById('reviewsList');
        if (reviewForm && submitReviewBtn && reviewsList) {
            reviewForm.addEventListener('submit', async function (e) {
                e.preventDefault();
                submitReviewBtn.disabled = true;
                const origHtml = submitReviewBtn.innerHTML;
                submitReviewBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Đang gửi...';
                if (reviewAlert) reviewAlert.className = 'alert small py-2 d-none';

                try {
                    const res = await fetch(reviewForm.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: new FormData(reviewForm),
                    });
                    const data = await res.json();
                    if (!res.ok) {
                        const firstError = data.errors ? Object.values(data.errors).flat()[0] : null;
                        throw new Error(firstError || data.message || 'Không thể gửi đánh giá.');
                    }

                    const placeholder = document.getElementById('noReviewsPlaceholder');
                    if (placeholder) placeholder.remove();

                    const rev = data.review;
                    const card = document.createElement('div');
                    card.className = 'border rounded-4 p-3 bg-white';

                    const avatarHtml = rev.user_avatar
                        ? `<img src="${escapeHtml(rev.user_avatar)}" alt="" class="rounded-circle border" style="width:38px;height:38px;object-fit:cover;">`
                        : `<div class="rounded-circle bg-tata text-white d-flex align-items-center justify-content-center fw-bold" style="width:38px;height:38px;">${escapeHtml((rev.user_name || 'K').charAt(0).toUpperCase())}</div>`;

                    let starsHtml = '';
                    for (let i = 1; i <= 5; i++) {
                        starsHtml += `<i class="bi ${i <= rev.rating ? 'bi-star-fill' : 'bi-star text-muted'}"></i>`;
                    }

                    const verifiedHtml = rev.is_verified_purchase
                        ? '<span class="badge bg-success-subtle text-success border border-success-subtle">Đã mua món này</span>'
                        : '';
                    const imageHtml = rev.image
                        ? `<div class="mt-2"><img src="${escapeHtml(rev.image)}" alt="Ảnh đánh giá" class="rounded-3 border" style="max-width:140px;max-height:110px;object-fit:cover;"></div>`
                        : '';

                    card.innerHTML = `
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div class="d-flex align-items-center gap-2">
                                ${avatarHtml}
                                <div>
                                    <div class="fw-bold small d-flex align-items-center gap-2 flex-wrap">
                                        <span>${escapeHtml(rev.user_name)}</span>
                                        ${verifiedHtml}
                                    </div>
                                    <small class="text-muted">${escapeHtml(rev.created_at_human || '')}</small>
                                </div>
                            </div>
                            <div class="text-warning small text-nowrap">${starsHtml}</div>
                        </div>
                        <p class="mb-0 small text-dark">${escapeHtml(rev.comment)}</p>
                        ${imageHtml}
                    `;
                    reviewsList.prepend(card);

                    const avg = Number(data.summary.average_rating).toFixed(1);
                    const total = data.summary.reviews_count;
                    const scoreEl = document.getElementById('reviewAverageScore');
                    const totalEl = document.getElementById('reviewTotalCount');
                    const summaryEl = document.getElementById('reviewSummaryText');
                    const badgeEl = document.getElementById('productRatingBadge');
                    if (scoreEl) scoreEl.textContent = avg;
                    if (totalEl) totalEl.textContent = total;
                    if (summaryEl) summaryEl.innerHTML = `Điểm trung bình <strong class="text-warning">${avg}/5.0</strong> từ <strong>${total}</strong> đánh giá thực tế`;
                    if (badgeEl) badgeEl.innerHTML = `<span class="text-warning fw-bold"><i class="bi bi-star-fill"></i> ${avg}</span><span>(${total} đánh giá)</span>`;

                    reviewForm.reset();
                    const star5 = document.getElementById('star_5');
                    if (star5) star5.checked = true;

                    if (reviewAlert) {
                        reviewAlert.className = 'alert alert-success small py-2 mb-3';
                        reviewAlert.textContent = data.message || 'Đã gửi đánh giá thành công!';
                    }
                } catch (err) {
                    if (reviewAlert) {
                        reviewAlert.className = 'alert alert-danger small py-2 mb-3';
                        reviewAlert.textContent = err.message || 'Có lỗi xảy ra khi gửi đánh giá.';
                    }
                } finally {
                    submitReviewBtn.disabled = false;
                    submitReviewBtn.innerHTML = origHtml;
                }
            });
        }

        function escapeHtml(str) {
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }
    })();
</script>
@endpush
