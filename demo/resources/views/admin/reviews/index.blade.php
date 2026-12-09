@extends('layouts.admin')

@section('title', 'Quản Lý Đánh Giá Khách Hàng - TATA Admin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold text-dark mb-1">Quản Lý Đánh Giá &amp; Feedback Khách Hàng</h3>
        <p class="text-secondary small mb-0">Theo dõi đánh giá món ăn và feedback đơn hàng sau giao, trả lời khách hàng, ẩn/hiển thị hoặc xóa mềm.</p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        @if($unrepliedCount > 0)
            <a href="{{ route('admin.reviews.index', ['reply_status' => 'unreplied']) }}" class="btn btn-sm btn-warning text-dark fw-semibold rounded-pill px-3">
                <i class="bi bi-chat-left-dots me-1"></i> Chờ trả lời ({{ $unrepliedCount }})
            </a>
        @endif
        <a href="{{ route('admin.reviews.index', array_filter(['type' => $type !== 'all' ? $type : null])) }}" class="btn btn-sm {{ !request()->boolean('trashed') ? 'btn-dark' : 'btn-outline-dark' }} rounded-pill px-3">
            Đang hoạt động
        </a>
        <a href="{{ route('admin.reviews.index', array_filter(['trashed' => 1, 'type' => $type !== 'all' ? $type : null])) }}" class="btn btn-sm {{ request()->boolean('trashed') ? 'btn-danger' : 'btn-outline-danger' }} rounded-pill px-3">
            <i class="bi bi-trash3 me-1"></i> Đã xóa mềm
        </a>
    </div>
</div>

<!-- Type Switch Pills -->
<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('admin.reviews.index', array_filter(['q' => request('q'), 'rating' => request('rating'), 'status' => request('status'), 'reply_status' => request('reply_status'), 'trashed' => request()->boolean('trashed') ? 1 : null])) }}"
       class="btn btn-sm rounded-pill px-3 {{ $type === 'all' ? 'btn-danger fw-semibold' : 'btn-outline-secondary bg-white' }}">
        Tất cả ({{ $productReviewsCount + $orderFeedbacksCount }})
    </a>
    <a href="{{ route('admin.reviews.index', array_filter(['type' => 'feedback', 'q' => request('q'), 'rating' => request('rating'), 'status' => request('status'), 'reply_status' => request('reply_status'), 'trashed' => request()->boolean('trashed') ? 1 : null])) }}"
       class="btn btn-sm rounded-pill px-3 {{ $type === 'feedback' ? 'btn-danger fw-semibold' : 'btn-outline-secondary bg-white' }}">
        <i class="bi bi-receipt-cutoff me-1"></i> Feedback đơn hàng ({{ $orderFeedbacksCount }})
    </a>
    <a href="{{ route('admin.reviews.index', array_filter(['type' => 'review', 'q' => request('q'), 'rating' => request('rating'), 'status' => request('status'), 'reply_status' => request('reply_status'), 'trashed' => request()->boolean('trashed') ? 1 : null])) }}"
       class="btn btn-sm rounded-pill px-3 {{ $type === 'review' ? 'btn-danger fw-semibold' : 'btn-outline-secondary bg-white' }}">
        <i class="bi bi-box-seam me-1"></i> Đánh giá món ăn ({{ $productReviewsCount }})
    </a>
</div>

<!-- Filters -->
<div class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
    <form action="{{ route('admin.reviews.index') }}" method="GET" class="row g-2 align-items-center">
        @if(request()->boolean('trashed'))
            <input type="hidden" name="trashed" value="1">
        @endif
        @if($type !== 'all')
            <input type="hidden" name="type" value="{{ $type }}">
        @endif
        <div class="col-12 col-md-4">
            <input type="text" name="q" class="form-control" placeholder="Tìm món ăn, mã đơn, khách hàng, nội dung..." value="{{ request('q') }}">
        </div>
        <div class="col-6 col-md-2">
            <select name="rating" class="form-select">
                <option value="">Tất cả sao</option>
                @for($star = 5; $star >= 1; $star--)
                    <option value="{{ $star }}" {{ (string) request('rating') === (string) $star ? 'selected' : '' }}>{{ $star }} sao</option>
                @endfor
            </select>
        </div>
        <div class="col-6 col-md-2">
            <select name="status" class="form-select">
                <option value="">Trạng thái</option>
                <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Hiển thị</option>
                <option value="hidden" {{ request('status') === 'hidden' ? 'selected' : '' }}>Đang ẩn</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <select name="reply_status" class="form-select">
                <option value="">Phản hồi</option>
                <option value="unreplied" {{ request('reply_status') === 'unreplied' ? 'selected' : '' }}>Chưa trả lời</option>
                <option value="replied" {{ request('reply_status') === 'replied' ? 'selected' : '' }}>Đã trả lời</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <button type="submit" class="btn btn-dark w-100 fw-bold">Lọc Dữ Liệu</button>
        </div>
    </form>
