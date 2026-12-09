@extends('layouts.admin')

@section('title', 'Bảng Điều Khiển - TATA Admin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">Bảng Điều Khiển Kênh Quản Trị</h3>
        <p class="text-secondary small mb-0">Theo dõi doanh thu, tình trạng đơn hàng và điều hành hệ thống TATA trên web.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.orders.index', ['order_status' => 'Pending']) }}" class="btn btn-danger btn-sm rounded-pill px-3 fw-semibold">
            <i class="bi bi-receipt me-1"></i> Xử lý đơn chờ ({{ $statusCounts['Pending'] }})
        </a>
        <a href="{{ route('admin.products.create') }}" class="btn btn-outline-dark btn-sm rounded-pill px-3 fw-semibold">
            <i class="bi bi-plus-circle me-1"></i> Thêm món mới
        </a>
        <span class="btn btn-light btn-sm rounded-pill px-3 text-muted border">
            <i class="bi bi-calendar3 me-1"></i> {{ now()->format('d/m/Y') }}
        </span>
    </div>
</div>

<!-- Key Stat Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card p-3 bg-white h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small fw-semibold">DOANH THU THỰC NHẬN</span>
                    <h3 class="fw-bold text-danger mb-0 mt-1">{{ number_format($totalRevenue) }}đ</h3>
                    <small class="text-success"><i class="bi bi-graph-up me-1"></i>Hôm nay: {{ number_format($todayRevenue) }}đ</small>
                </div>
                <div class="bg-danger bg-opacity-10 p-3 rounded-circle text-danger fs-3">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card p-3 bg-white h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small fw-semibold">TỔNG ĐƠN HÀNG</span>
                    <h3 class="fw-bold text-dark mb-0 mt-1">{{ $totalOrders }}</h3>
                    <small class="text-muted">Đơn hôm nay: <strong>{{ $todayOrdersCount }}</strong></small>
                </div>
                <div class="bg-primary bg-opacity-10 p-3 rounded-circle text-primary fs-3">
                    <i class="bi bi-receipt"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card p-3 bg-white h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small fw-semibold">KHÁCH HÀNG &amp; LIÊN HỆ</span>
                    <h3 class="fw-bold text-dark mb-0 mt-1">{{ $totalCustomers }}</h3>
                    <small class="{{ $unreadContactsCount > 0 ? 'text-danger fw-semibold' : 'text-muted' }}">
                        <i class="bi bi-chat-dots me-1"></i>{{ $unreadContactsCount }} phản hồi chưa đọc
                    </small>
                </div>
                <div class="bg-success bg-opacity-10 p-3 rounded-circle text-success fs-3">
                    <i class="bi bi-people"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card p-3 bg-white h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small fw-semibold">VẬN HÀNH WEBSITE</span>
                    <h3 class="fw-bold text-dark mb-0 mt-1">{{ $totalProducts }} món</h3>
                    <small class="text-muted">{{ $activeStoresCount }} chi nhánh • {{ $activeBannersCount }} banner bật</small>
                </div>
                <div class="bg-warning bg-opacity-10 p-3 rounded-circle text-warning fs-3">
                    <i class="bi bi-shop"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Order Status Distribution -->
<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 bg-white">
            <h6 class="fw-bold text-dark mb-3">Tình Trạng Xử Lý Đơn Hàng Theo Luồng Nghiệp Vụ:</h6>
            <div class="row g-2 text-center">
                <div class="col-6 col-sm-4 col-md-2">
                    <a href="{{ route('admin.orders.index', ['order_status' => 'Pending']) }}" class="text-decoration-none">
                        <div class="p-3 border rounded-3 bg-warning bg-opacity-10">
                            <small class="fw-bold text-warning d-block">Pending (Chờ)</small>
                            <h4 class="fw-bold text-dark mb-0">{{ $statusCounts['Pending'] }}</h4>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-sm-4 col-md-2">
                    <a href="{{ route('admin.orders.index', ['order_status' => 'Confirmed']) }}" class="text-decoration-none">
                        <div class="p-3 border rounded-3 bg-info bg-opacity-10">
                            <small class="fw-bold text-info d-block">Confirmed (Đã nhận)</small>
                            <h4 class="fw-bold text-dark mb-0">{{ $statusCounts['Confirmed'] }}</h4>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-sm-4 col-md-2">
                    <a href="{{ route('admin.orders.index', ['order_status' => 'Preparing']) }}" class="text-decoration-none">
                        <div class="p-3 border rounded-3 bg-primary bg-opacity-10">
                            <small class="fw-bold text-primary d-block">Preparing (Bếp làm)</small>
                            <h4 class="fw-bold text-dark mb-0">{{ $statusCounts['Preparing'] }}</h4>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-sm-4 col-md-2">
                    <a href="{{ route('admin.orders.index', ['order_status' => 'Delivering']) }}" class="text-decoration-none">
                        <div class="p-3 border rounded-3 bg-info bg-opacity-10">
                            <small class="fw-bold text-info d-block">Delivering (Đang giao)</small>
                            <h4 class="fw-bold text-dark mb-0">{{ $statusCounts['Delivering'] }}</h4>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-sm-4 col-md-2">
                    <a href="{{ route('admin.orders.index', ['order_status' => 'Completed']) }}" class="text-decoration-none">
                        <div class="p-3 border rounded-3 bg-success bg-opacity-10">
                            <small class="fw-bold text-success d-block">Completed (Xong)</small>
                            <h4 class="fw-bold text-dark mb-0">{{ $statusCounts['Completed'] }}</h4>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-sm-4 col-md-2">
                    <a href="{{ route('admin.orders.index', ['order_status' => 'Cancelled']) }}" class="text-decoration-none">
                        <div class="p-3 border rounded-3 bg-danger bg-opacity-10">
                            <small class="fw-bold text-danger d-block">Cancelled (Đã hủy)</small>
                            <h4 class="fw-bold text-dark mb-0">{{ $statusCounts['Cancelled'] }}</h4>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 7-Day Revenue & Orders Summary -->
<div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 bg-white mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h6 class="fw-bold text-dark mb-0"><i class="bi bi-bar-chart-fill text-danger me-2"></i> Doanh Thu Hoàn Thành 7 Ngày Gần Nhất</h6>
        <small class="text-muted">Tính theo đơn Completed</small>
    </div>
    <div class="overflow-x-auto pb-1">
        <div class="row g-3 align-items-end text-center mx-0" style="min-height: 150px; min-width: 520px;">
            @foreach($dailyStats as $day)
                @php
                    $heightPercent = $day['revenue'] > 0 ? max(12, (int) round(($day['revenue'] / $maxDailyRevenue) * 100)) : 6;
                @endphp
                <div class="col">
                    <div class="small text-muted mb-1" style="font-size: 0.72rem;">{{ number_format($day['revenue']) }}đ</div>
                    <div class="bg-light rounded-3 d-flex align-items-end justify-content-center mx-auto" style="height: 95px; max-width: 44px;">
                        <div class="w-100 rounded-3 {{ $day['revenue'] > 0 ? 'bg-danger' : 'bg-secondary bg-opacity-25' }}" style="height: {{ $heightPercent }}%;"></div>
                    </div>
                    <div class="fw-bold small mt-1">{{ $day['label'] }}</div>
                    <div class="text-muted" style="font-size: 0.72rem;">{{ $day['orders'] }} đơn</div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Recent Orders Table -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold text-dark mb-0"><i class="bi bi-clock-history me-2"></i> Đơn Hàng Mới Nhất</h5>
                <a href="{{ route('admin.orders.index') }}" class="small text-danger fw-semibold text-decoration-none">Xem tất cả đơn</a>
            </div>

            <div class="table-responsive">
                <table class="table align-middle">
                    <thead class="table-light small">
                        <tr>
                            <th>Mã đơn</th>
                            <th>Khách hàng</th>
                            <th>Tổng tiền</th>
                            <th>Trạng thái</th>
                            <th class="text-end">Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentOrders as $order)
                            <tr>
                                <td class="fw-bold text-danger">{{ $order->order_code }}</td>
                                <td>
                                    <div class="fw-semibold small">{{ $order->customer_name }}</div>
                                    <small class="text-muted">{{ $order->phone }}</small>
                                </td>
                                <td class="fw-bold">{{ number_format($order->total_amount) }}đ</td>
                                <td>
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
                                    <span class="badge {{ $badgeClass }}">{{ $order->order_status }}</span>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('admin.orders.show', $order->id) }}" class="btn btn-outline-danger btn-sm rounded-pill px-3">
                                        Xử lý
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Chưa có đơn hàng nào trong hệ thống.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Top Selling Products -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
            <h5 class="fw-bold text-dark mb-3"><i class="bi bi-trophy text-warning me-2"></i> Món Bán Chạy Nhất</h5>
            <ul class="list-group list-group-flush">
                @forelse($topSelling as $item)
                    <li class="list-group-item px-0 py-3 d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="fw-bold mb-1">{{ $item->product_name }}</h6>
                            <small class="text-muted">Đã bán: <strong class="text-danger">{{ $item->total_sold }} phần</strong></small>
                        </div>
                        <span class="fw-bold text-secondary">{{ number_format($item->total_sales) }}đ</span>
                    </li>
                @empty
                    <li class="list-group-item px-0 py-3 text-muted text-center">Chưa có thống kê món bán.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
