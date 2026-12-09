@extends('layouts.admin')

@section('title', 'Chỉnh Sửa Nhân Sự - TATA Admin')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h4 class="fw-bold text-dark mb-4 border-bottom pb-2">Chỉnh Sửa Tài Khoản: {{ $staff->name }}</h4>

            <form action="{{ route('admin.staff.update', $staff->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Họ và tên <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $staff->name) }}" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Email đăng nhập <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" value="{{ old('email', $staff->email) }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Số điện thoại</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone', $staff->phone) }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Vai trò <span class="text-danger">*</span></label>
                        <select name="role" class="form-select" required>
                            <option value="staff" {{ old('role', $staff->role) === 'staff' ? 'selected' : '' }}>Staff (Nhân viên)</option>
                            <option value="admin" {{ old('role', $staff->role) === 'admin' ? 'selected' : '' }}>Admin (Toàn quyền)</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Trạng thái</label>
                        <select name="status" class="form-select">
                            <option value="active" {{ old('status', $staff->status) === 'active' ? 'selected' : '' }}>Hoạt động</option>
                            <option value="banned" {{ old('status', $staff->status) === 'banned' ? 'selected' : '' }}>Khóa</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Mật khẩu mới (Để trống nếu giữ nguyên)</label>
                        <input type="password" name="password" class="form-control">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Xác nhận mật khẩu mới</label>
                        <input type="password" name="password_confirmation" class="form-control">
                    </div>

                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="showStaffEditPassword" data-toggle-password='input[name="password"],input[name="password_confirmation"]'>
                            <label class="form-check-label small" for="showStaffEditPassword">Hiện mật khẩu</label>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                    <a href="{{ route('admin.staff.index') }}" class="btn btn-outline-secondary rounded-pill px-4">Hủy bỏ</a>
                    <button type="submit" class="btn btn-danger rounded-pill px-5 fw-bold">Cập Nhật Tài Khoản</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
