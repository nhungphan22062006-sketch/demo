@extends('layouts.admin')

@section('title', 'Quản Lý Đơn Hàng - TATA Admin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">Quản Lý Đơn Hàng</h3>
        <p class="text-secondary small mb-0">Tiếp nhận, xử lý, xác nhận và cập nhật trạng thái đơn hàng theo quy trình.</p>
    </div>
</div>

<!-- Filters -->
<div class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
    <form action="{{ route('admin.orders.index') }}" method="GET" class="row g-2 align-items-center">
        <div class="col-md-3">
            <input type="text" name="q" class="form-control" placeholder="Mã đơn / SĐT / Tên..." value="{{ request('q') }}">
        </div>
        <div class="col-md-3">
            <select name="order_status" class="form-select">
                <option value="">Tất cả trạng thái đơn</option>
                <option value="Pending" {{ request('order_status') === 'Pending' ? 'selected' : '' }}>Chờ xác nhận (Pending)</option>
                <option value="Confirmed" {{ request('order_status') === 'Confirmed' ? 'selected' : '' }}>Đã xác nhận (Confirmed)</option>
                <option value="Preparing" {{ request('order_status') === 'Preparing' ? 'selected' : '' }}>Đang chuẩn bị (Preparing)</option>
                <option value="Delivering" {{ request('order_status') === 'Delivering' ? 'selected' : '' }}>Đang giao (Delivering)</option>
                <option value="Completed" {{ request('order_status') === 'Completed' ? 'selected' : '' }}>Hoàn thành (Completed)</option>
                <option value="Cancelled" {{ request('order_status') === 'Cancelled' ? 'selected' : '' }}>Đã hủy (Cancelled)</option>
            </select>
        </div>
        <div class="col-md-2">
            <select name="payment_status" class="form-select">
                <option value="">Thanh toán</option>
                <option value="unpaid" {{ request('payment_status') === 'unpaid' ? 'selected' : '' }}>Chưa thanh toán</option>
                <option value="paid" {{ request('payment_status') === 'paid' ? 'selected' : '' }}>Đã thanh toán</option>
            </select>
        </div>
        <div class="col-md-2">
            <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}" title="Từ ngày">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-dark w-100 fw-bold">Lọc Đơn Hàng</button>
        </div>
    </form>
</div>

<!-- Orders Table -->
<div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th class="ps-3 py-3">Mã đơn</th>
                    <th class="py-3">Thời gian đặt</th>
                    <th class="py-3">Khách nhận & Địa chỉ</th>
                    <th class="py-3 text-end">Tổng tiền</th>
                    <th class="py-3 text-center">Thanh toán</th>
                    <th class="py-3 text-center">Trạng thái đơn</th>
                    <th class="py-3 text-end pe-3">Hành động</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td class="ps-3 py-3">
                            <span class="fw-bold text-danger">{{ $order->order_code }}</span>
                            @if($order->payment_method === 'bank_transfer')
                                <span class="badge bg-primary d-block mt-1" style="width: fit-content;">Chuyển khoản</span>
                            @else
                                <span class="badge bg-secondary d-block mt-1" style="width: fit-content;">COD</span>
                            @endif
                        </td>
                        <td class="small text-muted">
                            <div>{{ $order->created_at->format('d/m/Y') }}</div>
                            <div>{{ $order->created_at->format('H:i:s') }}</div>
                        </td>
                        <td>
                            <div class="fw-bold">{{ $order->customer_name }}</div>
                            <small class="text-danger fw-semibold">{{ $order->phone }}</small>
                            <div class="small text-muted text-truncate" style="max-width: 250px;">{{ $order->shipping_address }}</div>
                        </td>
                        <td class="text-end fw-bold fs-6">
                            {{ number_format($order->total_amount) }}đ
                        </td>
                        <td class="text-center">
                            <span class="badge {{ $order->payment_status === 'paid' ? 'bg-success' : 'bg-warning text-dark' }}">
                                {{ $order->payment_status === 'paid' ? 'Đã thu tiền' : 'Chưa thu tiền' }}
                            </span>
                        </td>
                        <td class="text-center">
                            @php
                                $badgeClass = match($order->order_status) {
                                    'Pending' => 'bg-warning text-dark',
                                    'Confirmed' => 'bg-info text-dark',
                                    'Preparing' => 'bg-primary text-white',
                                    'Delivering' => 'bg-info text-white',
                                    'Completed' => 'bg-success text-white',
                                    'Cancelled' => 'bg-danger text-white',
                                    default => 'bg-secondary text-white'
                                };
                            @endphp
                            <span class="badge {{ $badgeClass }} fs-6 px-3 py-2">{{ $order->order_status }}</span>
                        </td>
                        <td class="text-end pe-3">
                            <a href="{{ route('admin.orders.show', $order->id) }}" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-bold">
                                <i class="bi bi-eye"></i> Xem & Xử lý
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Không tìm thấy đơn hàng nào phù hợp.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">
        {{ $orders->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
