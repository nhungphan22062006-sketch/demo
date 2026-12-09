@extends('layouts.admin')

@section('title', 'Quản Lý Feedback Đơn Hàng - TATA Admin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold text-dark mb-1">Quản Lý Feedback Đơn Hàng</h3>
        <p class="text-secondary small mb-0">Theo dõi phản hồi sau khi giao nhận đơn hàng và gửi trả lời tới khách hàng.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.order_feedbacks.index') }}" class="btn btn-sm {{ !request()->boolean('trashed') ? 'btn-dark' : 'btn-outline-dark' }} rounded-pill px-3">
            Đang hoạt động
        </a>
        <a href="{{ route('admin.order_feedbacks.index', ['trashed' => 1]) }}" class="btn btn-sm {{ request()->boolean('trashed') ? 'btn-danger' : 'btn-outline-danger' }} rounded-pill px-3">
            <i class="bi bi-trash3 me-1"></i> Đã xóa mềm
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
    <form action="{{ route('admin.order_feedbacks.index') }}" method="GET" class="row g-2 align-items-center">
        @if(request()->boolean('trashed'))
            <input type="hidden" name="trashed" value="1">
        @endif
        <div class="col-md-4">
            <input type="text" name="q" class="form-control" placeholder="Tìm mã đơn, khách hàng hoặc nội dung..." value="{{ request('q') }}">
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
                <option value="">Trạng thái</option>
                <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Hiển thị</option>
                <option value="hidden" {{ request('status') === 'hidden' ? 'selected' : '' }}>Đang ẩn</option>
            </select>
        </div>
        <div class="col-md-2">
            <select name="reply_status" class="form-select">
                <option value="">Phản hồi Admin</option>
                <option value="unreplied" {{ request('reply_status') === 'unreplied' ? 'selected' : '' }}>Chưa phản hồi</option>
                <option value="replied" {{ request('reply_status') === 'replied' ? 'selected' : '' }}>Đã phản hồi</option>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-dark w-100 fw-bold">Lọc Dữ Liệu</button>
        </div>
    </form>
</div>

<!-- Feedbacks Table -->
<div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th class="ps-3 py-3">Mã đơn hàng</th>
                    <th class="py-3">Khách hàng</th>
                    <th class="py-3 text-center">Đánh giá</th>
                    <th class="py-3">Nội dung &amp; Phản hồi</th>
                    <th class="py-3 text-center">Trạng thái</th>
                    <th class="py-3 text-end pe-3">Hành động</th>
                </tr>
            </thead>
            <tbody>
                @forelse($feedbacks as $feedback)
                    <tr>
                        <td class="ps-3 py-3">
                            <div class="fw-bold text-danger">{{ $feedback->order?->order_code ?? 'Đơn đã xóa' }}</div>
                            <small class="text-muted">{{ $feedback->created_at?->format('d/m/Y H:i') }}</small>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $feedback->user?->name ?? 'Khách hàng' }}</div>
                            <small class="text-muted">{{ $feedback->user?->email }}</small>
                        </td>
                        <td class="text-center text-warning text-nowrap">
                            @for($i = 1; $i <= 5; $i++)
                                <i class="bi {{ $i <= $feedback->rating ? 'bi-star-fill' : 'bi-star text-muted' }}"></i>
                            @endfor
                        </td>
                        <td style="max-width: 340px;">
                            <div class="small text-dark">{{ $feedback->comment }}</div>
                            @if($feedback->admin_reply)
                                <div class="mt-2 p-2 rounded-3 bg-success-subtle border border-success-subtle small">
                                    <span class="fw-bold text-success"><i class="bi bi-reply-fill me-1"></i>Phản hồi:</span>
                                    <span>{{ \Illuminate\Support\Str::limit($feedback->admin_reply, 120) }}</span>
                                </div>
                            @else
                                <span class="badge bg-warning-subtle text-dark border border-warning-subtle mt-1">Chưa phản hồi</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($feedback->trashed())
                                <span class="badge bg-danger">Đã xóa mềm</span>
                            @else
                                <form action="{{ route('admin.order_feedbacks.toggle', $feedback->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm badge {{ $feedback->status === 'approved' ? 'bg-success' : 'bg-secondary' }} border-0 py-2 px-3">
                                        {{ $feedback->status === 'approved' ? 'Hiển thị' : 'Đang ẩn' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                        <td class="text-end pe-3">
                            @if($feedback->trashed())
                                <form action="{{ route('admin.order_feedbacks.restore', $feedback->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-3">
                                        <i class="bi bi-arrow-counterclockwise me-1"></i> Khôi phục
                                    </button>
                                </form>
                            @else
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('admin.order_feedbacks.show', $feedback->id) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                        <i class="bi bi-chat-left-text me-1"></i> {{ $feedback->admin_reply ? 'Xem / Sửa' : 'Trả lời' }}
                                    </a>
                                    <form action="{{ route('admin.order_feedbacks.destroy', $feedback->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Xóa mềm feedback đơn hàng này?')">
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
                        <td colspan="6" class="text-center text-muted py-4">Chưa có feedback đơn hàng nào phù hợp.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">
        {{ $feedbacks->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
