@extends('layouts.frontend')

@section('title', 'Đăng Ký Tài Khoản - TATA Fast Food')

@section('content')
<div class="row justify-content-center my-4">
    <div class="col-md-7 col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 p-4 p-sm-5 bg-white">
            <div class="text-center mb-4">
                <i class="bi bi-person-plus-fill text-tata" style="font-size: 3.5rem;"></i>
                <h3 class="fw-bold mt-2">Tạo Tài Khoản TATA</h3>
                <p class="text-muted small">Đăng ký thành viên để nhận voucher giảm 10% cho đơn đầu tiên!</p>
            </div>

            <form action="{{ route('register.post') }}" method="POST" novalidate>
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Họ và tên <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="Nguyễn Văn A" value="{{ old('name') }}" required>
                    @error('name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Địa chỉ Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control" placeholder="name@example.com" value="{{ old('email') }}" required>
                    @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Số điện thoại <span class="text-danger">*</span></label>
                    <input type="text" name="phone" class="form-control" placeholder="0901234567" value="{{ old('phone') }}" required>
                    @error('phone')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Mật khẩu <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" placeholder="Tối thiểu 6 ký tự" required>
                        @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Xác nhận mật khẩu <span class="text-danger">*</span></label>
                        <input type="password" name="password_confirmation" class="form-control" placeholder="Nhập lại mật khẩu" required>
                        @error('password_confirmation')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <div class="form-check mt-1">
                            <input class="form-check-input" type="checkbox" id="showRegisterPassword" data-toggle-password='input[name="password"],input[name="password_confirmation"]'>
                            <label class="form-check-label small" for="showRegisterPassword">Hiện mật khẩu</label>
                        </div>
                    </div>
                </div>

                @include('partials.bot_protection', ['context' => 'customer_register'])

                <button type="submit" class="btn btn-tata btn-lg rounded-pill w-100 fw-bold mb-3 shadow">
                    Đăng Ký Tài Khoản
                </button>

                <div class="text-center small text-muted">
                    Đã có tài khoản? <a href="{{ route('login') }}" class="text-danger fw-bold text-decoration-none">Đăng nhập</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection