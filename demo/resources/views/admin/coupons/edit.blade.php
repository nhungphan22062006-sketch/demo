@extends('layouts.admin')

@section('title', 'Chỉnh Sửa Mã Giảm Giá - TATA Admin')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h4 class="fw-bold text-dark mb-4 border-bottom pb-2">Chỉnh Sửa Mã: {{ $coupon->code }}</h4>

            <form action="{{ route('admin.coupons.update', $coupon->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Mã code <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control text-uppercase font-monospace" value="{{ old('code', $coupon->code) }}" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Loại giảm giá <span class="text-danger">*</span></label>
                        <select name="discount_type" class="form-select" required>
                            <option value="percent" {{ old('discount_type', $coupon->discount_type) === 'percent' ? 'selected' : '' }}>Giảm theo phần trăm (%)</option>
                            <option value="fixed" {{ old('discount_type', $coupon->discount_type) === 'fixed' ? 'selected' : '' }}>Giảm số tiền cố định (VNĐ)</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Giá trị giảm <span class="text-danger">*</span></label>
                        <input type="number" name="discount_value" class="form-control" value="{{ old('discount_value', (int)$coupon->discount_value) }}" required min="1">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Đơn hàng tối thiểu (VNĐ)</label>
                        <input type="number" name="min_order" class="form-control" value="{{ old('min_order', (int)$coupon->min_order) }}" min="0">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Mức giảm tối đa (Áp dụng khi giảm %)</label>
                        <input type="number" name="max_discount" class="form-control" value="{{ old('max_discount', (int)$coupon->max_discount) }}" min="0">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Giới hạn tổng lượt sử dụng</label>
                        <input type="number" name="usage_limit" class="form-control" value="{{ old('usage_limit', $coupon->usage_limit) }}" min="1">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Trạng thái</label>
                        <select name="status" class="form-select">
                            <option value="active" {{ old('status', $coupon->status) === 'active' ? 'selected' : '' }}>Bật hoạt động</option>
                            <option value="inactive" {{ old('status', $coupon->status) === 'inactive' ? 'selected' : '' }}>Tắt</option>
                        </select>
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                    <a href="{{ route('admin.coupons.index') }}" class="btn btn-outline-secondary rounded-pill px-4">Hủy bỏ</a>
                    <button type="submit" class="btn btn-danger rounded-pill px-5 fw-bold">Cập Nhật Mã Giảm Giá</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
