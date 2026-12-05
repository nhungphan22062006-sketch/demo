@extends('layouts.admin')

@section('title', 'Thêm Chi Nhánh - TATA Admin')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h4 class="fw-bold text-dark mb-4 border-bottom pb-2">Thêm Chi Nhánh Cửa Hàng</h4>

            <form action="{{ route('admin.stores.store') }}" method="POST">
                @csrf
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold small">Tên chi nhánh <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="Ví dụ: TATA Chi Nhánh Thủ Đức" value="{{ old('name') }}" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold small">Địa chỉ chi tiết <span class="text-danger">*</span></label>
                        <input type="text" name="address" class="form-control" placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành..." value="{{ old('address') }}" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Số điện thoại <span class="text-danger">*</span></label>
                        <input type="text" name="phone" class="form-control" placeholder="028 3822 9999" value="{{ old('phone') }}" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Giờ mở cửa</label>
                        <input type="text" name="opening_hours" class="form-control" placeholder="08:00 - 22:30 hàng ngày" value="{{ old('opening_hours', '08:00 - 22:30 hàng ngày') }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Vĩ độ (Latitude)</label>
                        <input type="number" step="0.0000001" name="latitude" class="form-control" placeholder="10.7745000" value="{{ old('latitude') }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Kinh độ (Longitude)</label>
                        <input type="number" step="0.0000001" name="longitude" class="form-control" placeholder="106.7025000" value="{{ old('longitude') }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Trạng thái</label>
                        <select name="status" class="form-select">
                            <option value="active" {{ old('status') === 'active' ? 'selected' : '' }}>Đang mở cửa</option>
                            <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Tạm đóng</option>
                        </select>
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                    <a href="{{ route('admin.stores.index') }}" class="btn btn-outline-secondary rounded-pill px-4">Hủy bỏ</a>
                    <button type="submit" class="btn btn-danger rounded-pill px-5 fw-bold">Lưu Chi Nhánh</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
