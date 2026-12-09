@extends('layouts.admin')

@section('title', 'Chi Tiết Feedback Đơn Hàng - TATA Admin')

@section('content')
<div class="mb-4">
    <a href="{{ route('admin.order_feedbacks.index') }}" class="small text-secondary text-decoration-none">
        <i class="bi bi-arrow-left"></i> Quay lại danh sách feedback đơn hàng
    </a>
    <h3 class="fw-bold text-dark mt-1 mb-0">
        Chi Tiết Feedback Đơn Hàng: <span class="text-danger">{{ $orderFeedback->order?->order_code ?? '#' . $orderFeedback->order_id }}</span>
    </h3>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 border-bottom pb-3 mb-3">
                <div>
                    <h5 class="fw-bold text-dark mb-1">Đánh giá của {{ $orderFeedback->user?->name ?? 'Khách hàng' }}</h5>
                    <small class="text-muted">Gửi lúc: {{ $orderFeedback->created_at?->format('d/m/Y H:i:s') }}</small>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge {{ $orderFeedback->status === 'approved' ? 'bg-success' : 'bg-secondary' }} px-3 py-2">
                        {{ $orderFeedback->status === 'approved' ? 'Hiển thị' : 'Đang ẩn' }}
                    </span>
                    <form action="{{ route('admin.order_feedbacks.toggle', $orderFeedback->id) }}" method="POST" class="d-inline">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                            {{ $orderFeedback->status === 'approved' ? 'Ẩn feedback' : 'Hiện feedback' }}
                        </button>
                    </form>
                </div>
            </div>

            <div class="mb-3 text-warning fs-5">
                @for($i = 1; $i <= 5; $i++)
                    <i class="bi {{ $i <= $orderFeedback->rating ? 'bi-star-fill' : 'bi-star text-muted' }}"></i>
                @endfor
                <strong class="ms-2 fs-6 text-dark">{{ $orderFeedback->rating }}/5 sao</strong>
            </div>

            <div class="bg-light rounded-3 p-3 mb-3" style="white-space: pre-line;">{{ $orderFeedback->comment }}</div>

            @if($orderFeedback->media_path)
                @if($orderFeedback->media_type === 'video')
                    <video controls playsinline class="rounded-3 border bg-dark" style="max-width: 360px; max-height: 240px;">
                        <source src="{{ $orderFeedback->media_path }}">
                    </video>
                @else
                    <a href="{{ $orderFeedback->media_path }}" target="_blank">
                        <img src="{{ $orderFeedback->media_path }}" alt="Ảnh feedback" class="rounded-3 border" style="max-width: 280px; max-height: 220px; object-fit: cover;">
                    </a>
                @endif
            @endif
        </div>

        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h5 class="fw-bold text-dark mb-3">
                <i class="bi bi-reply-fill text-danger me-2"></i> Phản Hồi Của Quản Trị Viên
            </h5>

            @if($orderFeedback->admin_reply)
                <div class="alert alert-success border-0 bg-success-subtle text-dark rounded-3 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-1 small text-muted">
                        <strong>{{ $orderFeedback->repliedBy?->name ?? 'Quản trị viên' }}</strong>
                        <span>{{ $orderFeedback->replied_at?->format('d/m/Y H:i') }}</span>
                    </div>
                    <div style="white-space: pre-line;">{{ $orderFeedback->admin_reply }}</div>
                </div>
            @endif

            <form action="{{ route('admin.order_feedbacks.reply', $orderFeedback->id) }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-semibold small">
                        {{ $orderFeedback->admin_reply ? 'Chỉnh sửa phản hồi' : 'Nhập phản hồi gửi khách hàng' }}
                        <span class="text-danger">*</span>
                    </label>
                    <textarea name="admin_reply" rows="4" class="form-control @error('admin_reply') is-invalid @enderror" placeholder="Cảm ơn quý khách đã góp ý cho đơn hàng..." required maxlength="2000">{{ old('admin_reply', $orderFeedback->admin_reply) }}</textarea>
                    @error('admin_reply')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold">
                    <i class="bi bi-send-fill me-1"></i> {{ $orderFeedback->admin_reply ? 'Cập Nhật Phản Hồi' : 'Gửi Phản Hồi' }}
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Thông Tin Đơn Hàng &amp; Khách</h6>
            <div class="mb-2 small">
                <span class="text-muted d-block">Khách hàng:</span>
                <strong>{{ $orderFeedback->user?->name ?? 'Khách hàng' }}</strong>
            </div>
            <div class="mb-2 small">
                <span class="text-muted d-block">Email:</span>
                <span>{{ $orderFeedback->user?->email ?? 'Không có' }}</span>
            </div>
            @if($orderFeedback->order)
                <div class="mb-3 small">
                    <span class="text-muted d-block">Tổng tiền đơn:</span>
                    <strong class="text-danger">{{ number_format($orderFeedback->order->total_amount) }}đ</strong>
                </div>
                <a href="{{ route('admin.orders.show', $orderFeedback->order->id) }}" class="btn btn-outline-danger btn-sm rounded-pill w-100">
                    Xem chi tiết đơn hàng
                </a>
            @endif
        </div>
    </div>
</div>
@endsection
