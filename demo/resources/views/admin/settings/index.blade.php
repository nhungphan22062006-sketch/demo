@extends('layouts.admin')

@section('title', 'Cài Đặt Hệ Thống - TATA Admin')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h3 class="fw-bold text-dark mb-1">Cài Đặt Hệ Thống Website</h3>
                <p class="text-secondary small mb-0">Cấu hình thông tin cửa hàng, phí giao hàng và thông tin chuyển khoản.</p>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <h6 class="fw-bold text-danger text-uppercase small mb-3">1. Thông tin chung</h6>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Tên thương hiệu / Website <span class="text-danger">*</span></label>
                        <input type="text" name="site_name" class="form-control" value="{{ old('site_name', $settings['site_name']) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Hotline đặt món <span class="text-danger">*</span></label>
                        <input type="text" name="hotline" class="form-control" value="{{ old('hotline', $settings['hotline']) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Email hỗ trợ <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" value="{{ old('email', $settings['email']) }}" required>
                    </div>
                </div>

                <h6 class="fw-bold text-danger text-uppercase small mb-3 pt-3 border-top">2. Cấu hình giao hàng &amp; đặt món</h6>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Phí giao hàng mặc định (VNĐ) <span class="text-danger">*</span></label>
                        <input type="number" name="shipping_fee_default" class="form-control" value="{{ old('shipping_fee_default', (int) $settings['shipping_fee_default']) }}" required min="0">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Đơn tối thiểu miễn phí ship (VNĐ) <span class="text-danger">*</span></label>
                        <input type="number" name="free_shipping_threshold" class="form-control" value="{{ old('free_shipping_threshold', (int) $settings['free_shipping_threshold']) }}" required min="0">
                    </div>
                    <div class="col-md-4 d-flex align-items-center mt-4">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="allow_guest_checkout" value="1" id="allowGuest" {{ old('allow_guest_checkout', $settings['allow_guest_checkout']) == '1' ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold small" for="allowGuest">Cho phép khách vãng lai đặt hàng</label>
                        </div>
                    </div>
                </div>

                <h6 class="fw-bold text-danger text-uppercase small mb-3 pt-3 border-top">3. Cấu hình thanh toán chuyển khoản bằng mã QR (VietQR)</h6>
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Mã ngân hàng (VietQR)</label>
                        <input type="text" name="bank_code" class="form-control text-uppercase" placeholder="ACB, VCB, MB, TCB..." value="{{ old('bank_code', $settings['bank_code']) }}">
                        <small class="text-muted">Ví dụ: ACB, VCB, MB, TCB, BIDV, VPB...</small>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Số tài khoản nhận tiền</label>
                        <input type="text" name="bank_account_number" class="form-control font-monospace" placeholder="123456789" value="{{ old('bank_account_number', $settings['bank_account_number']) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Tên chủ tài khoản</label>
                        <input type="text" name="bank_account_name" class="form-control" placeholder="CONG TY TNHH TATA FAST FOOD" value="{{ old('bank_account_name', $settings['bank_account_name']) }}">
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Tải lên ảnh mã QR riêng (tùy chọn)</label>
                        <input type="file" name="bank_qr_image_file" class="form-control" accept="image/jpeg,image/png,image/webp">
                        <small class="text-muted">Để trống để hệ thống tự tạo mã VietQR động kèm số tiền &amp; mã đơn hàng.</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Hoặc nhập URL / đường dẫn ảnh QR</label>
                        <input type="text" name="bank_qr_image" class="form-control" placeholder="/images/qr/... hoặc https://..." value="{{ old('bank_qr_image', $settings['bank_qr_image']) }}">
                        @if(!empty($settings['bank_qr_image']))
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="remove_bank_qr_image" value="1" id="removeQrImage">
                                <label class="form-check-label small text-danger" for="removeQrImage">Xóa ảnh QR tùy chỉnh (quay lại dùng VietQR tự động)</label>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold small">Thông tin tài khoản bổ sung (Hiển thị kèm mã QR)</label>
                    <textarea name="bank_account_info" class="form-control" rows="3" placeholder="Tên ngân hàng, số tài khoản, chủ tài khoản...">{{ old('bank_account_info', $settings['bank_account_info']) }}</textarea>
                </div>

                <div class="text-end pt-3 border-top">
                    <button type="submit" class="btn btn-danger rounded-pill px-5 fw-bold">
                        <i class="bi bi-save me-1"></i> Lưu Cấu Hình
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
