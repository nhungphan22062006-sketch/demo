@extends('layouts.admin')

@section('title', 'Quản Lý Liên Hệ & Phản Hồi - TATA Admin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">Liên Hệ &amp; Ý Kiến Khách Hàng</h3>
        <p class="text-secondary small mb-0">Tiếp nhận và theo dõi phản hồi gửi từ trang Cửa hàng &amp; Liên hệ.</p>
    </div>
    @if($unreadCount > 0)
        <span class="badge bg-danger fs-6 rounded-pill px-3 py-2">{{ $unreadCount }} tin chưa đọc</span>
    @endif
</div>

<div class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
    <form action="{{ route('admin.contacts.index') }}" method="GET" class="row g-2 align-items-center">
        <div class="col-md-7">
            <input type="text" name="q" class="form-control" placeholder="Tìm theo tên, email, SĐT, chủ đề..." value="{{ request('q') }}">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">Tất cả trạng thái</option>
                <option value="unread" {{ request('status') === 'unread' ? 'selected' : '' }}>Chưa đọc</option>
                <option value="read" {{ request('status') === 'read' ? 'selected' : '' }}>Đã đọc</option>
                <option value="replied" {{ request('status') === 'replied' ? 'selected' : '' }}>Đã phản hồi</option>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-dark w-100 fw-bold">Lọc Tin Nhắn</button>
        </div>
    </form>
</div>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th class="ps-3 py-3">Người gửi</th>
                    <th class="py-3">Chủ đề &amp; Nội dung</th>
                    <th class="py-3">Thời gian gửi</th>
                    <th class="py-3 text-center">Trạng thái</th>
                    <th class="py-3 text-end pe-3">Hành động</th>
                </tr>
            </thead>
            <tbody>
                @forelse($contacts as $contact)
                    <tr class="{{ $contact->status === 'unread' ? 'table-warning bg-opacity-25' : '' }}">
                        <td class="ps-3 py-3">
                            <div class="fw-bold">{{ $contact->name }}</div>
                            <div class="small text-muted">{{ $contact->email }}</div>
                            @if($contact->phone)
                                <small class="text-danger fw-semibold">{{ $contact->phone }}</small>
                            @endif
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $contact->subject ?: '(Không có chủ đề)' }}</div>
                            <div class="small text-muted text-truncate" style="max-width: 320px;">{{ $contact->message }}</div>
                        </td>
                        <td class="small text-muted">
                            {{ $contact->created_at->format('d/m/Y H:i') }}
                        </td>
                        <td class="text-center">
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
                            <span class="badge {{ $badgeClass }} px-3 py-2">{{ $statusLabel }}</span>
                        </td>
                        <td class="text-end pe-3">
                            <div class="d-inline-flex gap-2">
                                <a href="{{ route('admin.contacts.show', $contact->id) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                    <i class="bi bi-eye"></i> Xem
                                </a>
                                <form action="{{ route('admin.contacts.destroy', $contact->id) }}" method="POST" onsubmit="return confirm('Bạn có chắc muốn xóa tin nhắn liên hệ này?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">Chưa có tin nhắn liên hệ nào.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">
        {{ $contacts->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
