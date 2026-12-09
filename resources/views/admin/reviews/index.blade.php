@extends('layouts.admin')

@section('title', 'Quản Lý Đánh Giá Khách Hàng - TATA Admin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold text-dark mb-1">Quản Lý Đánh Giá Khách Hàng</h3>
        <p class="text-secondary small mb-0">Theo dõi nhận xét từng món ăn, ẩn/hiển thị hoặc xóa mềm và khôi phục đánh giá.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.reviews.index') }}" class="btn btn-sm {{ !request()->boolean('trashed') ? 'btn-dark' : 'btn-outline-dark' }} rounded-pill px-3">
            Đang hoạt động
        </a>
        <a href="{{ route('admin.reviews.index', ['trashed' => 1]) }}" class="btn btn-sm {{ request()->boolean('trashed') ? 'btn-danger' : 'btn-outline-danger' }} rounded-pill px-3">
            <i class="bi bi-trash3 me-1"></i> Đã xóa mềm
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
    <form action="{{ route('admin.reviews.index') }}" method="GET" class="row g-2 align-items-center">
        @if(request()->boolean('trashed'))
            <input type="hidden" name="trashed" value="1">
        @endif
        <div class="col-md-4">
            <input type="text" name="q" class="form-control" placeholder="Tìm theo món ăn, khách hàng hoặc nội dung..." value="{{ request('q') }}">
        </div>
        <div class="col-md-2">
            <select name="rating" class="form-select">
                <option value="">Tất cả số sao</option>
                @for($star = 5; $star >= 1; $star--)
                    <option value="{{ $star }}" {{ (string) request('rating') === (string) $star ? 'selected' : '' }}>{{ $star }} sao</option>
                @endfor
            </select>
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select">
                <option value="">Tất cả trạng thái</option>
                <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Hiển thị</option>
                <option value="hidden" {{ request('status') === 'hidden' ? 'selected' : '' }}>Đang ẩn</option>
            </select>
        </div>
        <div class="col-md-2">
            <select name="reply_status" class="form-select">
                <option value="">Trạng thái phản hồi</option>
                <option value="unreplied" {{ request('reply_status') === 'unreplied' ? 'selected' : '' }}>Chưa phản hồi</option>
                <option value="replied" {{ request('reply_status') === 'replied' ? 'selected' : '' }}>Đã phản hồi</option>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-dark w-100 fw-bold">Lọc Dữ Liệu</button>
        </div>
    </form>
</div>

<!-- Reviews Table -->
<div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th class="ps-3 py-3">Món ăn</th>
                    <th class="py-3">Khách hàng</th>
                    <th class="py-3 text-center">Đánh giá</th>
                    <th class="py-3">Nội dung nhận xét</th>
                    <th class="py-3 text-center">Trạng thái</th>
                    <th class="py-3 text-end pe-3">Hành động</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reviews as $review)
                    <tr>
                        <td class="ps-3 py-3">
                            <div class="fw-bold">{{ $review->product?->name ?? 'Món đã xóa' }}</div>
                            <small class="text-muted">{{ $review->created_at?->format('d/m/Y H:i') }}</small>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $review->user?->name ?? 'Khách hàng' }}</div>
                            @if($review->is_verified_purchase)
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Đã mua món</span>
                            @endif
                        </td>
                        <td class="text-center text-warning text-nowrap">
                            @for($i = 1; $i <= 5; $i++)
                                <i class="bi {{ $i <= $review->rating ? 'bi-star-fill' : 'bi-star text-muted' }}"></i>
                            @endfor
                        </td>
                        <td style="max-width: 320px;">
                            <div class="small text-dark">{{ $review->comment }}</div>
                            @if($review->admin_reply)
                                <div class="mt-2 p-2 rounded-3 bg-success-subtle border border-success-subtle small">
                                    <span class="fw-bold text-success"><i class="bi bi-reply-fill me-1"></i>Phản hồi:</span>
                                    <span>{{ \Illuminate\Support\Str::limit($review->admin_reply, 120) }}</span>
                                </div>
                            @else
                                <span class="badge bg-warning-subtle text-dark border border-warning-subtle mt-1">Chưa phản hồi</span>
                            @endif
                            @if($review->image)
                                <a href="{{ $review->image }}" target="_blank" class="d-inline-block mt-1">
                                    <img src="{{ $review->image }}" alt="Ảnh đánh giá" class="rounded border" style="width: 48px; height: 48px; object-fit: cover;">
                                </a>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($review->trashed())
                                <span class="badge bg-danger">Đã xóa mềm</span>
                            @else
                                <form action="{{ route('admin.reviews.toggle', $review->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm badge {{ $review->status === 'approved' ? 'bg-success' : 'bg-secondary' }} border-0 py-2 px-3">
                                        {{ $review->status === 'approved' ? 'Hiển thị' : 'Đang ẩn' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                        <td class="text-end pe-3">
                            @if($review->trashed())
                                <form action="{{ route('admin.reviews.restore', $review->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-3">
                                        <i class="bi bi-arrow-counterclockwise me-1"></i> Khôi phục
                                    </button>
                                </form>
                            @else
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('admin.reviews.show', $review->id) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                        <i class="bi bi-chat-left-text me-1"></i> {{ $review->admin_reply ? 'Xem / Sửa' : 'Trả lời' }}
                                    </a>
                                    <form action="{{ route('admin.reviews.destroy', $review->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Xóa mềm đánh giá này?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Chưa có đánh giá nào phù hợp.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">
        {{ $reviews->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