</div>

<!-- Desktop Table -->
<div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white d-none d-lg-block">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th class="ps-3 py-3">Loại &amp; Đối tượng</th>
                    <th class="py-3">Khách hàng</th>
                    <th class="py-3 text-center">Đánh giá</th>
                    <th class="py-3">Nội dung &amp; Phản hồi của Admin</th>
                    <th class="py-3 text-center">Trạng thái</th>
                    <th class="py-3 text-end pe-3">Hành động</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reviews as $item)
                    @php
                        $isFeedback = $item instanceof \App\Models\OrderFeedback;
                        $collapseId = ($isFeedback ? 'fbReply_' : 'revReply_') . $item->id;
                        $replyRoute = $isFeedback
                            ? route('admin.reviews.feedback.reply', $item->id)
                            : route('admin.reviews.reply', $item->id);
                        $toggleRoute = $isFeedback
                            ? route('admin.reviews.feedback.toggle', $item->id)
                            : route('admin.reviews.toggle', $item->id);
                        $destroyRoute = $isFeedback
                            ? route('admin.reviews.feedback.destroy', $item->id)
                            : route('admin.reviews.destroy', $item->id);
                        $restoreRoute = $isFeedback
                            ? route('admin.reviews.feedback.restore', $item->id)
                            : route('admin.reviews.restore', $item->id);
                    @endphp
                    <tr>
                        <td class="ps-3 py-3" style="min-width: 190px;">
                            @if($isFeedback)
                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle mb-1">
                                    <i class="bi bi-receipt-cutoff me-1"></i> Feedback đơn hàng
                                </span>
                                <div class="fw-bold">
                                    @if($item->order)
                                        <a href="{{ route('admin.orders.show', $item->order_id) }}" class="text-danger text-decoration-none">
                                            {{ $item->order->order_code }}
                                        </a>
                                    @else
                                        Đơn #{{ $item->order_id }}
                                    @endif
                                </div>
                            @else
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle mb-1">
                                    <i class="bi bi-box-seam me-1"></i> Đánh giá món ăn
                                </span>
                                <div class="fw-bold">{{ $item->product?->name ?? 'Món đã xóa' }}</div>
                            @endif
                            <small class="text-muted">{{ $item->created_at?->format('d/m/Y H:i') }}</small>
                        </td>
                        <td style="min-width: 150px;">
                            <div class="fw-semibold">{{ $item->user?->name ?? 'Khách hàng' }}</div>
                            @if(!$isFeedback && $item->is_verified_purchase)
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Đã mua món</span>
                            @elseif($isFeedback)
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Đơn hoàn tất</span>
                            @endif
                        </td>
                        <td class="text-center text-warning text-nowrap">
                            @for($i = 1; $i <= 5; $i++)
                                <i class="bi {{ $i <= $item->rating ? 'bi-star-fill' : 'bi-star text-muted' }}"></i>
                            @endfor
                        </td>
                        <td style="min-width: 320px; max-width: 440px;">
                            <div class="small text-dark">{{ $item->comment }}</div>

                            @if($isFeedback && $item->media_path)
                                <div class="mt-2">
                                    @if($item->media_type === 'video')
                                        <video controls playsinline class="rounded-3 border bg-dark" style="max-width: 220px; max-height: 140px;">
                                            <source src="{{ $item->media_path }}">
                                        </video>
                                    @else
                                        <a href="{{ $item->media_path }}" target="_blank" class="d-inline-block">
                                            <img src="{{ $item->media_path }}" alt="Ảnh feedback" class="rounded border" style="width: 56px; height: 56px; object-fit: cover;">
                                        </a>
                                    @endif
                                </div>
                            @elseif(!$isFeedback && $item->image)
                                <a href="{{ $item->image }}" target="_blank" class="d-inline-block mt-2">
                                    <img src="{{ $item->image }}" alt="Ảnh đánh giá" class="rounded border" style="width: 56px; height: 56px; object-fit: cover;">
                                </a>
                            @endif

                            @if($item->admin_reply)
                                <div class="mt-2 p-2 rounded-3 bg-light border-start border-3 border-danger small">
                                    <div class="fw-bold text-danger mb-1">
                                        <i class="bi bi-reply-fill me-1"></i> Phản hồi của Admin
                                        @if($item->replier)
                                            <span class="text-muted fw-normal">({{ $item->replier->name }})</span>
                                        @endif
                                        @if($item->replied_at)
                                            <span class="text-muted fw-normal">· {{ $item->replied_at->format('d/m/Y H:i') }}</span>
                                        @endif
                                    </div>
                                    <div class="text-dark">{{ $item->admin_reply }}</div>
                                </div>
                            @endif

                            @if(!$item->trashed())
                                <div class="mt-2">
                                    <button type="button"
                                            class="btn btn-sm {{ $item->admin_reply ? 'btn-outline-secondary' : 'btn-outline-danger' }} rounded-pill px-3"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#{{ $collapseId }}">
                                        <i class="bi bi-reply me-1"></i> {{ $item->admin_reply ? 'Sửa trả lời' : 'Trả lời khách' }}
                                    </button>
                                </div>
                                <div class="collapse mt-2" id="{{ $collapseId }}">
                                    <form action="{{ $replyRoute }}" method="POST" class="p-2 bg-light rounded-3 border">
                                        @csrf
                                        @method('PATCH')
                                        <textarea name="admin_reply" rows="2" class="form-control form-control-sm mb-2" placeholder="Nhập nội dung phản hồi gửi tới khách hàng..." required>{{ $item->admin_reply }}</textarea>
                                        <div class="d-flex justify-content-end gap-2">
                                            <button type="button" class="btn btn-sm btn-light border rounded-pill px-3" data-bs-toggle="collapse" data-bs-target="#{{ $collapseId }}">Đóng</button>
                                            <button type="submit" class="btn btn-sm btn-danger rounded-pill px-3 fw-semibold">
                                                <i class="bi bi-send-fill me-1"></i> Gửi trả lời
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($item->trashed())
                                <span class="badge bg-danger">Đã xóa mềm</span>
                            @else
                                <form action="{{ $toggleRoute }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm badge {{ $item->status === 'approved' ? 'bg-success' : 'bg-secondary' }} border-0 py-2 px-3">
                                        {{ $item->status === 'approved' ? 'Hiển thị' : 'Đang ẩn' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                        <td class="text-end pe-3 text-nowrap">
                            @if($item->trashed())
                                <form action="{{ $restoreRoute }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-3">
                                        <i class="bi bi-arrow-counterclockwise me-1"></i> Khôi phục
                                    </button>
                                </form>
                            @else
                                <form action="{{ $destroyRoute }}" method="POST" class="d-inline" onsubmit="return confirm('Xóa mềm mục đánh giá này?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3" title="Xóa mềm">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Chưa có đánh giá hoặc feedback nào phù hợp.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">
        {{ $reviews->links('pagination::bootstrap-5') }}
    </div>
</div>

<!-- Mobile / Tablet Card List -->
<div class="d-lg-none">
    @forelse($reviews as $item)
        @php
            $isFeedback = $item instanceof \App\Models\OrderFeedback;
            $mobileCollapseId = ($isFeedback ? 'fbReplyMob_' : 'revReplyMob_') . $item->id;
            $replyRoute = $isFeedback
                ? route('admin.reviews.feedback.reply', $item->id)
                : route('admin.reviews.reply', $item->id);
            $toggleRoute = $isFeedback
                ? route('admin.reviews.feedback.toggle', $item->id)
                : route('admin.reviews.toggle', $item->id);
            $destroyRoute = $isFeedback
                ? route('admin.reviews.feedback.destroy', $item->id)
                : route('admin.reviews.destroy', $item->id);
            $restoreRoute = $isFeedback
                ? route('admin.reviews.feedback.restore', $item->id)
                : route('admin.reviews.restore', $item->id);
        @endphp
        <div class="card border-0 shadow-sm rounded-4 p-3 mb-3 bg-white">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <div>
                    @if($isFeedback)
                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle mb-1">Feedback đơn hàng</span>
                        <div class="fw-bold">
                            @if($item->order)
                                <a href="{{ route('admin.orders.show', $item->order_id) }}" class="text-danger text-decoration-none">{{ $item->order->order_code }}</a>
                            @else
                                Đơn #{{ $item->order_id }}
                            @endif
                        </div>
                    @else
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle mb-1">Đánh giá món ăn</span>
                        <div class="fw-bold">{{ $item->product?->name ?? 'Món đã xóa' }}</div>
                    @endif
                    <div class="small text-muted">{{ $item->user?->name ?? 'Khách hàng' }} · {{ $item->created_at?->format('d/m/Y H:i') }}</div>
                </div>
                <div class="text-warning text-nowrap">
                    @for($i = 1; $i <= 5; $i++)
                        <i class="bi {{ $i <= $item->rating ? 'bi-star-fill' : 'bi-star text-muted' }}"></i>
                    @endfor
                </div>
            </div>

            <p class="small text-dark mb-2">{{ $item->comment }}</p>

            @if($isFeedback && $item->media_path)
                <div class="mb-2">
                    @if($item->media_type === 'video')
                        <video controls playsinline class="rounded-3 border bg-dark w-100" style="max-height: 200px;">
                            <source src="{{ $item->media_path }}">
                        </video>
                    @else
                        <a href="{{ $item->media_path }}" target="_blank">
                            <img src="{{ $item->media_path }}" alt="Ảnh feedback" class="rounded border" style="width: 72px; height: 72px; object-fit: cover;">
                        </a>
                    @endif
                </div>
            @elseif(!$isFeedback && $item->image)
                <div class="mb-2">
                    <a href="{{ $item->image }}" target="_blank">
                        <img src="{{ $item->image }}" alt="Ảnh đánh giá" class="rounded border" style="width: 72px; height: 72px; object-fit: cover;">
                    </a>
                </div>
            @endif

            @if($item->admin_reply)
                <div class="p-2 rounded-3 bg-light border-start border-3 border-danger small mb-2">
                    <div class="fw-bold text-danger mb-1">
                        <i class="bi bi-reply-fill me-1"></i> Phản hồi của Admin
                        @if($item->replied_at)
                            <span class="text-muted fw-normal">· {{ $item->replied_at->format('d/m/Y H:i') }}</span>
                        @endif
                    </div>
                    <div>{{ $item->admin_reply }}</div>
                </div>
            @endif

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
                <div class="d-flex flex-wrap gap-2">
                    @if($item->trashed())
                        <span class="badge bg-danger py-2 px-3">Đã xóa mềm</span>
                    @else
                        <form action="{{ $toggleRoute }}" method="POST" class="d-inline">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-sm badge {{ $item->status === 'approved' ? 'bg-success' : 'bg-secondary' }} border-0 py-2 px-3">
                                {{ $item->status === 'approved' ? 'Hiển thị' : 'Đang ẩn' }}
                            </button>
                        </form>
                        <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" data-bs-toggle="collapse" data-bs-target="#{{ $mobileCollapseId }}">
                            <i class="bi bi-reply me-1"></i> {{ $item->admin_reply ? 'Sửa trả lời' : 'Trả lời' }}
                        </button>
                    @endif
                </div>
                <div>
                    @if($item->trashed())
                        <form action="{{ $restoreRoute }}" method="POST" class="d-inline">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-3">Khôi phục</button>
                        </form>
                    @else
                        <form action="{{ $destroyRoute }}" method="POST" class="d-inline" onsubmit="return confirm('Xóa mềm mục đánh giá này?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3"><i class="bi bi-trash"></i></button>
                        </form>
                    @endif
                </div>
            </div>

            @if(!$item->trashed())
                <div class="collapse mt-2" id="{{ $mobileCollapseId }}">
                    <form action="{{ $replyRoute }}" method="POST" class="p-2 bg-light rounded-3 border">
                        @csrf
                        @method('PATCH')
                        <textarea name="admin_reply" rows="2" class="form-control form-control-sm mb-2" placeholder="Nhập nội dung phản hồi..." required>{{ $item->admin_reply }}</textarea>
                        <button type="submit" class="btn btn-sm btn-danger rounded-pill w-100 fw-semibold">
                            <i class="bi bi-send-fill me-1"></i> Gửi trả lời
                        </button>
                    </form>
                </div>
            @endif
        </div>
    @empty
        <div class="card border-0 shadow-sm rounded-4 p-4 text-center text-muted bg-white">
            Chưa có đánh giá hoặc feedback nào phù hợp.
        </div>
    @endforelse

    <div class="mt-3">
        {{ $reviews->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
