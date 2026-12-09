<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'TATA Fast Food - Đặt Món Trực Tuyến Nhanh Chóng')</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --tata-primary: #e31837;
            --tata-primary-hover: #c4122d;
            --tata-accent: #ffc72c;
            --tata-dark: #1f2937;
            --tata-light: #f9fafb;
        }

        body {
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background-color: var(--tata-light);
            color: var(--tata-dark);
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            overflow-x: clip;
        }

        .bg-tata {
            background-color: var(--tata-primary) !important;
        }

        .text-tata {
            color: var(--tata-primary) !important;
        }

        .btn-tata {
            background-color: var(--tata-primary);
            color: #fff;
            border: none;
            font-weight: 600;
        }

        .btn-tata:hover {
            background-color: var(--tata-primary-hover);
            color: #fff;
        }

        .btn-outline-tata {
            color: var(--tata-primary);
            border-color: var(--tata-primary);
            font-weight: 600;
        }

        .btn-outline-tata:hover {
            background-color: var(--tata-primary);
            color: #fff;
        }

        .navbar-brand-tata {
            font-weight: 900;
            font-size: clamp(1.25rem, 3.5vw, 1.75rem);
            letter-spacing: -0.5px;
            color: #fff !important;
        }

        .card-product {
            border: none;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            height: 100%;
        }

        .card-product:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        }

        .product-img {
            height: 155px;
            object-fit: cover;
            width: 100%;
        }

        @media (min-width: 576px) {
            .product-img {
                height: 200px;
            }
        }

        .hero-banner-img {
            width: 100%;
            height: 210px;
            object-fit: cover;
        }

        @media (min-width: 768px) {
            .hero-banner-img {
                height: 360px;
            }
        }

        @media (min-width: 1200px) {
            .hero-banner-img {
                height: 430px;
            }
        }

        .combo-card-img {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }

        @media (min-width: 768px) {
            .combo-card-img {
                width: 42%;
                height: auto;
                min-height: 220px;
            }
        }

        .badge-sale {
            position: absolute;
            top: 10px;
            left: 10px;
            background-color: var(--tata-primary);
            color: #fff;
            font-weight: 700;
            border-radius: 6px;
            padding: 4px 8px;
        }

        .footer-tata {
            margin-top: auto;
            background-color: #111827;
            color: #9ca3af;
        }
    </style>
    @stack('styles')
</head>

