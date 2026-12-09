@extends('layouts.admin')

@section('title', 'Quản Lý Banner - TATA Admin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">Quản Lý Banner Quảng Cáo</h3>
        <p class="text-secondary small mb-0">Thiết lập các banner trình chiếu trên trang chủ website TATA.</p>
    </div>
    <a href="{{ route('admin.banners.create') }}" class="btn btn-danger fw-bold rounded-pill px-4">
        <i class="bi bi-plus-circle me-1"></i> Thêm Banner
    </a>
</div>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th class="ps-3 py-3">Hình ảnh</th>
                    <th class="py-3">Tiêu đề &amp; Liên kết</th>
                    <th class="py-3">Thời gian hiển thị</th>
                    <th class="py-3 text-center">Thứ tự</th>
                    <th class="py-3 text-center">Trạng thái</th>
                    <th class="py-3 text-end pe-3">Hành động</th>
                </tr>
            </thead>
            <tbody>
                @forelse($banners as $banner)
                    <tr>
                        <td class="ps-3 py-3">
                            <img src="{{ $banner->image }}" alt="{{ $banner->title }}" class="rounded-3 border" style="width: 120px; height: 56px; object-fit: cover;">
                        </td>
                        <td>
                            <div class="fw-bold">{{ $banner->title }}</div>
                            <small class="text-muted font-monospace">{{ $banner->link ?: 'Không có link' }}</small>
                        </td>
                        <td class="small text-muted">
                            <div>Từ: {{ $banner->start_at ? $banner->start_at->format('d/m/Y H:i') : 'Luôn bật' }}</div>
                            <div>Đến: {{ $banner->end_at ? $banner->end_at->format('d/m/Y H:i') : 'Không giới hạn' }}</div>
                        </td>
                        <td class="text-center fw-semibold">{{ $banner->sort_order }}</td>
                        <td class="text-center">
                            <form action="{{ route('admin.banners.toggle', $banner->id) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm badge {{ $banner->status === 'active' ? 'bg-success' : 'bg-secondary' }} border-0 py-2 px-3">
                                    {{ $banner->status === 'active' ? 'Đang bật' : 'Đang tắt' }}
                                </button>
                            </form>
                        </td>
                        <td class="text-end pe-3">
                            <div class="d-inline-flex gap-2">
                                <a href="{{ route('admin.banners.edit', $banner->id) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="{{ route('admin.banners.destroy', $banner->id) }}" method="POST" onsubmit="return confirm('Bạn có chắc muốn xóa banner này?')">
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
                        <td colspan="6" class="text-center text-muted py-4">Chưa có banner nào.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">
        {{ $banners->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
