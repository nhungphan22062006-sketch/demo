@extends('layouts.admin')

@section('title', 'Chi Tiết Liên Hệ - TATA Admin')

@section('content')
<div class="mb-4">
    <a href="{{ route('admin.contacts.index') }}" class="small text-secondary text-decoration-none">
        <i class="bi bi-arrow-left"></i> Quay lại danh sách liên hệ
    </a>
    <h3 class="fw-bold text-dark mt-1 mb-0">Chi Tiết Tin Nhắn Liên Hệ</h3>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
                <div>
                    <h5 class="fw-bold text-dark mb-1">{{ $contact->subject ?: '(Không có chủ đề)' }}</h5>
                    <small class="text-muted">Gửi lúc: {{ $contact->created_at->format('d/m/Y H:i:s') }}</small>
                </div>
                @php
                    $badgeClass = match($contact->status) {
                        'unread' => 'bg-danger',
                        'read' => 'bg-info text-dark',
                        'replied' => 'bg-success',
                        default => 'bg-secondary',
                    };
                    $statusLabel = match($contact->status) {
                        'unread' => 'Chưa đọc',
                        'read' => 'Đã đọc',
                        'replied' => 'Đã phản hồi',
                        default => $contact->status,
                    };
                @endphp
                <span class="badge {{ $badgeClass }} fs-6 px-3 py-2">{{ $statusLabel }}</span>
            </div>

            <div class="bg-light rounded-3 p-4 mb-4" style="white-space: pre-line;">{{ $contact->message }}</div>

            <form action="{{ route('admin.contacts.update_status', $contact->id) }}" method="POST" class="d-flex flex-wrap gap-2 align-items-center justify-content-between border-top pt-3">
                @csrf
                @method('PATCH')
                <div class="d-flex align-items-center gap-2">
                    <label class="fw-semibold small mb-0">Cập nhật trạng thái:</label>
                    <select name="status" class="form-select form-select-sm" style="width: auto;">
                        <option value="unread" {{ $contact->status === 'unread' ? 'selected' : '' }}>Chưa đọc</option>
                        <option value="read" {{ $contact->status === 'read' ? 'selected' : '' }}>Đã đọc</option>
                        <option value="replied" {{ $contact->status === 'replied' ? 'selected' : '' }}>Đã phản hồi</option>
                    </select>
                    <button type="submit" class="btn btn-sm btn-danger rounded-pill px-3 fw-bold">Lưu Trạng Thái</button>
                </div>

                @if($contact->email)
                    <a href="mailto:{{ $contact->email }}?subject=Re: {{ urlencode($contact->subject ?: 'Phản hồi từ TATA Fast Food') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                        <i class="bi bi-envelope me-1"></i> Trả lời qua Email
                    </a>
                @endif
            </form>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Thông Tin Người Gửi</h6>
            <div class="mb-2 small">
                <span class="text-muted d-block">Họ và tên:</span>
                <strong class="fs-6">{{ $contact->name }}</strong>
            </div>
            <div class="mb-2 small">
                <span class="text-muted d-block">Email:</span>
                <a href="mailto:{{ $contact->email }}" class="text-decoration-none fw-semibold">{{ $contact->email }}</a>
            </div>
            <div class="mb-2 small">
                <span class="text-muted d-block">Số điện thoại:</span>
                <span class="fw-bold text-danger">{{ $contact->phone ?: 'Không cung cấp' }}</span>
            </div>
        </div>
    </div>
</div>
@endsection
