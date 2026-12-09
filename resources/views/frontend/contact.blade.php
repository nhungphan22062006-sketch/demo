@extends('layouts.frontend')

@section('title', 'Cửa Hàng & Liên Hệ - TATA Fast Food')

@section('content')
<div class="row mb-4">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none">Trang chủ</a></li>
                <li class="breadcrumb-item active">Hệ thống cửa hàng &amp; Liên hệ</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row g-4 mb-5">
    <!-- Store Locations List + Weather & Map API -->
    <div class="col-lg-7">
        <h3 class="fw-bold text-dark mb-2"><i class="bi bi-geo-alt-fill text-danger me-2"></i> Hệ Thống Cửa Hàng TATA</h3>
        <p class="text-muted small mb-4">Theo dõi vị trí bản đồ và tình hình thời tiết tại từng chi nhánh để đặt món giao hàng thuận tiện nhất.</p>

        <div class="row g-3 mb-4">
            @foreach($stores as $index => $store)
                @php
                    $weather = $storeWeather[$store->id] ?? null;
                @endphp
                <div class="col-12">
                    <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                            <h5 class="fw-bold text-dark mb-0">{{ $store->name }}</h5>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                @if($weather)
                                    <span class="badge bg-light text-dark border py-1 px-2">
                                        <i class="bi {{ $weather['icon'] }} me-1"></i>
                                        {{ $weather['temperature'] }}°C · {{ $weather['label'] }}
                                    </span>
                                @endif
                                <span class="badge bg-success">Đang mở cửa</span>
                            </div>
                        </div>
                        <p class="text-secondary small mb-2"><i class="bi bi-pin-map text-danger me-1"></i> {{ $store->address }}</p>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small text-muted">
                            <div class="d-flex flex-wrap gap-3">
                                <span><i class="bi bi-telephone text-primary me-1"></i> Hotline: <strong>{{ $store->phone }}</strong></span>
                                <span><i class="bi bi-clock text-warning me-1"></i> {{ $store->opening_hours }}</span>
                            </div>
                            @if($store->latitude && $store->longitude)
                                <div class="d-flex gap-2">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger rounded-pill px-3"
                                            onclick="focusStoreMap({{ (float) $store->latitude }}, {{ (float) $store->longitude }}, @js($store->name))">
                                        <i class="bi bi-map me-1"></i> Xem bản đồ
                                    </button>
                                    <a href="https://www.google.com/maps/search/?api=1&query={{ $store->latitude }},{{ $store->longitude }}"
                                       target="_blank"
                                       rel="noopener"
                                       class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                                        <i class="bi bi-box-arrow-up-right me-1"></i> Google Maps
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @php
            $firstMapStore = $stores->first(fn ($s) => $s->latitude !== null && $s->longitude !== null);
        @endphp
        @if($firstMapStore)
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                    <div class="fw-bold small text-dark">
                        <i class="bi bi-pin-map-fill text-danger me-1"></i> Bản đồ chi nhánh: <span id="selectedStoreMapName">{{ $firstMapStore->name }}</span>
                    </div>
                    <span class="badge bg-light text-secondary border">Google Maps</span>
                </div>
                <div class="ratio ratio-16x9">
                    <iframe id="storeMapIframe"
                            src="https://maps.google.com/maps?q={{ $firstMapStore->latitude }},{{ $firstMapStore->longitude }}&z=15&output=embed"
                            style="border:0;"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            allowfullscreen></iframe>
                </div>
            </div>
        @endif
    </div>

    <!-- Contact Form -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 p-4">
            <h4 class="fw-bold text-dark mb-2"><i class="bi bi-envelope-fill text-warning me-2"></i> Gửi Ý Kiến Đóng Góp</h4>
            <p class="text-muted small mb-3">TATA luôn lắng nghe phản hồi của quý khách để nâng cao chất lượng món ăn và dịch vụ.</p>

            <form action="{{ route('contact.submit') }}" method="POST" novalidate>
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
                    <label class="form-label fw-semibold small">Số điện thoại</label>
                    <input type="text" name="phone" class="form-control" placeholder="0901234567" value="{{ old('phone') }}">
                    @error('phone')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Chủ đề</label>
                    <input type="text" name="subject" class="form-control" placeholder="Chất lượng phục vụ, hợp tác..." value="{{ old('subject') }}">
                    @error('subject')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold small">Nội dung phản hồi <span class="text-danger">*</span></label>
                    <textarea name="message" class="form-control" rows="4" placeholder="Nhập nội dung đóng góp của bạn..." required>{{ old('message') }}</textarea>
                    @error('message')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>

                <button type="submit" class="btn btn-tata btn-lg rounded-pill w-100 fw-bold">
                    <i class="bi bi-send-fill me-1"></i> Gửi Tin Nhắn
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function focusStoreMap(lat, lng, name) {
        const iframe = document.getElementById('storeMapIframe');
        const label = document.getElementById('selectedStoreMapName');
        if (iframe) {
            iframe.src = `https://maps.google.com/maps?q=${encodeURIComponent(lat + ',' + lng)}&z=15&output=embed`;
        }
        if (label && name) {
            label.textContent = name;
        }
    }
</script>
@endpush
