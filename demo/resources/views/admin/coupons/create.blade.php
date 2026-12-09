@extends('layouts.admin')

@section('title', 'Tạo Mã Giảm Giá - TATA Admin')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h4 class="fw-bold text-dark mb-4 border-bottom pb-2">Tạo Mã Giảm Giá Mới</h4>

            <form action="{{ route('admin.coupons.store') }}" method="POST">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Mã code <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control text-uppercase font-monospace" placeholder="Ví dụ: TATA20" value="{{ old('code') }}" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Loại giảm giá <span class="text-danger">*</span></label>
                        <select name="discount_type" class="form-select" required>
                            <option value="percent" {{ old('discount_type') === 'percent' ? 'selected' : '' }}>Giảm theo phần trăm (%)</option>
                            <option value="fixed" {{ old('discount_type') === 'fixed' ? 'selected' : '' }}>Giảm số tiền cố định (VNĐ)</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Giá trị giảm <span class="text-danger">*</span></label>
                        <input type="number" name="discount_value" class="form-control" placeholder="10 (nếu %) hoặc 20000 (nếu VNĐ)" value="{{ old('discount_value') }}" required min="1">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Đơn hàng tối thiểu (VNĐ)</label>
                        <input type="number" name="min_order" class="form-control" placeholder="0" value="{{ old('min_order', 0) }}" min="0">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Mức giảm tối đa (Áp dụng khi giảm %)</label>
                        <input type="number" name="max_discount" class="form-control" placeholder="Để trống nếu không giới hạn" value="{{ old('max_discount') }}" min="0">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Giới hạn tổng lượt sử dụng</label>
                        <input type="number" name="usage_limit" class="form-control" placeholder="Để trống nếu không giới hạn" value="{{ old('usage_limit') }}" min="1">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Trạng thái</label>
                        <select name="status" class="form-select">
                            <option value="active" {{ old('status') === 'active' ? 'selected' : '' }}>Bật hoạt động</option>
                            <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Tắt</option>
                        </select>
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                    <a href="{{ route('admin.coupons.index') }}" class="btn btn-outline-secondary rounded-pill px-4">Hủy bỏ</a>
                    <button type="submit" class="btn btn-danger rounded-pill px-5 fw-bold">Lưu Mã Giảm Giá</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
