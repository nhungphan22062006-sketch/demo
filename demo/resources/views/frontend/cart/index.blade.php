@extends('layouts.frontend')

@section('title', 'Giỏ Hàng Của Bạn - TATA Fast Food')

@section('content')
<div class="row mb-3">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none">Trang chủ</a></li>
                <li class="breadcrumb-item active" aria-current="page">Giỏ hàng của bạn</li>
            </ol>
        </nav>
    </div>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div class="d-flex align-items-center gap-2">
        <h3 class="fw-bold text-dark mb-0"><i class="bi bi-cart3 text-tata me-2"></i> Giỏ Hàng Của Bạn</h3>
        @if(!$cart->items->isEmpty())
            <span class="badge rounded-pill bg-danger-subtle text-danger border border-danger-subtle px-3 py-2" id="cartItemCountBadge">
                {{ $totals['items_count'] }} món
            </span>
        @endif
    </div>
    <a href="{{ route('products.index') }}" class="btn btn-outline-tata btn-sm rounded-pill px-3">
        <i class="bi bi-plus-circle me-1"></i> Chọn thêm món
    </a>
</div>

@if($cart->items->isEmpty())
    <div class="card border-0 shadow-sm rounded-4 p-5 text-center my-3">
        <div class="mx-auto mb-3 rounded-circle bg-light d-flex align-items-center justify-content-center" style="width: 88px; height: 88px;">
            <i class="bi bi-bag-x fs-1 text-muted"></i>
        </div>
        <h4 class="fw-bold text-dark">Giỏ hàng của bạn đang trống</h4>
        <p class="text-muted small mx-auto" style="max-width: 420px;">
            Hãy khám phá thực đơn gà rán giòn rụm, burger, nước ngọt và kem mát lạnh tại TATA để thêm vào giỏ hàng nhé!
        </p>
        <div class="mt-2">
            <a href="{{ route('products.index') }}" class="btn btn-tata btn-lg rounded-pill px-5 shadow-sm">Khám phá thực đơn ngay</a>
        </div>
    </div>
