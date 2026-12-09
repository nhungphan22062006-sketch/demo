@extends('layouts.frontend')

@section('title', 'Đăng Nhập Tài Khoản - TATA Fast Food')

@section('content')
<div class="row justify-content-center my-4">
    <div class="col-md-6 col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 p-4 p-sm-5 bg-white">
            <div class="text-center mb-4">
                <i class="bi bi-person-circle text-tata" style="font-size: 3.5rem;"></i>
                <h3 class="fw-bold mt-2">Đăng Nhập</h3>
                <p class="text-muted small">Đăng nhập để theo dõi đơn hàng và nhận ưu đãi từ TATA</p>
            </div>

            <form action="{{ route('login.post') }}" method="POST" novalidate>
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Địa chỉ Email</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-envelope"></i></span>
                        <input type="email" name="email" class="form-control" placeholder="name@example.com" value="{{ old('email') }}" required autofocus>
                    </div>
                    @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Mật khẩu</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                    </div>
                    @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" id="showCustomerLoginPassword" data-toggle-password='input[name="password"]'>
                        <label class="form-check-label small" for="showCustomerLoginPassword">Hiện mật khẩu</label>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember">
                        <label class="form-check-label small" for="remember">Ghi nhớ đăng nhập</label>
                    </div>
                </div>

                @include('partials.bot_protection', ['context' => 'customer_login'])

                <button type="submit" class="btn btn-tata btn-lg rounded-pill w-100 fw-bold mb-3 shadow">
                    Đăng Nhập
                </button>

                <div class="text-center small text-muted">
                    Chưa có tài khoản? <a href="{{ route('register') }}" class="text-danger fw-bold text-decoration-none">Đăng ký ngay</a>
                </div>
            </form>

            <hr class="my-4">

            <div class="bg-light p-3 rounded-3 small">
                <div class="fw-bold text-dark mb-1"><i class="bi bi-info-circle text-primary me-1"></i> Tài khoản khách hàng trải nghiệm:</div>
                <div class="text-secondary"><strong class="text-dark">Khách hàng:</strong> minhanh@example.com / Tata@12345</div>
            </div>
        </div>
    </div>
</div>
@endsection