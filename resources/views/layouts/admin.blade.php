<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Panel - TATA Fast Food')</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Google Fonts: Be Vietnam Pro -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --sidebar-width: 265px;
            --primary-color: #e31837;
        }
        body {
            background-color: #f3f4f6;
            font-family: system-ui, -apple-system, sans-serif;
            min-height: 100vh;
            overflow-x: clip;
        }
        a:focus-visible,
        button:focus-visible,
        input:focus-visible,
        select:focus-visible,
        textarea:focus-visible {
            outline: 2px solid var(--primary-color);
            outline-offset: 2px;
        }
        #sidebar {
            width: var(--sidebar-width);
            min-height: 100vh;
            background-color: #111827;
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            overflow-y: auto;
            z-index: 1040;
            transition: transform 0.25s ease;
        }
        #sidebar .nav-link {
            color: #9ca3af;
            padding: 0.65rem 1rem;
            border-radius: 8px;
            margin: 0.15rem 0.5rem;
            font-weight: 500;
            display: flex;
            align-items: center;
        }
        #sidebar .nav-link:hover, #sidebar .nav-link.active {
            color: #fff;
            background-color: rgba(227, 24, 55, 0.85);
        }
        #sidebar .nav-link i {
            font-size: 1.15rem;
            margin-right: 0.7rem;
        }
        #main-content {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            min-width: 0;
            display: flex;
            flex-direction: column;
            transition: margin-left 0.25s ease;
        }
        .sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.45);
            z-index: 1035;
        }
        .sidebar-backdrop.show {
            display: block;
        }
        @media (max-width: 991.98px) {
            #sidebar {
                transform: translateX(-100%);
            }
            #sidebar.show {
                transform: translateX(0);
            }
            #main-content {
                margin-left: 0;
            }
        }
        .admin-topbar {
            background-color: #fff;
            border-bottom: 1px solid #e5e7eb;
            padding: 0.75rem 1rem;
        }
        @media (min-width: 768px) {
            .admin-topbar {
                padding: 0.75rem 1.5rem;
            }
        }
        .stat-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-2px);
        }
    </style>
    @stack('styles')
