@extends('layouts.admin')

@section('title', 'Thêm Banner Mới - TATA Admin')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-9">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h4 class="fw-bold text-dark mb-4 border-bottom pb-2">Thêm Banner Quảng Cáo Mới</h4>

            <form action="{{ route('admin.banners.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold small">Tiêu đề Banner <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" placeholder="Ví dụ: Ưu đãi Combo Gà Giòn Cuối Tuần" value="{{ old('title') }}" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Tải ảnh từ máy tính</label>
                        <input type="file" name="image_file" class="form-control" accept="image/*">
                        <small class="text-muted">Hỗ trợ JPG, PNG, WebP (tối đa 4MB).</small>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Hoặc nhập đường dẫn / URL ảnh</label>
                        <input type="text" name="image" class="form-control" placeholder="/images/banners/banner-1.jpg hoặc https://..." value="{{ old('image') }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Đường dẫn khi nhấn nút</label>
                        <input type="text" name="link" class="form-control" placeholder="/san-pham" value="{{ old('link') }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Thứ tự hiển thị</label>
                        <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', 0) }}" min="0">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Trạng thái</label>
                        <select name="status" class="form-select">
                            <option value="active" {{ old('status') === 'active' ? 'selected' : '' }}>Đang bật</option>
                            <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Đang tắt</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Bắt đầu hiển thị (Tùy chọn)</label>
                        <input type="datetime-local" name="start_at" class="form-control" value="{{ old('start_at') }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Kết thúc hiển thị (Tùy chọn)</label>
                        <input type="datetime-local" name="end_at" class="form-control" value="{{ old('end_at') }}">
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                    <a href="{{ route('admin.banners.index') }}" class="btn btn-outline-secondary rounded-pill px-4">Hủy bỏ</a>
                    <button type="submit" class="btn btn-danger rounded-pill px-5 fw-bold">Lưu Banner</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
