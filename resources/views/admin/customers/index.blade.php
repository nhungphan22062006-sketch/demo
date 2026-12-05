@extends('layouts.admin')

@section('title', 'Quản Lý Khách Hàng - TATA Admin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">Quản Lý Tài Khoản Khách Hàng</h3>
        <p class="text-secondary small mb-0">Thêm mới, chỉnh sửa thông tin, theo dõi chi tiêu, khóa/mở khóa hoặc xóa mềm tài khoản khách hàng.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('admin.customers.index') }}" class="btn btn-sm {{ !request()->boolean('trashed') ? 'btn-dark' : 'btn-outline-dark' }} rounded-pill px-3">
            Đang hoạt động
        </a>
        <a href="{{ route('admin.customers.index', ['trashed' => 1]) }}" class="btn btn-sm {{ request()->boolean('trashed') ? 'btn-secondary' : 'btn-outline-secondary' }} rounded-pill px-3">
            <i class="bi bi-trash3 me-1"></i> Đã xóa mềm
        </a>
        <a href="{{ route('admin.customers.create') }}" class="btn btn-danger btn-sm fw-bold rounded-pill px-4">
            <i class="bi bi-person-plus-fill me-1"></i> Thêm Khách Hàng
        </a>
    </div>
</div>

<!-- Search & Filters -->
<div class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
    <form action="{{ route('admin.customers.index') }}" method="GET" class="row g-2 align-items-center">
        @if(request()->boolean('trashed'))
            <input type="hidden" name="trashed" value="1">
        @endif
        <div class="col-md-7">
            <input type="text" name="q" class="form-control" placeholder="Tìm theo tên, email, số điện thoại..." value="{{ request('q') }}">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">Tất cả trạng thái</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Hoạt động</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Tạm ngưng</option>
                <option value="banned" {{ request('status') === 'banned' ? 'selected' : '' }}>Đã bị khóa</option>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-dark w-100 fw-bold">Tìm Kiếm</button>
        </div>
    </form>
</div>

<!-- Customer Table -->
<div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th class="ps-3 py-3">Khách hàng</th>
                    <th class="py-3">Email</th>
                    <th class="py-3">Số điện thoại</th>
                    <th class="py-3 text-center">Số đơn</th>
                    <th class="py-3 text-end">Tổng chi tiêu</th>
                    <th class="py-3 text-center">Trạng thái</th>
                    <th class="py-3 text-end pe-3">Hành động</th>
                </tr>
            </thead>
            <tbody>
                @forelse($customers as $customer)
                    <tr>
                        <td class="ps-3 py-3">
                            <div class="d-flex align-items-center gap-2">
                                @if($customer->avatar)
                                    <img src="{{ $customer->avatar }}" alt="{{ $customer->name }}" class="rounded-circle border" style="width: 36px; height: 36px; object-fit: cover;">
                                @else
                                    <div class="rounded-circle bg-light border d-flex align-items-center justify-content-center fw-bold text-secondary" style="width: 36px; height: 36px;">
                                        {{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}
                                    </div>
                                @endif
                                <span class="fw-bold">{{ $customer->name }}</span>
                            </div>
                        </td>
                        <td>{{ $customer->email }}</td>
                        <td>{{ $customer->phone ?: '-' }}</td>
                        <td class="text-center">
                            <span class="badge bg-secondary rounded-pill px-3">{{ $customer->orders_count }}</span>
                        </td>
                        <td class="text-end fw-semibold text-danger">
                            {{ number_format((float) ($customer->total_spent ?? 0)) }}đ
                        </td>
                        <td class="text-center">
                            @if($customer->trashed())
                                <span class="badge bg-dark">Đã xóa mềm</span>
                            @else
                                <span class="badge {{ $customer->status === 'active' ? 'bg-success' : ($customer->status === 'inactive' ? 'bg-warning text-dark' : 'bg-danger') }}">
                                    {{ $customer->status === 'active' ? 'Hoạt động' : ($customer->status === 'inactive' ? 'Tạm ngưng' : 'Đã khóa') }}
                                </span>
                            @endif
                        </td>
                        <td class="text-end pe-3">
                            <div class="d-inline-flex gap-1 flex-wrap justify-content-end">
                                @if($customer->trashed())
                                    <form action="{{ route('admin.customers.restore', $customer->id) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-3">
                                            <i class="bi bi-arrow-counterclockwise"></i> Khôi phục
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ route('admin.customers.show', $customer->id) }}" class="btn btn-sm btn-outline-primary rounded-pill px-2" title="Chi tiết">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('admin.customers.edit', $customer->id) }}" class="btn btn-sm btn-outline-secondary rounded-pill px-2" title="Chỉnh sửa">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('admin.customers.toggle', $customer->id) }}" method="POST" onsubmit="return confirm('Bạn có chắc muốn đổi trạng thái tài khoản này?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm {{ $customer->status === 'active' ? 'btn-outline-warning' : 'btn-outline-success' }} rounded-pill px-2">
                                            {{ $customer->status === 'active' ? 'Khóa' : 'Mở' }}
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.customers.destroy', $customer->id) }}" method="POST" onsubmit="return confirm('Xóa mềm tài khoản khách hàng này?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2" title="Xóa mềm">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Không tìm thấy khách hàng nào.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">
        {{ $customers->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
