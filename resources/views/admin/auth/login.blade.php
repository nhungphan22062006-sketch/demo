<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Nhập Kênh Quản Trị - TATA Fast Food</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #111827 0%, #1f2937 55%, #7f1d1d 100%);
            font-family: system-ui, -apple-system, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .admin-login-card {
            max-width: 440px;
            width: 100%;
            border-radius: 1rem;
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 24px 48px rgba(0, 0, 0, 0.35);
        }
        .btn-tata-admin {
            background-color: #e31837;
            border-color: #e31837;
            color: #fff;
            font-weight: 700;
        }
        .btn-tata-admin:hover {
            background-color: #c4122d;
            border-color: #c4122d;
            color: #fff;
        }
    </style>
</head>
<body>
    <div class="card admin-login-card bg-white p-4 p-sm-5">
        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger bg-opacity-10 text-danger mb-3" style="width: 68px; height: 68px;">
                <i class="bi bi-shield-lock-fill fs-1"></i>
            </div>
            <h4 class="fw-bold text-dark mb-1">Kênh Quản Lý TATA Admin</h4>
            <p class="text-muted small mb-0">Cổng vận hành dành cho Quản trị viên &amp; Nhân viên</p>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show small" role="alert">
                <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show small" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger small" role="alert">
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.login.post') }}" method="POST" novalidate>
            @csrf
            <div class="mb-3">
                <label class="form-label fw-semibold small">Email quản trị</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-envelope"></i></span>
                    <input type="email" name="email" class="form-control" placeholder="admin@tata.vn" value="{{ old('email') }}" required autofocus>
                </div>
                @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold small">Mật khẩu</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-key"></i></span>
                    <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>
                @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" id="showAdminLoginPassword" data-toggle-password='input[name="password"]'>
                    <label class="form-check-label small" for="showAdminLoginPassword">Hiện mật khẩu</label>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" id="adminRemember">
                    <label class="form-check-label small" for="adminRemember">Ghi nhớ phiên đăng nhập</label>
                </div>
            </div>

            @include('partials.bot_protection', ['context' => 'admin_login'])

            <button type="submit" class="btn btn-tata-admin btn-lg rounded-pill w-100 shadow-sm mb-3">
                <i class="bi bi-box-arrow-in-right me-1"></i> Đăng Nhập Quản Trị
            </button>

            <div class="text-center">
                <a href="{{ route('home') }}" class="text-decoration-none small text-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Quay lại trang bán hàng TATA
                </a>
            </div>
        </form>

        <hr class="my-4">

        <div class="bg-light p-3 rounded-3 small">
            <div class="fw-bold text-dark mb-1"><i class="bi bi-info-circle text-danger me-1"></i> Tài khoản quản trị mặc định:</div>
            <div class="text-secondary"><strong class="text-dark">Admin:</strong> admin@tata.vn / Tata@12345</div>
            <div class="text-secondary"><strong class="text-dark">Staff:</strong> staff@tata.vn / Tata@12345</div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('change', function (e) {
            const toggle = e.target.closest('[data-toggle-password]');
            if (!toggle) return;
            const scope = toggle.closest('form') || document;
            const selectors = toggle.getAttribute('data-toggle-password').split(',').map(s => s.trim()).filter(Boolean);
            selectors.forEach(selector => {
                scope.querySelectorAll(selector).forEach(input => {
                    input.type = toggle.checked ? 'text' : 'password';
                });
            });
        });
    </script>
</body>
</html>
