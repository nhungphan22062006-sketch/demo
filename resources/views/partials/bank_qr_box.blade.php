@php
    $qrTitle = $qrTitle ?? 'Quét Mã QR Để Thanh Toán (VietQR)';
    $qrSubtitle = $qrSubtitle ?? 'Mở ứng dụng ngân hàng trên điện thoại và quét mã QR bên dưới để chuyển khoản nhanh.';
@endphp

<div class="border border-primary rounded-4 p-3 bg-white shadow-sm">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 pb-2 border-bottom">
        <h6 class="fw-bold text-primary mb-0">
            <i class="bi bi-qr-code-scan me-2"></i>{{ $qrTitle }}
        </h6>
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">VietQR 24/7</span>
    </div>

    <div class="row g-3 align-items-center">
        <div class="col-md-5 text-center">
            @if(!empty($qrData['qr_url']))
                <div class="p-2 bg-light rounded-4 border d-inline-block">
                    <img src="{{ $qrData['qr_url'] }}"
                         alt="Mã QR chuyển khoản ngân hàng"
                         class="img-fluid rounded-3"
                         style="max-width: 220px;"
                         onerror="this.classList.add('d-none'); this.nextElementSibling.classList.remove('d-none');">
                    <div class="d-none p-3 text-muted small">
                        <i class="bi bi-wifi-off fs-3 d-block mb-1"></i>
                        Không tải được ảnh QR trực tuyến. Vui lòng chuyển khoản theo thông tin bên cạnh.
                    </div>
                </div>
                <div class="small text-muted mt-2">{{ $qrSubtitle }}</div>
            @else
                <div class="alert alert-warning small mb-0">
                    Chưa cấu hình thông tin tài khoản hoặc mã QR ngân hàng.
                </div>
            @endif
        </div>

        <div class="col-md-7 text-start">
            <div class="bg-light rounded-3 p-3 small">
                @if(!empty($qrData['bank_code']))
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-secondary">Ngân hàng:</span>
                        <strong>{{ $qrData['bank_code'] }}</strong>
                    </div>
                @endif

                @if(!empty($qrData['account_number']))
                    <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                        <span class="text-secondary">Số tài khoản:</span>
                        <div class="d-flex align-items-center gap-2">
                            <strong class="font-monospace text-dark">{{ $qrData['account_number'] }}</strong>
                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2"
                                    onclick="copyQrField(this, @js($qrData['account_number']))">
                                <i class="bi bi-clipboard"></i>
                            </button>
                        </div>
                    </div>
                @endif

                @if(!empty($qrData['account_name']))
                    <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                        <span class="text-secondary">Chủ tài khoản:</span>
                        <strong class="text-end">{{ $qrData['account_name'] }}</strong>
                    </div>
                @endif

                @if(!empty($qrData['amount']) && $qrData['amount'] > 0)
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-secondary">Số tiền:</span>
                        <strong class="text-danger fs-6">{{ number_format($qrData['amount']) }}đ</strong>
                    </div>
                @endif

                @if(!empty($qrData['transfer_note']))
                    <div class="d-flex justify-content-between align-items-center gap-2 pt-2 border-top">
                        <span class="text-secondary">Nội dung CK:</span>
                        <div class="d-flex align-items-center gap-2">
                            <strong class="text-danger font-monospace">{{ $qrData['transfer_note'] }}</strong>
                            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2"
                                    onclick="copyQrField(this, @js($qrData['transfer_note']))">
                                <i class="bi bi-clipboard"></i>
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            @if(!empty($qrData['bank_info']))
                <pre class="bg-light p-2 px-3 rounded-3 small mt-2 mb-0 text-muted font-monospace" style="white-space: pre-wrap;">{{ $qrData['bank_info'] }}</pre>
            @endif
        </div>
    </div>
</div>

@once
    @push('scripts')
    <script>
        function copyQrField(btn, text) {
            if (!navigator.clipboard) return;
            navigator.clipboard.writeText(text).then(() => {
                const original = btn.innerHTML;
                btn.innerHTML = '<i class="bi bi-check-lg"></i>';
                setTimeout(() => { btn.innerHTML = original; }, 1500);
            });
        }
    </script>
    @endpush
@endonce
