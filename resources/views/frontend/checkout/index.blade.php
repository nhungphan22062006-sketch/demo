@extends('layouts.frontend')

@section('title', 'Thanh Toán Đặt Món - TATA Fast Food')

@section('content')
<div class="row mb-4">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none">Trang chủ</a></li>
                <li class="breadcrumb-item"><a href="{{ route('cart.index') }}" class="text-decoration-none">Giỏ hàng</a></li>
                <li class="breadcrumb-item active" aria-current="page">Thanh toán đơn hàng</li>
            </ol>
        </nav>
    </div>
</div>

<h3 class="fw-bold text-dark mb-4"><i class="bi bi-credit-card-2-front text-tata me-2"></i> Thông Tin Đặt Hàng & Thanh Toán</h3>

<form action="{{ route('checkout.process') }}" method="POST" novalidate>
    @csrf
    <div class="row g-4">
        <!-- Customer Info and Address -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                <h5 class="fw-bold mb-3 text-dark border-bottom pb-2">
                    <i class="bi bi-person-lines-fill text-danger me-2"></i> 1. Thông Tin Người Nhận
                </h5>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Họ và tên người nhận <span class="text-danger">*</span></label>
                        <input type="text" name="customer_name" class="form-control" placeholder="Nguyễn Văn A"
                               value="{{ old('customer_name', Auth::user()?->name) }}" required>
                        @error('customer_name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Số điện thoại liên hệ <span class="text-danger">*</span></label>
                        <input type="text" name="phone" class="form-control" placeholder="0901234567"
                               value="{{ old('phone', Auth::user()?->phone) }}" required>
                        @error('phone')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold small">Địa chỉ Email (Nhận thông báo)</label>
                        <input type="email" name="email" class="form-control" placeholder="email@example.com"
                               value="{{ old('email', Auth::user()?->email) }}">
                        @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold small">Địa chỉ nhận món ăn cụ thể <span class="text-danger">*</span></label>
                        <textarea name="shipping_address" class="form-control" rows="2" placeholder="Số nhà, tên đường, phường/xã, quận/huyện, thành phố..." required>{{ old('shipping_address') }}</textarea>
                        @error('shipping_address')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold small">Ghi chú cho bếp hoặc người giao hàng</label>
                        <textarea name="note" class="form-control" rows="2" placeholder="Ví dụ: Giao lên lầu 3, ít cay, nhiều tương ớt...">{{ old('note') }}</textarea>
                        @error('note')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            <!-- Payment Method Selection -->
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                <h5 class="fw-bold mb-3 text-dark border-bottom pb-2">
                    <i class="bi bi-wallet2 text-danger me-2"></i> 2. Phương Thức Thanh Toán
                </h5>

                <div class="mb-3">
                    <div class="form-check p-3 border rounded-3 mb-3 bg-light">
                        <input class="form-check-input ms-0 me-3" type="radio" name="payment_method" id="pay_cod" value="COD" {{ old('payment_method', 'COD') === 'COD' ? 'checked' : '' }} onchange="toggleBankInfo(false)">
                        <label class="form-check-label fw-bold d-block" for="pay_cod">
                            <i class="bi bi-cash-coin text-success fs-5 me-2"></i> Thanh toán tiền mặt khi nhận hàng (COD)
                            <div class="small fw-normal text-muted mt-1">Khách hàng kiểm tra món ăn và thanh toán tiền trực tiếp cho tài xế giao hàng.</div>
                        </label>
                    </div>

                    <div class="form-check p-3 border rounded-3 bg-light">
                        <input class="form-check-input ms-0 me-3" type="radio" name="payment_method" id="pay_bank" value="bank_transfer" {{ old('payment_method') === 'bank_transfer' ? 'checked' : '' }} onchange="toggleBankInfo(true)">
                        <label class="form-check-label fw-bold d-block" for="pay_bank">
                            <i class="bi bi-qr-code-scan text-primary fs-5 me-2"></i> Chuyển khoản ngân hàng (Quét mã QR)
                            <div class="small fw-normal text-muted mt-1">Quét mã QR VietQR để thanh toán nhanh chóng, chính xác theo tổng tiền đơn hàng.</div>
                        </label>
                    </div>
                    @error('payment_method')<div class="text-danger small mt-2">{{ $message }}</div>@enderror

                    <!-- Bank QR display box -->
                    <div id="bankDetailsBox" class="mt-3 {{ old('payment_method') === 'bank_transfer' ? '' : 'd-none' }}">
                        @include('partials.bank_qr_box', [
                            'qrData' => $qrData,
                            'qrTitle' => 'Quét Mã QR Chuyển Khoản (VietQR)',
                            'qrSubtitle' => 'Sau khi bấm Xác Nhận Đặt Món, mã QR kèm mã đơn hàng chính thức sẽ hiển thị để bạn đối soát.'
                        ])
                    </div>
                </div>
            </div>
        </div>

        <!-- Order Summary & Checkout Button -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h5 class="fw-bold mb-3 text-dark border-bottom pb-2">
                    <i class="bi bi-receipt text-danger me-2"></i> Món Đã Chọn ({{ $totals['items_count'] }})
                </h5>

                <div class="overflow-auto mb-3" style="max-height: 250px;">
                    @foreach($cart->items as $item)
                        @php
                            $prod = $item->product;
                            $optionsExtra = 0.0;
                            if(!empty($item->selected_options) && is_array($item->selected_options)) {
                                foreach($item->selected_options as $opt) {
                                    if(isset($opt['extra_price'])) $optionsExtra += (float)$opt['extra_price'];
                                }
                            }
                            $unitPrice = ($prod ? (float)$prod->current_price : (float)$item->unit_price_snapshot) + $optionsExtra;
                        @endphp
                        <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                            <div>
                                <div class="fw-bold small">{{ $prod?->name ?: 'Món ăn' }} <span class="text-muted">x {{ $item->quantity }}</span></div>
                                @if(!empty($item->selected_options))
                                    <div class="text-muted" style="font-size: 0.8rem;">
                                        @foreach($item->selected_options as $o)
                                            <span>{{ $o['value_name'] ?? '' }} </span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                            <span class="small fw-semibold text-danger">{{ number_format($unitPrice * $item->quantity) }}đ</span>
                        </div>
                    @endforeach
                </div>

                <!-- Hidden coupon code field or applied info -->
                @if($couponCode)
                    <input type="hidden" name="coupon_code" value="{{ $couponCode }}">
                    <div class="alert alert-warning p-2 small mb-3 d-flex justify-content-between align-items-center">
                        <span>Mã giảm: <strong>{{ $couponCode }}</strong></span>
                        <span class="text-success fw-bold">-{{ number_format($totals['discount_amount']) }}đ</span>
                    </div>
                @endif

                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary small">Tạm tính món ăn:</span>
                    <span class="fw-semibold">{{ number_format($totals['subtotal']) }}đ</span>
                </div>

                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary small">Giảm giá voucher:</span>
                    <span class="fw-semibold text-success">-{{ number_format($totals['discount_amount']) }}đ</span>
                </div>

                <div class="d-flex justify-content-between mb-3">
                    <span class="text-secondary small">Phí giao hàng:</span>
                    <span class="fw-semibold">
                        @if($totals['shipping_fee'] == 0)
                            <span class="text-success">Miễn phí</span>
                        @else
                            {{ number_format($totals['shipping_fee']) }}đ
                        @endif
                    </span>
                </div>

                <hr>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <span class="fs-5 fw-bold text-dark">Tổng cộng:</span>
                    <span class="fs-3 fw-bold text-danger">{{ number_format($totals['total_amount']) }}đ</span>
                </div>

                <button type="submit" class="btn btn-tata btn-lg rounded-pill w-100 fw-bold shadow">
                    <i class="bi bi-check2-circle me-1"></i> Xác Nhận Đặt Món
                </button>

                <div class="mt-3 text-center">
                    <small class="text-muted">Nhấn Đặt Món đồng nghĩa bạn đồng ý với Điều khoản dịch vụ của TATA Fast Food.</small>
                </div>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script>
    function toggleBankInfo(show) {
        const box = document.getElementById('bankDetailsBox');
        if (show) {
            box.classList.remove('d-none');
        } else {
            box.classList.add('d-none');
        }
    }
</script>
@endpush
@endsection
