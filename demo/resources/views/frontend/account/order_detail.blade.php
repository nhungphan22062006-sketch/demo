@extends('layouts.frontend')

@section('title', 'Chi Tiết Đơn Hàng ' . $order->order_code . ' - TATA Fast Food')

@section('content')
<div class="row mb-4">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none">Trang chủ</a></li>
                <li class="breadcrumb-item"><a href="{{ route('account.orders') }}" class="text-decoration-none">Đơn hàng của tôi</a></li>
                <li class="breadcrumb-item active">{{ $order->order_code }}</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 border-bottom pb-3">
                <div>
                    <h4 class="fw-bold text-dark mb-1">Mã đơn: <span class="text-danger">{{ $order->order_code }}</span></h4>
                    <small class="text-muted">Ngày đặt: {{ $order->created_at->format('d/m/Y H:i:s') }}</small>
                </div>
                <div>
                    @php
                        $badgeClass = match($order->order_status) {
                            'Pending' => 'bg-warning text-dark',
                            'Confirmed' => 'bg-info text-dark',
                            'Preparing' => 'bg-primary text-white',
                            'Delivering' => 'bg-info text-white',
                            'Completed' => 'bg-success text-white',
                            'Cancelled' => 'bg-danger text-white',
                            default => 'bg-secondary text-white'
                        };
                    @endphp
                    <span class="badge {{ $badgeClass }} fs-6 px-3 py-2">{{ $order->order_status }}</span>
                </div>
            </div>

            <!-- Ordered Items Table -->
            <h6 class="fw-bold mb-3">Món ăn đã đặt:</h6>
            <div class="table-responsive mb-3">
                <table class="table align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Món</th>
                            <th class="text-center">Đơn giá</th>
                            <th class="text-center">Số lượng</th>
                            <th class="text-end">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                            <tr>
                                <td>
                                    <strong>{{ $item->product_name }}</strong>
                                    @if(!empty($item->options) && is_array($item->options))
                                        <div class="small text-muted">
                                            @foreach($item->options as $opt)
                                                <span>• {{ $opt['option_name'] ?? '' }}: {{ $opt['value_name'] ?? '' }} </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="text-center">{{ number_format($item->unit_price) }}đ</td>
                                <td class="text-center">{{ $item->quantity }}</td>
                                <td class="text-end fw-bold text-danger">{{ number_format($item->line_total) }}đ</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="text-end text-secondary">Tạm tính:</td>
                            <td class="text-end">{{ number_format($order->subtotal) }}đ</td>
                        </tr>
                        @if($order->discount_amount > 0)
                            <tr>
                                <td colspan="3" class="text-end text-secondary">Giảm giá mã khuyến mãi:</td>
                                <td class="text-end text-success">-{{ number_format($order->discount_amount) }}đ</td>
                            </tr>
                        @endif
                        <tr>
                            <td colspan="3" class="text-end text-secondary">Phí giao hàng:</td>
                            <td class="text-end">{{ number_format($order->shipping_fee) }}đ</td>
                        </tr>
                        <tr class="fs-5 fw-bold">
                            <td colspan="3" class="text-end text-dark">Tổng thanh toán:</td>
                            <td class="text-end text-danger">{{ number_format($order->total_amount) }}đ</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Order Timeline / Status History -->
        <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-clock-history me-1"></i> Lịch Sử Xử Lý Đơn Hàng</h6>
            <ul class="list-group list-group-flush">
                @foreach($order->statusHistories as $history)
                    <li class="list-group-item px-0 py-2 d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div>
                            <span class="badge bg-secondary me-2">{{ $history->new_status }}</span>
                            <span class="small text-dark">{{ $history->note ?: 'Đã chuyển trạng thái đơn hàng' }}</span>
                        </div>
                        <small class="text-muted">{{ $history->created_at->format('d/m/Y H:i') }}</small>
                    </li>
                @endforeach
            </ul>
        </div>

        <!-- Customer Post-Delivery Feedback -->
        @if($order->order_status === \App\Models\Order::STATUS_COMPLETED)
            <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4" id="orderFeedbackSection">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
                    <h5 class="fw-bold text-dark mb-0">
                        <i class="bi bi-star-fill text-warning me-2"></i> Đánh Giá Sau Khi Nhận Hàng (Feedback)
                    </h5>
                    <span class="badge bg-success-subtle text-success border border-success-subtle">Đơn hàng đã hoàn tất</span>
                </div>

                <div id="orderFeedbackBody">
                    @if($order->feedback)
                        <div class="bg-light rounded-4 p-3 p-md-4">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                <div class="text-warning fs-5">
                                    @for($i = 1; $i <= 5; $i++)
                                        <i class="bi {{ $i <= $order->feedback->rating ? 'bi-star-fill' : 'bi-star text-muted' }}"></i>
                                    @endfor
                                    <span class="ms-2 fs-6 fw-bold text-dark">{{ $order->feedback->rating }}/5 sao</span>
                                </div>
                                <small class="text-muted">Gửi lúc: {{ $order->feedback->created_at?->format('d/m/Y H:i') }}</small>
                            </div>
                            <p class="mb-3 text-dark">{{ $order->feedback->comment }}</p>

                            @if($order->feedback->media_path)
                                @if($order->feedback->media_type === 'video')
                                    <video controls playsinline class="rounded-4 border bg-dark w-100" style="max-width: 420px; max-height: 280px;">
                                        <source src="{{ $order->feedback->media_path }}">
                                        Trình duyệt không hỗ trợ phát video.
                                    </video>
                                @else
                                    <a href="{{ $order->feedback->media_path }}" target="_blank">
                                        <img src="{{ $order->feedback->media_path }}" alt="Ảnh feedback đơn hàng" class="rounded-4 border shadow-sm img-fluid" style="max-width: 280px; max-height: 220px; object-fit: cover;">
                                    </a>
                                @endif
                            @endif

                            @if($order->feedback->admin_reply)
                                <div class="mt-3 p-3 bg-white rounded-4 border-start border-4 border-danger shadow-sm">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-1">
                                        <span class="fw-bold small text-danger">
                                            <i class="bi bi-shop me-1"></i> Phản hồi từ TATA Fast Food
                                        </span>
                                        @if($order->feedback->replied_at)
                                            <small class="text-muted">{{ $order->feedback->replied_at->format('d/m/Y H:i') }}</small>
                                        @endif
                                    </div>
                                    <p class="mb-0 small text-dark">{{ $order->feedback->admin_reply }}</p>
                                </div>
                            @endif
                        </div>
                    @else
                        <form action="{{ route('account.order.feedback', $order->order_code) }}" method="POST" enctype="multipart/form-data" id="orderFeedbackForm">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label fw-semibold small d-block">Mức độ hài lòng của bạn <span class="text-danger">*</span></label>
                                <div class="d-flex flex-wrap gap-2">
                                    @for($star = 1; $star <= 5; $star++)
                                        <input type="radio" class="btn-check" name="rating" id="fb_star_{{ $star }}" value="{{ $star }}" {{ (int) old('rating', 5) === $star ? 'checked' : '' }}>
                                        <label class="btn btn-outline-warning btn-sm rounded-pill px-3 fw-semibold" for="fb_star_{{ $star }}">
                                            {{ $star }} <i class="bi bi-star-fill"></i>
                                        </label>
                                    @endfor
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Ghi đánh giá trải nghiệm <span class="text-danger">*</span></label>
                                <textarea name="comment" rows="3" class="form-control @error('comment') is-invalid @enderror" placeholder="Chia sẻ cảm nhận về chất lượng món ăn, đóng gói và giao hàng..." required>{{ old('comment') }}</textarea>
                                @error('comment')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Đính kèm hình ảnh hoặc video thực tế (tùy chọn, tối đa 20MB)</label>
                                <input type="file" name="media" id="feedbackMediaInput" class="form-control @error('media') is-invalid @enderror" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime">
                                @error('media')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div id="feedbackMediaPreview" class="mt-2 d-none"></div>
                            </div>

                            <div id="feedbackAlert" class="alert small py-2 d-none"></div>

                            <button type="submit" class="btn btn-tata rounded-pill px-4 fw-bold" id="submitFeedbackBtn">
                                <i class="bi bi-send-fill me-1"></i> Gửi Feedback Đơn Hàng
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @endif
    </div>

    <!-- Delivery and Payment Information -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Thông Tin Người Nhận</h6>
            <div class="mb-2 small">
                <span class="text-muted d-block">Người nhận:</span>
                <strong>{{ $order->customer_name }}</strong>
            </div>
            <div class="mb-2 small">
                <span class="text-muted d-block">Số điện thoại:</span>
                <strong>{{ $order->phone }}</strong>
            </div>
            <div class="mb-2 small">
                <span class="text-muted d-block">Địa chỉ giao:</span>
                <div>{{ $order->shipping_address }}</div>
            </div>
            @if($order->note)
                <div class="small mt-2 p-2 bg-light rounded-3">
                    <span class="text-muted d-block">Ghi chú:</span>
                    <em>{{ $order->note }}</em>
                </div>
            @endif
        </div>

        <div class="card border-0 shadow-sm rounded-4 p-4">
            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Thanh Toán</h6>
            <div class="mb-2 small">
                <span class="text-muted d-block">Phương thức:</span>
                <strong>{{ $order->payment_method === 'COD' ? 'Tiền mặt khi nhận món (COD)' : 'Chuyển khoản ngân hàng (Mã QR)' }}</strong>
            </div>
            <div class="mb-2 small">
                <span class="text-muted d-block">Tình trạng thanh toán:</span>
                <span class="badge {{ $order->payment_status === 'paid' ? 'bg-success' : 'bg-warning text-dark' }}">
                    {{ $order->payment_status === 'paid' ? 'ĐÃ THANH TOÁN' : 'CHƯA THANH TOÁN' }}
                </span>
            </div>
        </div>

        @if($order->payment_method === 'bank_transfer' && $order->payment_status !== 'paid' && $order->order_status !== 'Cancelled')
            <div class="mt-4">
                @include('partials.bank_qr_box', [
                    'qrData' => $qrData,
                    'qrTitle' => 'Quét Mã QR Thanh Toán',
                    'qrSubtitle' => 'Quét mã bằng ứng dụng ngân hàng để thanh toán đơn hàng này.'
                ])
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const mediaInput = document.getElementById('feedbackMediaInput');
        const previewBox = document.getElementById('feedbackMediaPreview');
        if (mediaInput && previewBox) {
            mediaInput.addEventListener('change', function () {
                const file = this.files && this.files[0];
                previewBox.innerHTML = '';
                if (!file) {
                    previewBox.classList.add('d-none');
                    return;
                }
                const url = URL.createObjectURL(file);
                if (file.type.startsWith('video/')) {
                    const v = document.createElement('video');
                    v.src = url;
                    v.controls = true;
                    v.className = 'rounded-3 border bg-dark';
                    v.style.maxWidth = '320px';
                    v.style.maxHeight = '200px';
                    previewBox.appendChild(v);
                } else {
                    const img = document.createElement('img');
                    img.src = url;
                    img.className = 'rounded-3 border';
                    img.style.maxWidth = '200px';
                    img.style.maxHeight = '160px';
                    img.style.objectFit = 'cover';
                    previewBox.appendChild(img);
                }
                previewBox.classList.remove('d-none');
            });
        }

        const form = document.getElementById('orderFeedbackForm');
        const btn = document.getElementById('submitFeedbackBtn');
        const alertBox = document.getElementById('feedbackAlert');
        const bodyBox = document.getElementById('orderFeedbackBody');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        if (form && btn && bodyBox) {
            form.addEventListener('submit', async function (e) {
                e.preventDefault();
                btn.disabled = true;
                const origHtml = btn.innerHTML;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Đang gửi...';
                if (alertBox) alertBox.className = 'alert small py-2 d-none';

                try {
                    const res = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: new FormData(form),
                    });
                    const data = await res.json();
                    if (!res.ok) {
                        const firstError = data.errors ? Object.values(data.errors).flat()[0] : null;
                        throw new Error(firstError || data.message || 'Không thể gửi feedback.');
                    }

                    const fb = data.feedback;
                    let stars = '';
                    for (let i = 1; i <= 5; i++) {
                        stars += `<i class="bi ${i <= fb.rating ? 'bi-star-fill' : 'bi-star text-muted'}"></i>`;
                    }
                    let mediaHtml = '';
                    if (fb.media_path) {
                        mediaHtml = fb.media_type === 'video'
                            ? `<video controls playsinline class="rounded-4 border bg-dark w-100" style="max-width:420px;max-height:280px;"><source src="${fb.media_path}"></video>`
                            : `<a href="${fb.media_path}" target="_blank"><img src="${fb.media_path}" alt="Ảnh feedback" class="rounded-4 border shadow-sm" style="max-width:280px;max-height:220px;object-fit:cover;"></a>`;
                    }

                    const esc = s => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                    bodyBox.innerHTML = `
                        <div class="alert alert-success small py-2 mb-3"><i class="bi bi-check-circle-fill me-1"></i> ${esc(data.message)}</div>
                        <div class="bg-light rounded-4 p-3 p-md-4">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                <div class="text-warning fs-5">${stars}<span class="ms-2 fs-6 fw-bold text-dark">${fb.rating}/5 sao</span></div>
                                <small class="text-muted">Gửi lúc: ${esc(fb.created_at_human || '')}</small>
                            </div>
                            <p class="mb-3 text-dark">${esc(fb.comment)}</p>
                            ${mediaHtml}
                        </div>
                    `;
                } catch (err) {
                    if (alertBox) {
                        alertBox.className = 'alert alert-danger small py-2 mb-3';
                        alertBox.textContent = err.message || 'Có lỗi xảy ra khi gửi feedback.';
                    }
                } finally {
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                }
            });
        }
    })();
</script>
@endpush
