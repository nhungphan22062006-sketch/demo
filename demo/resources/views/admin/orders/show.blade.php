@extends('layouts.admin')

@section('title', 'Chi Tiết Đơn Hàng ' . $order->order_code . ' - TATA Admin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <a href="{{ route('admin.orders.index') }}" class="small text-secondary text-decoration-none">
            <i class="bi bi-arrow-left"></i> Quay lại danh sách đơn
        </a>
        <h3 class="fw-bold text-dark mt-1 mb-0">Đơn Hàng: <span class="text-danger">{{ $order->order_code }}</span></h3>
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
        <span class="badge {{ $badgeClass }} fs-5 px-3 py-2">{{ $order->order_status }}</span>
    </div>
</div>

<div class="row g-4">
    <!-- Left Column: Items and Status Transition -->
    <div class="col-lg-8">
        <!-- Status Transition Box -->
        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
            <h5 class="fw-bold text-dark mb-3 border-bottom pb-2">
                <i class="bi bi-arrow-repeat text-danger me-2"></i> Chuyển Đổi Trạng Thái Đơn Hàng (Quy trình chuẩn)
            </h5>

            @if(empty($allowedTransitions))
                <div class="alert alert-secondary mb-0">
                    <i class="bi bi-check-circle me-1"></i> Đơn hàng đã ở trạng thái kết thúc (<strong>{{ $order->order_status }}</strong>) và không thể chuyển trạng thái thêm.
                </div>
            @else
                <form action="{{ route('admin.orders.update_status', $order->id) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label fw-semibold small">Trạng thái chuyển tiếp <span class="text-danger">*</span></label>
                            <select name="order_status" id="statusSelect" class="form-select fw-bold" required onchange="handleStatusChange(this.value)">
                                <option value="">-- Chọn trạng thái mới --</option>
                                @foreach($allowedTransitions as $status)
                                    <option value="{{ $status }}">{{ $status }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-7">
                            <label class="form-label fw-semibold small">
                                Ghi chú / Lý do
                                <span id="cancelReasonRequired" class="text-danger d-none">* (Bắt buộc khi Hủy)</span>
                            </label>
                            <input type="text" name="note" id="statusNote" class="form-control" placeholder="Nhập lý do hoặc ghi chú tiến độ...">
                        </div>

                        <div class="col-12 text-end">
                            <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold">
                                Cập Nhật Trạng Thái
                            </button>
                        </div>
                    </div>
                </form>
            @endif
        </div>

        <!-- Ordered Items Table -->
        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
            <h5 class="fw-bold text-dark mb-3">Món Ăn Khách Đặt:</h5>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead class="table-light small">
                        <tr>
                            <th>Tên món ăn</th>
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
                                                <span>• {{ $opt['option_name'] ?? '' }}: <strong>{{ $opt['value_name'] ?? '' }}</strong> </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="text-center">{{ number_format($item->unit_price) }}đ</td>
                                <td class="text-center fw-bold">{{ $item->quantity }}</td>
                                <td class="text-end fw-bold text-danger">{{ number_format($item->line_total) }}đ</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="text-end text-secondary">Tạm tính món ăn:</td>
                            <td class="text-end fw-semibold">{{ number_format($order->subtotal) }}đ</td>
                        </tr>
                        @if($order->discount_amount > 0)
                            <tr>
                                <td colspan="3" class="text-end text-secondary">
                                    Giảm giá @if($order->coupon) (Mã: {{ $order->coupon->code }}) @endif:
                                </td>
                                <td class="text-end text-success fw-bold">-{{ number_format($order->discount_amount) }}đ</td>
                            </tr>
                        @endif
                        <tr>
                            <td colspan="3" class="text-end text-secondary">Phí giao hàng:</td>
                            <td class="text-end fw-semibold">{{ number_format($order->shipping_fee) }}đ</td>
                        </tr>
                        <tr class="fs-5 fw-bold">
                            <td colspan="3" class="text-end text-dark">Tổng tiền đơn hàng:</td>
                            <td class="text-end text-danger">{{ number_format($order->total_amount) }}đ</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Status History Timeline -->
        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
            <h5 class="fw-bold text-dark mb-3"><i class="bi bi-clock-history me-2"></i> Lịch Sử Xử Lý &amp; Đổi Trạng Thái</h5>
            <div class="list-group list-group-flush">
                @forelse($order->statusHistories as $history)
                    <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-start">
                        <div>
                            <span class="badge bg-secondary me-2">{{ $history->new_status }}</span>
                            <span class="small text-dark">{{ $history->note ?: 'Đã chuyển trạng thái' }}</span>
                            <div class="small text-muted mt-1">
                                Thao tác bởi: <strong>{{ $history->changer?->name ?: 'Hệ thống' }}</strong> ({{ $history->changer?->role ?: 'System' }})
                            </div>
                        </div>
                        <small class="text-muted">{{ $history->created_at->format('d/m/Y H:i:s') }}</small>
                    </div>
                @empty
                    <div class="text-muted small">Chưa có lịch sử trạng thái.</div>
                @endforelse
            </div>
        </div>

        @if($order->feedback)
            <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 bg-white">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h5 class="fw-bold text-dark mb-0"><i class="bi bi-star-fill text-warning me-2"></i> Feedback Của Khách Hàng</h5>
                    <a href="{{ route('admin.reviews.index', ['type' => 'feedback']) }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                        Xem trong Đánh giá khách hàng
                    </a>
                </div>
                <div class="bg-light rounded-4 p-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div class="text-warning">
                            @for($i = 1; $i <= 5; $i++)
                                <i class="bi {{ $i <= $order->feedback->rating ? 'bi-star-fill' : 'bi-star text-muted' }}"></i>
                            @endfor
                            <strong class="ms-2 text-dark">{{ $order->feedback->rating }}/5</strong>
                        </div>
                        <small class="text-muted">{{ $order->feedback->created_at?->format('d/m/Y H:i') }}</small>
                    </div>
                    <p class="mb-2">{{ $order->feedback->comment }}</p>
                    @if($order->feedback->media_path)
                        @if($order->feedback->media_type === 'video')
                            <video controls playsinline class="rounded-3 border bg-dark w-100" style="max-width: 360px; max-height: 240px;">
                                <source src="{{ $order->feedback->media_path }}">
                            </video>
                        @else
                            <a href="{{ $order->feedback->media_path }}" target="_blank">
                                <img src="{{ $order->feedback->media_path }}" alt="Ảnh feedback" class="rounded-3 border img-fluid" style="max-width: 240px; max-height: 180px; object-fit: cover;">
                            </a>
                        @endif
                    @endif

                    @if($order->feedback->admin_reply)
                        <div class="mt-3 p-3 bg-white rounded-3 border-start border-4 border-danger">
                            <div class="small fw-bold text-danger mb-1">
                                <i class="bi bi-reply-fill me-1"></i> Phản hồi từ TATA Fast Food
                                @if($order->feedback->replied_at)
                                    <span class="text-muted fw-normal">· {{ $order->feedback->replied_at->format('d/m/Y H:i') }}</span>
                                @endif
                            </div>
                            <div class="small text-dark">{{ $order->feedback->admin_reply }}</div>
                        </div>
                    @endif

                    <form action="{{ route('admin.reviews.feedback.reply', $order->feedback->id) }}" method="POST" class="mt-3 pt-3 border-top">
                        @csrf
                        @method('PATCH')
                        <label class="form-label small fw-semibold mb-1">
                            {{ $order->feedback->admin_reply ? 'Cập nhật phản hồi gửi khách hàng' : 'Trả lời feedback của khách hàng' }}
                        </label>
                        <div class="d-flex flex-column flex-sm-row gap-2">
                            <input type="text" name="admin_reply" class="form-control form-control-sm" value="{{ old('admin_reply', $order->feedback->admin_reply) }}" placeholder="Cảm ơn bạn đã ủng hộ TATA..." required>
                            <button type="submit" class="btn btn-sm btn-danger rounded-pill px-4 fw-semibold text-nowrap">
                                <i class="bi bi-send-fill me-1"></i> Gửi trả lời
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>

    <!-- Right Column: Customer Info and Payment Info -->
    <div class="col-lg-4">
        <!-- Customer Info Card -->
        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Thông Tin Người Nhận</h6>
            <div class="mb-2 small">
                <span class="text-muted d-block">Họ tên:</span>
                <strong class="fs-6">{{ $order->customer_name }}</strong>
            </div>
            <div class="mb-2 small">
                <span class="text-muted d-block">Số điện thoại:</span>
                <a href="tel:{{ $order->phone }}" class="text-danger fw-bold fs-6 text-decoration-none">{{ $order->phone }}</a>
            </div>
            <div class="mb-2 small">
                <span class="text-muted d-block">Email:</span>
                <div>{{ $order->email ?: 'Không có' }}</div>
            </div>
            <div class="mb-2 small">
                <span class="text-muted d-block">Địa chỉ nhận hàng:</span>
                <div class="fw-semibold">{{ $order->shipping_address }}</div>
            </div>
            @if($order->note)
                <div class="p-2 bg-light rounded-3 small mt-3">
                    <span class="text-muted d-block">Ghi chú của khách:</span>
                    <em>{{ $order->note }}</em>
                </div>
            @endif
        </div>

        <!-- Payment Card -->
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Thông Tin Thanh Toán</h6>
            <div class="mb-2 small">
                <span class="text-muted d-block">Phương thức thanh toán:</span>
                <strong class="fs-6">{{ $order->payment_method === 'COD' ? 'Tiền mặt khi nhận hàng (COD)' : 'Chuyển khoản ngân hàng (Mã QR)' }}</strong>
            </div>
            <div class="mb-2 small">
                <span class="text-muted d-block">Tình trạng thanh toán:</span>
                <span class="badge {{ $order->payment_status === 'paid' ? 'bg-success' : 'bg-warning text-dark' }} fs-6">
                    {{ $order->payment_status === 'paid' ? 'ĐÃ THU TIỀN (PAID)' : 'CHƯA THU TIỀN (UNPAID)' }}
                </span>
            </div>
            <div class="mb-2 small">
                <span class="text-muted d-block">Thời điểm tạo đơn:</span>
                <div>{{ $order->created_at->format('d/m/Y H:i:s') }}</div>
            </div>

            @if($order->payment_status !== 'paid' && $order->order_status !== 'Cancelled')
                <form action="{{ route('admin.orders.confirm_payment', $order->id) }}" method="POST" class="mt-3 pt-3 border-top" onsubmit="return confirm('Xác nhận đã thu tiền cho đơn hàng này?')">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-success btn-sm rounded-pill w-100 fw-bold">
                        <i class="bi bi-check2-circle me-1"></i> Xác Nhận Đã Thu Tiền
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>

@push('scripts')
<script>
    function handleStatusChange(status) {
        const reqSpan = document.getElementById('cancelReasonRequired');
        const noteInput = document.getElementById('statusNote');
        if (status === 'Cancelled') {
            reqSpan.classList.remove('d-none');
            noteInput.required = true;
            noteInput.placeholder = 'Bắt buộc nhập lý do hủy đơn hàng...';
        } else {
            reqSpan.classList.add('d-none');
            noteInput.required = false;
            noteInput.placeholder = 'Nhập lý do hoặc ghi chú tiến độ...';
        }
    }
</script>
@endpush
@endsection
