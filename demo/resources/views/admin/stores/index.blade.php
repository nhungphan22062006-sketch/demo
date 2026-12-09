@extends('layouts.admin')

@section('title', 'Quản Lý Cửa Hàng - TATA Admin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">Hệ Thống Cửa Hàng / Chi Nhánh</h3>
        <p class="text-secondary small mb-0">Quản lý danh sách chi nhánh hiển thị trên trang Cửa hàng &amp; Liên hệ.</p>
    </div>
    <a href="{{ route('admin.stores.create') }}" class="btn btn-danger fw-bold rounded-pill px-4">
        <i class="bi bi-plus-circle me-1"></i> Thêm Chi Nhánh
    </a>
</div>

<div class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
    <form action="{{ route('admin.stores.index') }}" method="GET" class="row g-2 align-items-center">
        <div class="col-md-7">
            <input type="text" name="q" class="form-control" placeholder="Tìm theo tên chi nhánh, địa chỉ, SĐT..." value="{{ request('q') }}">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">Tất cả trạng thái</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Đang mở cửa</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Tạm đóng</option>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-dark w-100 fw-bold">Lọc</button>
        </div>
    </form>
</div>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th class="ps-3 py-3">Tên chi nhánh</th>
                    <th class="py-3">Địa chỉ</th>
                    <th class="py-3">Hotline &amp; Giờ mở cửa</th>
                    <th class="py-3 text-center">Trạng thái</th>
                    <th class="py-3 text-end pe-3">Hành động</th>
                </tr>
            </thead>
            <tbody>
                @forelse($stores as $store)
                    <tr>
                        <td class="ps-3 py-3 fw-bold">{{ $store->name }}</td>
                        <td class="small text-secondary">{{ $store->address }}</td>
                        <td class="small">
                            <div class="fw-semibold text-danger">{{ $store->phone }}</div>
                            <span class="text-muted">{{ $store->opening_hours ?: 'Chưa cập nhật' }}</span>
                        </td>
                        <td class="text-center">
                            <form action="{{ route('admin.stores.toggle', $store->id) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm badge {{ $store->status === 'active' ? 'bg-success' : 'bg-secondary' }} border-0 py-2 px-3">
                                    {{ $store->status === 'active' ? 'Đang mở cửa' : 'Tạm đóng' }}
                                </button>
                            </form>
                        </td>
                        <td class="text-end pe-3">
                            <div class="d-inline-flex gap-2">
                                <a href="{{ route('admin.stores.edit', $store->id) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="{{ route('admin.stores.destroy', $store->id) }}" method="POST" onsubmit="return confirm('Bạn có chắc muốn xóa chi nhánh này?')">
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
                        <td colspan="5" class="text-center text-muted py-4">Chưa có chi nhánh nào.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">
        {{ $stores->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