</head>
<body>
    @php
        $pendingCount = \App\Models\Order::where('order_status', \App\Models\Order::STATUS_PENDING)->count();
        $unreadContactsCount = \App\Models\Contact::where('status', 'unread')->count();
        $lowStockCount = \App\Models\Product::where('stock_quantity', '<=', 10)->count();
        $unrepliedReviewsCount = \App\Models\Review::whereNull('admin_reply')->count();
        $unrepliedFeedbacksCount = \App\Models\OrderFeedback::whereNull('admin_reply')->count();
        $unreadChatMessagesCount = \App\Models\ChatMessage::where('sender_type', \App\Models\ChatMessage::SENDER_CUSTOMER)
            ->where('is_read', false)
            ->count();
    @endphp

    <div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleAdminSidebar()"></div>

    <!-- Sidebar -->
    <aside id="sidebar">
        <div class="px-4 py-3 border-bottom border-secondary d-flex align-items-center justify-content-between">
            <a href="{{ route('admin.dashboard') }}" class="text-white text-decoration-none fw-bold fs-5 d-flex align-items-center">
                <i class="bi bi-fire text-warning me-2 fs-4"></i> TATA ADMIN
            </a>
            <button type="button" class="btn btn-sm btn-outline-secondary d-lg-none text-white border-0" onclick="toggleAdminSidebar()">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="p-2 pb-4">
            <small class="text-uppercase text-secondary fw-bold px-3 mt-2 d-block" style="font-size: 0.72rem;">Tổng quan &amp; Vận hành</small>
            <ul class="nav flex-column mt-1">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}" href="{{ route('admin.orders.index') }}">
                        <i class="bi bi-receipt"></i> Đơn hàng
                        @if($pendingCount > 0)
                            <span class="badge bg-danger ms-auto">{{ $pendingCount }}</span>
                        @endif
                    </a>
                </li>
                @if(Auth::user()->isAdmin())
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.contacts.*') ? 'active' : '' }}" href="{{ route('admin.contacts.index') }}">
                            <i class="bi bi-chat-dots"></i> Liên hệ &amp; Phản hồi
                            @if($unreadContactsCount > 0)
                                <span class="badge bg-warning text-dark ms-auto">{{ $unreadContactsCount }}</span>
                            @endif
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.chats.*') ? 'active' : '' }}" href="{{ route('admin.chats.index') }}">
                            <i class="bi bi-chat-left-text"></i> Chat trực tuyến
                            @if($unreadChatMessagesCount > 0)
                                <span class="badge bg-danger ms-auto">{{ $unreadChatMessagesCount }}</span>
                            @endif
                        </a>
                    </li>
                @endif
            </ul>

            @if(Auth::user()->isAdmin())
                <small class="text-uppercase text-secondary fw-bold px-3 mt-3 d-block" style="font-size: 0.72rem;">Thực đơn &amp; Cửa hàng</small>
                <ul class="nav flex-column mt-1">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.products.*') && request('stock') !== 'low_stock' ? 'active' : '' }}" href="{{ route('admin.products.index') }}">
                            <i class="bi bi-box-seam"></i> Sản phẩm (Món ăn)
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.products.*') && request('stock') === 'low_stock' ? 'active' : '' }}" href="{{ route('admin.products.index', ['stock' => 'low_stock']) }}">
                            <i class="bi bi-boxes"></i> Tồn kho sản phẩm
                            @if($lowStockCount > 0)
                                <span class="badge bg-warning text-dark ms-auto">{{ $lowStockCount }}</span>
                            @endif
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}" href="{{ route('admin.categories.index') }}">
                            <i class="bi bi-tags"></i> Danh mục món
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.stores.*') ? 'active' : '' }}" href="{{ route('admin.stores.index') }}">
                            <i class="bi bi-shop"></i> Cửa hàng / Chi nhánh
                        </a>
                    </li>
                </ul>

                <small class="text-uppercase text-secondary fw-bold px-3 mt-3 d-block" style="font-size: 0.72rem;">Marketing &amp; Khách hàng</small>
                <ul class="nav flex-column mt-1">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.coupons.*') ? 'active' : '' }}" href="{{ route('admin.coupons.index') }}">
                            <i class="bi bi-ticket-perforated"></i> Mã giảm giá
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.banners.*') ? 'active' : '' }}" href="{{ route('admin.banners.index') }}">
                            <i class="bi bi-images"></i> Banner quảng cáo
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.reviews.*') ? 'active' : '' }}" href="{{ route('admin.reviews.index') }}">
                            <i class="bi bi-star-half"></i> Đánh giá món ăn
                            @if($unrepliedReviewsCount > 0)
                                <span class="badge bg-info text-dark ms-auto">{{ $unrepliedReviewsCount }}</span>
                            @endif
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.order_feedbacks.*') ? 'active' : '' }}" href="{{ route('admin.order_feedbacks.index') }}">
                            <i class="bi bi-chat-square-heart"></i> Feedback đơn hàng
                            @if($unrepliedFeedbacksCount > 0)
                                <span class="badge bg-info text-dark ms-auto">{{ $unrepliedFeedbacksCount }}</span>
                            @endif
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.customers.*') ? 'active' : '' }}" href="{{ route('admin.customers.index') }}">
                            <i class="bi bi-people"></i> Khách hàng
                        </a>
                    </li>
                </ul>
            @endif

            @if(Auth::user()->isAdmin())
                <small class="text-uppercase text-secondary fw-bold px-3 mt-3 d-block" style="font-size: 0.72rem;">Hệ thống &amp; Phân quyền</small>
                <ul class="nav flex-column mt-1">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.staff.*') ? 'active' : '' }}" href="{{ route('admin.staff.index') }}">
                            <i class="bi bi-person-badge"></i> Nhân sự &amp; Admin
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.index') }}">
                            <i class="bi bi-gear"></i> Cài đặt hệ thống
                        </a>
                    </li>
                </ul>
            @endif

            <div class="mt-4 px-3">
                <a href="{{ route('home') }}" target="_blank" class="btn btn-outline-warning btn-sm w-100">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Xem Website Khách
                </a>
            </div>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div id="main-content">
        <!-- Top bar -->
        <header class="admin-topbar d-flex flex-wrap justify-content-between align-items-center gap-2 sticky-top">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <button type="button" class="btn btn-outline-secondary btn-sm d-lg-none" onclick="toggleAdminSidebar()" aria-label="Mở menu quản trị">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="fw-semibold text-secondary text-truncate">
                    Kênh Quản Trị Thương Mại Điện Tử TATA
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 gap-md-3 ms-auto">
                <div class="d-flex align-items-center">
                    <div class="me-2 text-end">
                        <div class="fw-bold small text-truncate" style="max-width: 140px;">{{ Auth::user()->name }}</div>
                        <span class="badge bg-primary text-uppercase">{{ Auth::user()->role }}</span>
                    </div>
                    <i class="bi bi-person-circle fs-3 text-secondary d-none d-sm-inline"></i>
                </div>

                <form action="{{ route('admin.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-box-arrow-right"></i> <span class="d-none d-sm-inline">Đăng xuất</span>
                    </button>
                </form>
            </div>
        </header>

        <!-- Body -->
        <main class="p-3 p-md-4 flex-grow-1">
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
        </main>

        <footer class="bg-white border-top py-3 px-4 text-center text-muted small">
            &copy; {{ date('Y') }} TATA Fast Food Admin Channel.
        </footer>
    </div>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleAdminSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
            document.getElementById('sidebarBackdrop').classList.toggle('show');
        }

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
    @stack('scripts')
</body>
</html>
