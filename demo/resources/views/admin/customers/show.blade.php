@extends('layouts.admin')

@section('title', 'Chi Tiết Khách Hàng - TATA Admin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <a href="{{ route('admin.customers.index') }}" class="small text-secondary text-decoration-none">
            <i class="bi bi-arrow-left"></i> Quay lại danh sách khách hàng
        </a>
        <h3 class="fw-bold text-dark mt-1 mb-0">Hồ Sơ Khách Hàng: {{ $customer->name }}</h3>
    </div>
    <a href="{{ route('admin.customers.edit', $customer->id) }}" class="btn btn-outline-primary btn-sm rounded-pill px-3">
        <i class="bi bi-pencil me-1"></i> Sửa Thông Tin
    </a>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white text-center">
            @if($customer->avatar)
                <img src="{{ $customer->avatar }}" alt="{{ $customer->name }}" class="rounded-circle mx-auto mb-3 border" style="width: 88px; height: 88px; object-fit: cover;">
            @else
                <i class="bi bi-person-circle fs-1 text-secondary mb-2"></i>
            @endif
            <h5 class="fw-bold mb-1">{{ $customer->name }}</h5>
            <p class="text-muted small mb-3">{{ $customer->email }}</p>

            <div class="text-start small border-top pt-3">
                <div class="mb-2"><span class="text-muted">Số điện thoại:</span> <strong>{{ $customer->phone ?: 'Chưa cập nhật' }}</strong></div>
                <div class="mb-2"><span class="text-muted">Ngày đăng ký:</span> {{ $customer->created_at->format('d/m/Y') }}</div>
                <div class="mb-2">
                    <span class="text-muted">Trạng thái:</span>
                    <span class="badge {{ $customer->status === 'active' ? 'bg-success' : 'bg-danger' }}">
                        {{ $customer->status === 'active' ? 'Hoạt động' : 'Bị khóa' }}
                    </span>
                </div>
                <div class="mb-2"><span class="text-muted">Tổng chi tiêu hoàn tất:</span> <strong class="text-danger fs-6">{{ number_format($totalSpent) }}đ</strong></div>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h5 class="fw-bold text-dark mb-3">Lịch Sử Đặt Hàng ({{ $customer->orders->count() }} đơn)</h5>

            <div class="table-responsive">
                <table class="table align-middle">
                    <thead class="table-light small">
                        <tr>
                            <th>Mã đơn</th>
                            <th>Ngày đặt</th>
                            <th class="text-end">Tổng tiền</th>
                            <th class="text-center">Trạng thái</th>
                            <th class="text-end">Chi tiết</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($customer->orders as $ord)
                            <tr>
                                <td class="fw-bold text-danger">{{ $ord->order_code }}</td>
                                <td class="small text-muted">{{ $ord->created_at->format('d/m/Y H:i') }}</td>
                                <td class="text-end fw-bold">{{ number_format($ord->total_amount) }}đ</td>
                                <td class="text-center">
                                    <span class="badge bg-secondary">{{ $ord->order_status }}</span>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('admin.orders.show', $ord->id) }}" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                        Xem
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">Khách hàng chưa có đơn hàng nào.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
