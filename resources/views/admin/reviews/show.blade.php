@extends('layouts.admin')

@section('title', 'Chi Tiết Đánh Giá Món Ăn - TATA Admin')

@section('content')
<div class="mb-4">
    <a href="{{ route('admin.reviews.index') }}" class="small text-secondary text-decoration-none">
        <i class="bi bi-arrow-left"></i> Quay lại danh sách đánh giá
    </a>
    <h3 class="fw-bold text-dark mt-1 mb-0">Chi Tiết Đánh Giá #{{ $review->id }}</h3>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 border-bottom pb-3 mb-3">
                <div>
                    <h5 class="fw-bold text-dark mb-1">{{ $review->product?->name ?? 'Món đã xóa' }}</h5>
                    <small class="text-muted">Gửi lúc: {{ $review->created_at?->format('d/m/Y H:i:s') }}</small>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge {{ $review->status === 'approved' ? 'bg-success' : 'bg-secondary' }} px-3 py-2">
                        {{ $review->status === 'approved' ? 'Hiển thị' : 'Đang ẩn' }}
                    </span>
                    <form action="{{ route('admin.reviews.toggle', $review->id) }}" method="POST" class="d-inline">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                            {{ $review->status === 'approved' ? 'Ẩn đánh giá' : 'Hiện đánh giá' }}
                        </button>
                    </form>
                </div>
            </div>

            <div class="mb-3 text-warning fs-5">
                @for($i = 1; $i <= 5; $i++)
                    <i class="bi {{ $i <= $review->rating ? 'bi-star-fill' : 'bi-star text-muted' }}"></i>
                @endfor
                <strong class="ms-2 fs-6 text-dark">{{ $review->rating }}/5 sao</strong>
            </div>

            <div class="bg-light rounded-3 p-3 mb-3" style="white-space: pre-line;">{{ $review->comment }}</div>

            @if($review->image)
                <div class="mt-2">
                    <a href="{{ $review->image }}" target="_blank">
                        <img src="{{ $review->image }}" alt="Ảnh đánh giá" class="rounded-3 border" style="max-width: 280px; max-height: 220px; object-fit: cover;">
                    </a>
                </div>
            @endif
        </div>

        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h5 class="fw-bold text-dark mb-3">
                <i class="bi bi-reply-fill text-danger me-2"></i> Phản Hồi Của Quản Trị Viên
            </h5>

            @if($review->admin_reply)
                <div class="alert alert-success border-0 bg-success-subtle text-dark rounded-3 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-1 small text-muted">
                        <strong>{{ $review->repliedBy?->name ?? 'Quản trị viên' }}</strong>
                        <span>{{ $review->replied_at?->format('d/m/Y H:i') }}</span>
                    </div>
                    <div style="white-space: pre-line;">{{ $review->admin_reply }}</div>
                </div>
            @endif

            @if(Auth::user()->isAdmin())
                <form action="{{ route('admin.reviews.reply', $review->id) }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">
                            {{ $review->admin_reply ? 'Chỉnh sửa phản hồi' : 'Nhập phản hồi gửi khách hàng' }}
                            <span class="text-danger">*</span>
                        </label>
                        <textarea name="admin_reply" rows="4" class="form-control @error('admin_reply') is-invalid @enderror" placeholder="Cảm ơn quý khách đã đánh giá..." required maxlength="2000">{{ old('admin_reply', $review->admin_reply) }}</textarea>
                        @error('admin_reply')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold">
                        <i class="bi bi-send-fill me-1"></i> {{ $review->admin_reply ? 'Cập Nhật Phản Hồi' : 'Gửi Phản Hồi' }}
                    </button>
                </form>
            @else
                <div class="alert alert-secondary mb-0 small">Chỉ Quản trị viên (Admin) mới có quyền trả lời đánh giá.</div>
            @endif
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Thông Tin Khách Hàng</h6>
            <div class="mb-2 small">
                <span class="text-muted d-block">Khách hàng:</span>
                <strong>{{ $review->user?->name ?? 'Khách hàng' }}</strong>
            </div>
            <div class="mb-2 small">
                <span class="text-muted d-block">Email:</span>
                <span>{{ $review->user?->email ?? 'Không có' }}</span>
            </div>
            <div class="mb-2 small">
                <span class="text-muted d-block">Xác thực mua hàng:</span>
                @if($review->is_verified_purchase)
                    <span class="badge bg-success-subtle text-success border border-success-subtle">Đã mua món này</span>
                @else
                    <span class="badge bg-light text-secondary border">Chưa xác thực đơn</span>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