<body>

    @php
    $siteName = \App\Models\Setting::get('site_name', 'TATA Fast Food');
    $siteHotline = \App\Models\Setting::get('hotline', '1900 1234');
    $siteEmail = \App\Models\Setting::get('email', 'hotro@tata.vn');
    $freeShipThreshold = (float) \App\Models\Setting::get('free_shipping_threshold', '300000');
    @endphp

    <!-- Header & Navbar -->
    <header class="sticky-top shadow-sm">
        <!-- Top bar info -->
        <div class="bg-dark text-white py-1 px-3 small d-none d-md-block">
            <div class="container d-flex justify-content-between align-items-center">
                <div>
                    <i class="bi bi-telephone-fill text-warning me-1"></i> Hotline đặt món: <strong>{{ $siteHotline }}</strong>
                    <span class="mx-2">|</span>
                    <i class="bi bi-clock text-warning me-1"></i> Mở cửa: 08:00 - 22:30 hàng ngày
                </div>
                <div class="d-flex align-items-center gap-3">
                    <span>
                        <i class="bi bi-truck text-warning me-1"></i> Miễn phí giao hàng cho đơn từ {{ number_format($freeShipThreshold) }}đ
                    </span>
                </div>
            </div>
        </div>

        @php
            $cartService = app(\App\Services\CartService::class);
            $cart = $cartService->getCart(Auth::user());
            $cartCount = $cart->total_quantity;
        @endphp

        <!-- Main Navigation -->
        <nav class="navbar navbar-expand-lg navbar-dark bg-tata py-2">
            <div class="container">
                <a class="navbar-brand navbar-brand-tata d-flex align-items-center" href="{{ route('home') }}">
                    <img src="{{ asset('images/logo-tata.png') }}" alt="TATA Logo" class="me-2" style="height: 38px; width: auto; object-fit: contain;"> TATA
                </a>

                <div class="d-flex align-items-center gap-2 d-lg-none">
                    <a href="{{ route('cart.index') }}" class="btn btn-warning btn-sm position-relative rounded-pill px-2 fw-bold" aria-label="Giỏ hàng">
                        <i class="bi bi-cart3"></i>
                        <span class="navbar-cart-badge position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger {{ $cartCount > 0 ? '' : 'd-none' }}">
                            {{ $cartCount }}
                        </span>
                    </a>
                    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain" aria-label="Mở menu">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                </div>

                <div class="collapse navbar-collapse" id="navbarMain">
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0 fw-semibold">
                        <li class="nav-item">
                            <a class="nav-link text-white {{ request()->routeIs('home') ? 'active text-warning' : '' }}" href="{{ route('home') }}">Trang chủ</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white {{ request()->routeIs('products.index') ? 'active text-warning' : '' }}" href="{{ route('products.index') }}">Thực đơn</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white {{ request()->routeIs('contact.index') ? 'active text-warning' : '' }}" href="{{ route('contact.index') }}">Cửa hàng & Liên hệ</a>
                        </li>
                    </ul>

                    <!-- Search Form with Live Search AJAX -->
                    <form class="d-flex me-lg-3 my-2 my-lg-0 position-relative w-100 w-lg-auto" style="max-width: 340px;" action="{{ route('products.search') }}" method="GET" autocomplete="off" id="navbarSearchForm">
                        <div class="input-group input-group-sm">
                            <input class="form-control rounded-start-pill ps-3" type="search" name="q" id="liveSearchInput" placeholder="Tìm gà rán, burger, combo..." value="{{ request('q') }}">
                            <button class="btn btn-warning rounded-end-pill px-3" type="submit">
                                <i class="bi bi-search"></i>
                            </button>
                        </div>
                        <div id="liveSearchResults" class="position-absolute top-100 start-0 end-0 bg-white rounded-4 shadow-lg border mt-1 d-none overflow-hidden w-100" style="z-index: 1055;"></div>
                    </form>

                    <!-- User and Cart Actions -->
                    <div class="d-flex flex-wrap align-items-center gap-2 mt-2 mt-lg-0">
                        <!-- Cart Button (Desktop) -->
                        <a href="{{ route('cart.index') }}" class="btn btn-warning position-relative rounded-pill px-3 fw-bold d-none d-lg-inline-flex align-items-center">
                            <i class="bi bi-cart3 me-1"></i> Giỏ hàng
                            <span id="navbarCartBadge" class="navbar-cart-badge position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger {{ $cartCount > 0 ? '' : 'd-none' }}">
                                {{ $cartCount }}
                            </span>
                        </a>

                        <!-- Account Dropdown -->
                        @auth
                        <div class="dropdown">
                            <button class="btn btn-outline-light rounded-pill dropdown-toggle px-3 d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                                @if(Auth::user()->avatar)
                                    <img src="{{ Auth::user()->avatar }}" alt="{{ Auth::user()->name }}" class="rounded-circle" style="width: 22px; height: 22px; object-fit: cover;">
                                @else
                                    <i class="bi bi-person-circle"></i>
                                @endif
                                <span>{{ Auth::user()->name }}</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow">
                                <li>
                                    <a class="dropdown-item" href="{{ route('account.orders') }}">
                                        <i class="bi bi-receipt me-2"></i> Đơn hàng của tôi
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="{{ route('account.profile') }}">
                                        <i class="bi bi-person-gear me-2"></i> Thông tin tài khoản
                                    </a>
                                </li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li>
                                    <form action="{{ route('logout') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger">
                                            <i class="bi bi-box-arrow-right me-2"></i> Đăng xuất
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                        @else
                        <a href="{{ route('login') }}" class="btn btn-outline-light rounded-pill px-3">
                            <i class="bi bi-person me-1"></i> Đăng nhập
                        </a>
                        <a href="{{ route('register') }}" class="btn btn-light rounded-pill px-3 d-none d-sm-inline-block">
                            Đăng ký
                        </a>
                        @endauth
                    </div>
                </div>
            </div>
        </nav>
    </header>

    <!-- Flash Messages -->
    <main class="flex-grow-1 py-4">
        <div class="container">
            @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            @endif

            @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            @endif

            @if(session('info'))
            <div class="alert alert-info alert-dismissible fade show shadow-sm" role="alert">
                <i class="bi bi-info-circle-fill me-2"></i> {{ session('info') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            @endif

            @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <i class="bi bi-exclamation-circle-fill me-2"></i> <strong>Đã xảy ra lỗi:</strong>
                <ul class="mb-0 mt-1">
                    @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            @endif

            @yield('content')
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer-tata pt-5 pb-3">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <h5 class="text-white fw-bold d-flex align-items-center mb-3">
                        <i class="bi bi-fire text-warning me-2"></i> {{ strtoupper($siteName) }}
                    </h5>
                    <p class="small">
                        Hệ thống thương mại điện tử chuyên cung cấp thức ăn nhanh chất lượng cao: Gà rán giòn rụm, Burger thơm ngon, Combo ưu đãi và dịch vụ đặt món giao hàng nhanh chóng tận nơi.
                    </p>
                    <p class="small mb-1"><i class="bi bi-geo-alt text-warning me-2"></i> Trụ sở: 123 Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP. HCM</p>
                    <p class="small mb-1"><i class="bi bi-telephone text-warning me-2"></i> Hotline: {{ $siteHotline }}</p>
                    <p class="small"><i class="bi bi-envelope text-warning me-2"></i> Email: {{ $siteEmail }}</p>
                </div>

                <div class="col-lg-2 col-md-6">
                    <h6 class="text-white fw-bold mb-3">Thực Đơn</h6>
                    <ul class="list-unstyled small">
                        <li class="mb-2"><a href="{{ route('products.index', ['danh-muc' => 'combo']) }}" class="text-secondary text-decoration-none">Combo Tiết Kiệm</a></li>
                        <li class="mb-2"><a href="{{ route('products.index', ['danh-muc' => 'ga-ran']) }}" class="text-secondary text-decoration-none">Chicken</a></li>
                        <li class="mb-2"><a href="{{ route('products.index', ['danh-muc' => 'burger-com']) }}" class="text-secondary text-decoration-none">Burger & Cơm</a></li>
                        <li class="mb-2"><a href="{{ route('products.index', ['danh-muc' => 'thuc-an-kem']) }}" class="text-secondary text-decoration-none">Thức Ăn Kèm</a></li>
                        <li class="mb-2"><a href="{{ route('products.index', ['danh-muc' => 'do-uong-trang-mieng']) }}" class="text-secondary text-decoration-none">Đồ Uống</a></li>
                    </ul>
                </div>

                <div class="col-lg-3 col-md-6">
                    <h6 class="text-white fw-bold mb-3">Chính Sách & Hỗ Trợ</h6>
                    <ul class="list-unstyled small">
                        <li class="mb-2"><a href="#" class="text-secondary text-decoration-none">Chính sách giao hàng</a></li>
                        <li class="mb-2"><a href="#" class="text-secondary text-decoration-none">Phương thức thanh toán COD & CK</a></li>
                        <li class="mb-2"><a href="#" class="text-secondary text-decoration-none">Chính sách bảo mật thông tin</a></li>
                        <li class="mb-2"><a href="#" class="text-secondary text-decoration-none">Quy định đổi trả / hủy đơn</a></li>
                    </ul>
                </div>

                <div class="col-lg-3 col-md-6">
                    <h6 class="text-white fw-bold mb-3">Phương Thức Thanh Toán</h6>
                    <div class="d-flex gap-2 flex-wrap">
                        <span class="badge bg-secondary p-2"><i class="bi bi-cash-coin me-1"></i> Tiền mặt (COD)</span>
                        <span class="badge bg-secondary p-2"><i class="bi bi-qr-code-scan me-1"></i> Chuyển khoản QR</span>
                    </div>
                </div>
            </div>

            @php
                $footerMapStore = \App\Models\Store::active()
                    ->whereNotNull('latitude')
                    ->whereNotNull('longitude')
                    ->first();
                $footerMapLat = $footerMapStore ? (float) $footerMapStore->latitude : 10.7745000;
                $footerMapLng = $footerMapStore ? (float) $footerMapStore->longitude : 106.7025000;
                $footerMapName = $footerMapStore?->name ?? 'TATA Fast Food - Quận 1, TP. HCM';
            @endphp

            <div class="mt-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <span class="small text-white fw-semibold">
                        <i class="bi bi-geo-alt-fill text-warning me-1"></i> Bản Đồ Cửa Hàng ({{ $footerMapName }})
                    </span>
                    <a href="https://www.google.com/maps/search/?api=1&query={{ $footerMapLat }},{{ $footerMapLng }}"
                       target="_blank"
                       rel="noopener"
                       class="small text-warning text-decoration-none">
                        Mở trên Google Maps <i class="bi bi-box-arrow-up-right ms-1"></i>
                    </a>
                </div>
                <div class="rounded-3 overflow-hidden border border-secondary shadow-sm">
                    <iframe src="https://maps.google.com/maps?q={{ $footerMapLat }},{{ $footerMapLng }}&z=15&output=embed"
                            title="Bản đồ cửa hàng TATA"
                            style="width: 100%; height: 220px; border: 0; display: block;"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            allowfullscreen></iframe>
                </div>
            </div>

            <hr class="border-secondary mt-4 mb-3">

            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center small text-secondary">
                <div>&copy; 2026 TATA Fast Food. Tất cả các quyền được bảo lưu.</div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        window.updateNavbarCartBadge = function (count) {
            const n = parseInt(count, 10) || 0;
            document.querySelectorAll('.navbar-cart-badge, #navbarCartBadge').forEach(badge => {
                badge.textContent = n;
                badge.classList.toggle('d-none', n <= 0);
            });
        };

        (function () {
            const input = document.getElementById('liveSearchInput');
            const box = document.getElementById('liveSearchResults');
            if (!input || !box) return;

            let timer = null;
            const liveUrl = "{{ route('products.live_search') }}";

            function esc(str) {
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            input.addEventListener('input', function () {
                const q = this.value.trim();
                clearTimeout(timer);
                if (q.length < 1) {
                    box.classList.add('d-none');
                    box.innerHTML = '';
                    return;
                }
                timer = setTimeout(async () => {
                    try {
                        const res = await fetch(liveUrl + '?q=' + encodeURIComponent(q), {
                            headers: { 'Accept': 'application/json' }
                        });
                        if (!res.ok) return;
                        const data = await res.json();
                        const items = data.items || [];
                        if (items.length === 0) {
                            box.innerHTML = '<div class="p-3 small text-muted text-center">Không tìm thấy món phù hợp.</div>';
                        } else {
                            box.innerHTML = items.map(item => `
                                <a href="${esc(item.url)}" class="d-flex align-items-center gap-2 p-2 text-decoration-none text-dark border-bottom">
                                    <img src="${esc(item.image)}" alt="" class="rounded-2 flex-shrink-0" style="width:42px;height:42px;object-fit:cover;">
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="fw-semibold small text-truncate">${esc(item.name)}</div>
                                        <div class="text-muted" style="font-size:0.75rem;">${esc(item.category)}</div>
                                    </div>
                                    <span class="fw-bold text-danger small text-nowrap">${esc(item.price_formatted)}</span>
                                </a>
                            `).join('') + `<a href="{{ route('products.search') }}?q=${encodeURIComponent(q)}" class="d-block text-center small fw-semibold text-tata py-2 text-decoration-none bg-light">Xem tất cả kết quả <i class="bi bi-arrow-right"></i></a>`;
                        }
                        box.classList.remove('d-none');
                    } catch (_) {}
                }, 220);
            });

            document.addEventListener('click', function (e) {
                if (!e.target.closest('#navbarSearchForm')) {
                    box.classList.add('d-none');
                }
            });
        })();
    </script>
    @stack('scripts')
</body>

</html>