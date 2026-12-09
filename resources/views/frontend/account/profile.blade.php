@extends('layouts.frontend')

@section('title', 'Thông Tin Tài Khoản - TATA Fast Food')

@section('content')
<div class="row mb-4">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none">Trang chủ</a></li>
                <li class="breadcrumb-item active">Thông tin tài khoản</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row g-4">
    <!-- Account sidebar -->
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4 p-4 text-center">
            @if($user->avatar)
                <img src="{{ $user->avatar }}" alt="{{ $user->name }}" class="rounded-circle mx-auto mb-3 border shadow-sm" style="width: 96px; height: 96px; object-fit: cover;">
            @else
                <i class="bi bi-person-circle fs-1 text-secondary mb-2"></i>
            @endif
            <h5 class="fw-bold mb-1">{{ $user->name }}</h5>
            <p class="text-muted small mb-3">{{ $user->email }}</p>

            <div class="list-group list-group-flush text-start">
                <a href="{{ route('account.orders') }}" class="list-group-item list-group-item-action border-0 rounded-3 mb-1">
                    <i class="bi bi-receipt me-2"></i> Lịch sử đơn hàng
                </a>
                <a href="{{ route('account.profile') }}" class="list-group-item list-group-item-action border-0 rounded-3 mb-1 bg-light fw-bold text-danger">
                    <i class="bi bi-person-gear me-2"></i> Thông tin cá nhân
                </a>
            </div>
        </div>
    </div>

    <!-- Profile update form -->
    <div class="col-md-8">
        <div class="card border-0 shadow-sm rounded-4 p-4">
            <h5 class="fw-bold mb-4 text-dark border-bottom pb-2">Cập Nhật Thông Tin Cá Nhân</h5>

            <form action="{{ route('account.profile.update') }}" method="POST" enctype="multipart/form-data" novalidate>
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Ảnh đại diện (Avatar)</label>
                    <div class="d-flex align-items-center gap-3">
                        <img id="avatarPreview"
                             src="{{ $user->avatar ?: 'https://ui-avatars.com/api/?name=' . urlencode($user->name) . '&background=e31837&color=fff&size=128' }}"
                             alt="{{ $user->name }}"
                             class="rounded-circle border"
                             style="width: 64px; height: 64px; object-fit: cover;">
                        <div class="flex-grow-1">
                            <input type="file" name="avatar" id="avatarInput" class="form-control @error('avatar') is-invalid @enderror" accept="image/jpeg,image/png,image/webp">
                            @error('avatar')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">Hỗ trợ JPG, PNG, WebP (tối đa 2MB). Lưu trữ qua Laravel Storage.</small>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Họ và tên</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                    @error('name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Địa chỉ Email</label>
                    <input type="email" class="form-control bg-light" value="{{ $user->email }}" disabled>
                    <small class="text-muted">Email đăng nhập không thể thay đổi.</small>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Số điện thoại</label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}" required>
                    @error('phone')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>

                <hr class="my-4">
                <h6 class="fw-bold mb-3">Đổi Mật Khẩu (Để trống nếu không đổi)</h6>

                <div class="row g-2 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Mật khẩu mới</label>
                        <input type="password" name="password" class="form-control" placeholder="Tối thiểu 6 ký tự">
                        @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Xác nhận mật khẩu mới</label>
                        <input type="password" name="password_confirmation" class="form-control" placeholder="Nhập lại mật khẩu mới">
                        @error('password_confirmation')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <div class="form-check mt-1">
                            <input class="form-check-input" type="checkbox" id="showProfilePassword" data-toggle-password='input[name="password"],input[name="password_confirmation"]'>
                            <label class="form-check-label small" for="showProfilePassword">Hiện mật khẩu</label>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-tata rounded-pill px-4 fw-bold">
                    Lưu Thay Đổi
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const input = document.getElementById('avatarInput');
        const preview = document.getElementById('avatarPreview');
        if (input && preview) {
            input.addEventListener('change', function () {
                const file = this.files && this.files[0];
                if (file) {
                    preview.src = URL.createObjectURL(file);
                }
            });
        }
    })();
</script>
@endpush
