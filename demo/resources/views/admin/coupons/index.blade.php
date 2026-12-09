@extends('layouts.admin')

@section('title', 'Quản Lý Mã Giảm Giá - TATA Admin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">Mã Giảm Giá & Khuyến Mãi</h3>
        <p class="text-secondary small mb-0">Quản lý mã coupon ưu đãi, điều kiện đơn hàng tối thiểu và giới hạn sử dụng.</p>
    </div>
    <a href="{{ route('admin.coupons.create') }}" class="btn btn-danger fw-bold rounded-pill px-4">
        <i class="bi bi-plus-circle me-1"></i> Tạo Mã Mới
    </a>
</div>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th class="ps-3 py-3">Mã giảm giá</th>
                    <th class="py-3">Mức giảm</th>
                    <th class="py-3 text-end">Đơn tối thiểu</th>
                    <th class="py-3 text-center">Đã dùng / Giới hạn</th>
                    <th class="py-3 text-center">Trạng thái</th>
                    <th class="py-3 text-end pe-3">Hành động</th>
                </tr>
            </thead>
            <tbody>
                @forelse($coupons as $coupon)
                    <tr>
                        <td class="ps-3 py-3">
                            <span class="fw-bold text-danger font-monospace fs-6">{{ $coupon->code }}</span>
                        </td>
                        <td>
                            @if($coupon->discount_type === 'percent')
                                <span class="badge bg-warning text-dark fs-6">{{ (int)$coupon->discount_value }}%</span>
                                @if($coupon->max_discount)
                                    <small class="text-muted d-block">Tối đa {{ number_format($coupon->max_discount) }}đ</small>
                                @endif
                            @else
                                <span class="badge bg-primary fs-6">{{ number_format($coupon->discount_value) }}đ</span>
                            @endif
                        </td>
                        <td class="text-end fw-semibold">
                            {{ number_format($coupon->min_order) }}đ
                        </td>
                        <td class="text-center">
                            {{ $coupon->used_count }} / {{ $coupon->usage_limit ?: '∞' }}
                        </td>
                        <td class="text-center">
                            <form action="{{ route('admin.coupons.toggle', $coupon->id) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm badge {{ $coupon->status === 'active' ? 'bg-success' : 'bg-secondary' }} border-0 py-2 px-3">
                                    {{ $coupon->status === 'active' ? 'Đang bật' : 'Đang tắt' }}
                                </button>
                            </form>
                        </td>
                        <td class="text-end pe-3">
                            <div class="d-inline-flex gap-2">
                                <a href="{{ route('admin.coupons.edit', $coupon->id) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="{{ route('admin.coupons.destroy', $coupon->id) }}" method="POST" onsubmit="return confirm('Bạn có chắc muốn xóa mã giảm giá này?')">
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
                        <td colspan="6" class="text-center text-muted py-4">Chưa có mã giảm giá nào.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">
        {{ $coupons->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
