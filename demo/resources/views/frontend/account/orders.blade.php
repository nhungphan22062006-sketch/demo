@extends('layouts.frontend')

@section('title', 'Đơn Hàng Của Tôi - TATA Fast Food')

@section('content')
<div class="row mb-4">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none">Trang chủ</a></li>
                <li class="breadcrumb-item active">Lịch sử đơn hàng</li>
            </ol>
        </nav>
    </div>
</div>

<h3 class="fw-bold text-dark mb-4"><i class="bi bi-clock-history text-tata me-2"></i> Lịch Sử Đơn Hàng Của Bạn</h3>

@if($orders->isEmpty())
    <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
        <i class="bi bi-bag-x fs-1 text-muted mb-3"></i>
        <h5 class="fw-bold text-secondary">Bạn chưa có đơn hàng nào!</h5>
        <p class="text-muted small">Hãy đặt món để thưởng thức những phần gà rán thơm ngon nóng hổi từ TATA.</p>
        <div class="mt-2">
            <a href="{{ route('products.index') }}" class="btn btn-tata rounded-pill px-4">Đặt món ngay</a>
        </div>
    </div>
@else
    <!-- Desktop Table -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4 d-none d-md-block">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3 py-3">Mã đơn</th>
                        <th class="py-3">Ngày đặt</th>
                        <th class="py-3">Món ăn</th>
                        <th class="py-3 text-end">Tổng tiền</th>
                        <th class="py-3 text-center">Trạng thái đơn</th>
                        <th class="py-3 text-center">Thanh toán</th>
                        <th class="py-3 text-center pe-3">Chi tiết</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($orders as $order)
                        <tr>
                            <td class="ps-3 py-3 fw-bold text-danger">
                                {{ $order->order_code }}
                            </td>
                            <td class="small text-muted">
                                {{ $order->created_at->format('d/m/Y H:i') }}
                            </td>
                            <td class="small">
                                @foreach($order->items as $item)
                                    <div>{{ $item->product_name }} <span class="text-muted">x {{ $item->quantity }}</span></div>
                                @endforeach
                            </td>
                            <td class="text-end fw-bold text-danger">
                                {{ number_format($order->total_amount) }}đ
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
                                <span class="badge {{ $badgeClass }}">{{ $order->order_status }}</span>
                            </td>
                            <td class="text-center">
                                <span class="badge {{ $order->payment_status === 'paid' ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $order->payment_status === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán' }}
                                </span>
                            </td>
                            <td class="text-center pe-3">
                                <div class="d-inline-flex align-items-center gap-1 flex-wrap justify-content-center">
                                    <a href="{{ route('account.order.detail', $order->order_code) }}" class="btn btn-outline-danger btn-sm rounded-pill px-3">
                                        Xem
                                    </a>
                                    @if($order->order_status === \App\Models\Order::STATUS_COMPLETED)
                                        @if($order->feedback)
                                            <span class="badge bg-warning-subtle text-dark border border-warning-subtle">
                                                <i class="bi bi-star-fill text-warning"></i> {{ $order->feedback->rating }}/5
                                            </span>
                                        @else
                                            <a href="{{ route('account.order.detail', $order->order_code) }}#orderFeedbackSection" class="btn btn-warning btn-sm rounded-pill px-3 fw-semibold">
                                                Feedback
                                            </a>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Mobile Card List -->
    <div class="d-md-none mb-4">
        @foreach($orders as $order)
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
            <div class="card border-0 shadow-sm rounded-4 p-3 mb-3">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2 pb-2 border-bottom">
                    <div>
                        <div class="fw-bold text-danger">{{ $order->order_code }}</div>
                        <small class="text-muted">{{ $order->created_at->format('d/m/Y H:i') }}</small>
                    </div>
                    <span class="badge {{ $badgeClass }}">{{ $order->order_status }}</span>
                </div>
                <div class="small mb-2">
                    @foreach($order->items as $item)
                        <div>{{ $item->product_name }} <span class="text-muted">x {{ $item->quantity }}</span></div>
                    @endforeach
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
                    <div>
                        <div class="fw-bold text-danger">{{ number_format($order->total_amount) }}đ</div>
                        <span class="badge {{ $order->payment_status === 'paid' ? 'bg-success' : 'bg-secondary' }}" style="font-size: 0.7rem;">
                            {{ $order->payment_status === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán' }}
                        </span>
                    </div>
                    <div class="d-flex gap-2 align-items-center">
                        @if($order->order_status === \App\Models\Order::STATUS_COMPLETED)
                            @if($order->feedback)
                                <span class="badge bg-warning-subtle text-dark border border-warning-subtle">
                                    <i class="bi bi-star-fill text-warning"></i> {{ $order->feedback->rating }}/5
                                </span>
                            @else
                                <a href="{{ route('account.order.detail', $order->order_code) }}#orderFeedbackSection" class="btn btn-warning btn-sm rounded-pill px-3 fw-semibold">Feedback</a>
                            @endif
                        @endif
                        <a href="{{ route('account.order.detail', $order->order_code) }}" class="btn btn-outline-danger btn-sm rounded-pill px-3">Chi tiết</a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="d-flex justify-content-center">
        {{ $orders->links('pagination::bootstrap-5') }}
    </div>
@endif
@endsection
