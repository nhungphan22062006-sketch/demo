@extends('layouts.frontend')

@section('title', 'Đặt Hàng Thành Công - TATA Fast Food')

@section('content')
<div class="card border-0 shadow-sm rounded-4 p-3 p-sm-4 p-md-5 text-center mb-5 mx-auto" style="max-width: 760px;">
    <div class="text-success mb-3">
        <i class="bi bi-check-circle-fill" style="font-size: 4rem;"></i>
    </div>
    <h2 class="fw-bold text-dark mb-2">Cảm Ơn Bạn Đã Đặt Món!</h2>
    <p class="text-muted">Đơn hàng của bạn đã được hệ thống tiếp nhận và chuyển đến nhà bếp chuẩn bị.</p>

    <div class="card bg-light border-0 rounded-4 p-4 my-4 text-start">
        <div class="row g-3">
            <div class="col-sm-6">
                <small class="text-secondary d-block">Mã đơn hàng:</small>
                <strong class="fs-5 text-danger">{{ $order->order_code }}</strong>
            </div>
            <div class="col-sm-6">
                <small class="text-secondary d-block">Trạng thái đơn:</small>
                <span class="badge bg-warning text-dark fs-6">{{ $order->order_status }}</span>
            </div>
            <div class="col-sm-6">
                <small class="text-secondary d-block">Người nhận:</small>
                <strong>{{ $order->customer_name }} ({{ $order->phone }})</strong>
            </div>
            <div class="col-sm-6">
                <small class="text-secondary d-block">Phương thức thanh toán:</small>
                <strong>{{ $order->payment_method === 'COD' ? 'Tiền mặt khi nhận món (COD)' : 'Chuyển khoản ngân hàng (Mã QR)' }}</strong>
            </div>
            <div class="col-12">
                <small class="text-secondary d-block">Địa chỉ giao hàng:</small>
                <div>{{ $order->shipping_address }}</div>
            </div>
        </div>

        @if($order->payment_method === 'bank_transfer')
            <div class="mt-3">
                @include('partials.bank_qr_box', [
                    'qrData' => $qrData,
                    'qrTitle' => 'Quét Mã QR Để Thanh Toán Đơn Hàng',
                    'qrSubtitle' => 'Đơn hàng sẽ được xử lý ngay sau khi hệ thống ghi nhận thanh toán.'
                ])
            </div>
        @endif

        <hr class="my-3">

        <h6 class="fw-bold mb-3">Chi tiết món ăn:</h6>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <tbody>
                    @foreach($order->items as $item)
                        <tr>
                            <td>
                                <strong>{{ $item->product_name }}</strong> x {{ $item->quantity }}
                                @if(!empty($item->options) && is_array($item->options))
                                    <div class="small text-muted">
                                        @foreach($item->options as $o)
                                            <span>{{ $o['value_name'] ?? '' }} </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="text-end fw-bold text-danger">{{ number_format($item->line_total) }}đ</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td class="text-secondary pt-2">Tạm tính:</td>
                        <td class="text-end pt-2">{{ number_format($order->subtotal) }}đ</td>
                    </tr>
                    @if($order->discount_amount > 0)
                        <tr>
                            <td class="text-secondary">Giảm giá:</td>
                            <td class="text-end text-success">-{{ number_format($order->discount_amount) }}đ</td>
                        </tr>
                    @endif
                    <tr>
                        <td class="text-secondary">Phí giao hàng:</td>
                        <td class="text-end">{{ number_format($order->shipping_fee) }}đ</td>
                    </tr>
                    <tr class="fs-5 fw-bold">
                        <td class="text-dark">Tổng thanh toán:</td>
                        <td class="text-end text-danger">{{ number_format($order->total_amount) }}đ</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 justify-content-center">
        @auth
            <a href="{{ route('account.orders') }}" class="btn btn-outline-danger rounded-pill px-4">
                <i class="bi bi-clock-history me-1"></i> Xem lịch sử đơn hàng
            </a>
        @endauth
        <a href="{{ route('home') }}" class="btn btn-tata rounded-pill px-5 fw-bold">
            <i class="bi bi-house me-1"></i> Về Trang Chủ
        </a>
    </div>
</div>
@endsection