@else
    @php
        $threshold = (float) ($freeShipThreshold ?? 300000);
        $remainingFreeShip = max(0.0, $threshold - (float) $totals['subtotal']);
        $freeShipPercent = $threshold > 0 ? min(100, (int) round(($totals['subtotal'] / $threshold) * 100)) : 100;
    @endphp

    <!-- Free shipping progress bar -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
        <div class="d-flex align-items-center justify-content-between gap-2 mb-2 small">
            <span class="fw-semibold text-dark" id="freeShipStatusText">
                @if($remainingFreeShip <= 0)
                    <i class="bi bi-check-circle-fill text-success me-1"></i> Tuyệt vời! Đơn hàng của bạn được <strong>Miễn phí giao hàng</strong>.
                @else
                    <i class="bi bi-truck text-tata me-1"></i> Mua thêm <strong class="text-danger">{{ number_format($remainingFreeShip) }}đ</strong> để được <strong>Miễn phí giao hàng</strong>!
                @endif
            </span>
            <span class="text-muted text-nowrap">Mức {{ number_format($threshold) }}đ</span>
        </div>
        <div class="progress rounded-pill" style="height: 8px;">
            <div id="freeShipProgressBar"
                 class="progress-bar {{ $remainingFreeShip <= 0 ? 'bg-success' : 'bg-danger' }}"
                 role="progressbar"
                 style="width: {{ $freeShipPercent }}%;"></div>
        </div>
    </div>

    <div class="row g-4 align-items-start">
        <!-- Cart Items List -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                <div class="card-header bg-white border-bottom py-3 px-4 d-none d-md-flex fw-semibold small text-secondary">
                    <div class="col-md-5">Món ăn</div>
                    <div class="col-md-2 text-center">Đơn giá</div>
                    <div class="col-md-3 text-center">Số lượng</div>
                    <div class="col-md-2 text-end">Thành tiền</div>
                </div>

                <div class="divide-y" id="cartItemsContainer">
                    @foreach($cart->items as $item)
                        @php
                            $product = $item->product;
                            $unitPrice = $product ? (float)$product->current_price : (float)$item->unit_price_snapshot;
                            $optionsExtra = 0.0;
                            if(!empty($item->selected_options) && is_array($item->selected_options)) {
                                foreach($item->selected_options as $opt) {
                                    if(isset($opt['extra_price'])) $optionsExtra += (float)$opt['extra_price'];
                                }
                            }
                            $effectiveUnit = $unitPrice + $optionsExtra;
                            $linePrice = $effectiveUnit * $item->quantity;
                        @endphp
                        <div class="p-3 p-md-4 border-bottom cart-item-row" data-item-id="{{ $item->id }}">
                            <div class="row g-3 align-items-center">
                                <!-- Product info -->
                                <div class="col-12 col-md-5">
                                    <div class="d-flex align-items-start gap-3">
                                        <a href="{{ $product ? route('products.show', $product->slug) : '#' }}" class="flex-shrink-0">
                                            <img src="{{ $product?->image ?: 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?w=600&auto=format&fit=crop&q=80' }}"
                                                 class="rounded-3 border" style="width: 76px; height: 76px; object-fit: cover;" alt="{{ $product?->name ?? 'Món ăn' }}">
                                        </a>
                                        <div class="min-w-0 flex-grow-1">
                                            @if($product?->category)
                                                <div class="text-muted" style="font-size: 0.75rem;">{{ $product->category->name }}</div>
                                            @endif
                                            <h6 class="fw-bold mb-1">
                                                @if($product)
                                                    <a href="{{ route('products.show', $product->slug) }}" class="text-dark text-decoration-none">
                                                        {{ $product->name }}
                                                    </a>
                                                @else
                                                    Món #{{ $item->product_id }}
                                                @endif
                                            </h6>
                                            @if(!empty($item->selected_options) && is_array($item->selected_options))
                                                <div class="d-flex flex-wrap gap-1 mt-1">
                                                    @foreach($item->selected_options as $opt)
                                                        <span class="badge bg-light text-secondary border fw-normal">
                                                            {{ $opt['value_name'] ?? '' }}
                                                            @if(!empty($opt['extra_price']) && $opt['extra_price'] > 0)
                                                                (+{{ number_format($opt['extra_price']) }}đ)
                                                            @endif
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <!-- Unit price -->
                                <div class="col-4 col-md-2 text-md-center">
                                    <div class="d-md-none text-muted small">Đơn giá</div>
                                    <span class="fw-semibold text-secondary">{{ number_format($effectiveUnit) }}đ</span>
                                </div>

                                <!-- Quantity stepper (AJAX + form fallback) -->
                                <div class="col-8 col-md-3 d-flex justify-content-end justify-content-md-center">
                                    <form action="{{ route('cart.update', $item->id) }}" method="POST" class="cart-update-form" data-item-id="{{ $item->id }}">
                                        @csrf
                                        @method('PATCH')
                                        <div class="input-group input-group-sm rounded-pill overflow-hidden border" style="width: 118px;">
                                            <button class="btn btn-light border-0 px-2 cart-qty-dec" type="submit" name="quantity" value="{{ max(0, $item->quantity - 1) }}">-</button>
                                            <input type="number" name="quantity" class="form-control border-0 text-center fw-bold px-1 cart-qty-input" value="{{ $item->quantity }}" min="1" max="99">
                                            <button class="btn btn-light border-0 px-2 cart-qty-inc" type="submit" name="quantity" value="{{ $item->quantity + 1 }}">+</button>
                                        </div>
                                    </form>
                                </div>

                                <!-- Line total & remove -->
                                <div class="col-12 col-md-2 d-flex justify-content-between justify-content-md-end align-items-center gap-2">
                                    <span class="d-md-none small text-muted">Thành tiền:</span>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="fw-bold text-danger cart-line-total" data-item-id="{{ $item->id }}">{{ number_format($linePrice) }}đ</span>
                                        <form action="{{ route('cart.remove', $item->id) }}" method="POST" class="cart-remove-form" data-item-id="{{ $item->id }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger border-0 rounded-circle" title="Xóa món này">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="p-3 px-md-4 bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <a href="{{ route('products.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                        <i class="bi bi-arrow-left me-1"></i> Tiếp tục chọn món
                    </a>
                    <span class="text-muted small"><i class="bi bi-shield-check text-success me-1"></i> Giá đã bao gồm VAT</span>
                </div>
            </div>

            <!-- Coupon Code Form -->
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                <h6 class="fw-bold mb-3"><i class="bi bi-ticket-perforated-fill text-warning me-2"></i> Mã Giảm Giá Khuyến Mãi</h6>
                <form action="{{ route('cart.coupon') }}" method="POST" class="d-flex flex-column flex-sm-row gap-2">
                    @csrf
                    <input type="text" name="coupon_code" class="form-control text-uppercase" placeholder="Nhập mã (ví dụ: TATA10, FREESHIP)" value="{{ $couponCode }}">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-dark fw-bold px-4 text-nowrap">Áp Dụng</button>
                        @if($couponCode)
                            <button type="submit" name="coupon_code" value="" class="btn btn-outline-danger text-nowrap">Hủy</button>
                        @endif
                    </div>
                </form>
                @if($couponCode && $totals['coupon'])
                    <div class="mt-2 text-success small fw-semibold">
                        <i class="bi bi-check-circle-fill me-1"></i> Đang áp dụng mã <strong>{{ $couponCode }}</strong>
                    </div>
                @endif
            </div>
        </div>

        <!-- Order Summary Card (Fixed position, non-sticky) -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h5 class="fw-bold mb-4 text-dark border-bottom pb-2">Tóm Tắt Đơn Hàng</h5>

                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary">Tạm tính:</span>
                    <span class="fw-bold" id="summarySubtotal">{{ number_format($totals['subtotal']) }}đ</span>
                </div>

                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary">Giảm giá mã ưu đãi:</span>
                    <span class="fw-bold text-success" id="summaryDiscount">-{{ number_format($totals['discount_amount']) }}đ</span>
                </div>

                <div class="d-flex justify-content-between mb-3">
                    <span class="text-secondary">Phí giao hàng dự kiến:</span>
                    <span class="fw-bold" id="summaryShipping">
                        @if($totals['shipping_fee'] == 0)
                            <span class="text-success">Miễn phí</span>
                        @else
                            {{ number_format($totals['shipping_fee']) }}đ
                        @endif
                    </span>
                </div>

                <hr>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <span class="fs-5 fw-bold text-dark">Tổng thanh toán:</span>
                    <span class="fs-3 fw-bold text-danger" id="summaryTotal">{{ number_format($totals['total_amount']) }}đ</span>
                </div>

                <a href="{{ route('checkout.index') }}" class="btn btn-tata btn-lg rounded-pill w-100 fw-bold shadow-sm">
                    Tiến Hành Đặt Hàng <i class="bi bi-arrow-right ms-1"></i>
                </a>

                <div class="mt-3 text-center">
                    <small class="text-muted"><i class="bi bi-lock-fill text-success me-1"></i> Thanh toán an toàn qua COD hoặc VietQR</small>
                </div>
            </div>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
    (function () {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        function applyTotals(data) {
            if (!data || !data.totals) return;
            const t = data.totals;
            const subEl = document.getElementById('summarySubtotal');
            const discEl = document.getElementById('summaryDiscount');
            const shipEl = document.getElementById('summaryShipping');
            const totalEl = document.getElementById('summaryTotal');
            const countBadge = document.getElementById('cartItemCountBadge');
            const freeText = document.getElementById('freeShipStatusText');
            const freeBar = document.getElementById('freeShipProgressBar');

            if (subEl) subEl.textContent = t.subtotal_formatted;
            if (discEl) discEl.textContent = t.discount_formatted;
            if (shipEl) {
                shipEl.innerHTML = t.shipping_fee === 0
                    ? '<span class="text-success">Miễn phí</span>'
                    : t.shipping_formatted;
            }
            if (totalEl) totalEl.textContent = t.total_formatted;
            if (countBadge) countBadge.textContent = (data.cart_count || 0) + ' món';
            if (typeof window.updateNavbarCartBadge === 'function') {
                window.updateNavbarCartBadge(data.cart_count);
            }

            if (freeText && freeBar) {
                if (t.remaining_for_free_ship <= 0) {
                    freeText.innerHTML = '<i class="bi bi-check-circle-fill text-success me-1"></i> Tuyệt vời! Đơn hàng của bạn được <strong>Miễn phí giao hàng</strong>.';
                    freeBar.className = 'progress-bar bg-success';
                } else {
                    freeText.innerHTML = `<i class="bi bi-truck text-tata me-1"></i> Mua thêm <strong class="text-danger">${t.remaining_for_free_ship_formatted}</strong> để được <strong>Miễn phí giao hàng</strong>!`;
                    freeBar.className = 'progress-bar bg-danger';
                }
                freeBar.style.width = (t.free_ship_percent || 0) + '%';
            }
        }

        async function sendCartRequest(url, method, body) {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                    'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                },
                body: new URLSearchParams(Object.assign({ _method: method }, body)).toString(),
            });
            if (!res.ok) throw new Error('Request failed');
            return res.json();
        }

        document.querySelectorAll('.cart-update-form').forEach(form => {
            const itemId = form.dataset.itemId;
            const input = form.querySelector('.cart-qty-input');
            const decBtn = form.querySelector('.cart-qty-dec');
            const incBtn = form.querySelector('.cart-qty-inc');

            async function updateQty(newQty) {
                const qty = Math.max(0, parseInt(newQty, 10) || 0);
                try {
                    const data = await sendCartRequest(form.action, 'PATCH', { quantity: qty });
                    if (qty <= 0 || data.item_quantity <= 0) {
                        document.querySelector(`.cart-item-row[data-item-id="${itemId}"]`)?.remove();
                        if ((data.cart_count || 0) === 0) {
                            window.location.reload();
                            return;
                        }
                    } else {
                        if (input) input.value = data.item_quantity;
                        if (decBtn) decBtn.value = Math.max(0, data.item_quantity - 1);
                        if (incBtn) incBtn.value = data.item_quantity + 1;
                        const lineEl = document.querySelector(`.cart-line-total[data-item-id="${itemId}"]`);
                        if (lineEl && data.line_total_formatted) {
                            lineEl.textContent = data.line_total_formatted;
                        }
                    }
                    applyTotals(data);
                } catch (_) {
                    form.submit();
                }
            }

            if (decBtn) {
                decBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    updateQty(Math.max(1, (parseInt(input.value, 10) || 1) - 1));
                });
            }
            if (incBtn) {
                incBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    updateQty((parseInt(input.value, 10) || 1) + 1);
                });
            }
            if (input) {
                input.addEventListener('change', function () {
                    updateQty(this.value);
                });
            }
        });

        document.querySelectorAll('.cart-remove-form').forEach(form => {
            form.addEventListener('submit', async function (e) {
                e.preventDefault();
                if (!confirm('Bạn có chắc muốn xóa món này khỏi giỏ hàng?')) return;
                const itemId = form.dataset.itemId;
                try {
                    const data = await sendCartRequest(form.action, 'DELETE', {});
                    document.querySelector(`.cart-item-row[data-item-id="${itemId}"]`)?.remove();
                    if ((data.cart_count || 0) === 0) {
                        window.location.reload();
                        return;
                    }
                    applyTotals(data);
                } catch (_) {
                    form.submit();
                }
            });
        });
    })();
</script>
@endpush
