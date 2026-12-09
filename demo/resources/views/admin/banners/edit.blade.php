@extends('layouts.admin')

@section('title', 'Chỉnh Sửa Banner - TATA Admin')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-9">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h4 class="fw-bold text-dark mb-4 border-bottom pb-2">Chỉnh Sửa Banner</h4>

            <form action="{{ route('admin.banners.update', $banner->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold small">Tiêu đề Banner <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" value="{{ old('title', $banner->title) }}" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold small d-block">Ảnh hiện tại</label>
                        <img src="{{ $banner->image }}" alt="{{ $banner->title }}" class="rounded-3 border mb-2" style="max-height: 150px; object-fit: cover;">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Tải ảnh mới thay thế (Tùy chọn)</label>
                        <input type="file" name="image_file" class="form-control" accept="image/*">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Hoặc đường dẫn / URL ảnh</label>
                        <input type="text" name="image" class="form-control" value="{{ old('image', $banner->image) }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Đường dẫn khi nhấn nút</label>
                        <input type="text" name="link" class="form-control" value="{{ old('link', $banner->link) }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Thứ tự hiển thị</label>
                        <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', $banner->sort_order) }}" min="0">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Trạng thái</label>
                        <select name="status" class="form-select">
                            <option value="active" {{ old('status', $banner->status) === 'active' ? 'selected' : '' }}>Đang bật</option>
                            <option value="inactive" {{ old('status', $banner->status) === 'inactive' ? 'selected' : '' }}>Đang tắt</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Bắt đầu hiển thị</label>
                        <input type="datetime-local" name="start_at" class="form-control" value="{{ old('start_at', $banner->start_at?->format('Y-m-d\TH:i')) }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Kết thúc hiển thị</label>
                        <input type="datetime-local" name="end_at" class="form-control" value="{{ old('end_at', $banner->end_at?->format('Y-m-d\TH:i')) }}">
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                    <a href="{{ route('admin.banners.index') }}" class="btn btn-outline-secondary rounded-pill px-4">Hủy bỏ</a>
                    <button type="submit" class="btn btn-danger rounded-pill px-5 fw-bold">Cập Nhật Banner</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
