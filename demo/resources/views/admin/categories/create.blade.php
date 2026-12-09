@extends('layouts.admin')

@section('title', 'Thêm Danh Mục Món - TATA Admin')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h4 class="fw-bold text-dark mb-4 border-bottom pb-2">Thêm Danh Mục Mới</h4>

            <form action="{{ route('admin.categories.store') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Tên danh mục <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="Ví dụ: Gà Rán Giòn Cay" value="{{ old('name') }}" required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Slug đường dẫn (Để trống sẽ tự tạo)</label>
                    <input type="text" name="slug" class="form-control font-monospace" placeholder="ga-ran-gion-cay" value="{{ old('slug') }}">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Mô tả danh mục</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Mô tả tóm tắt...">{{ old('description') }}</textarea>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Thứ tự hiển thị</label>
                        <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', 0) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Trạng thái</label>
                        <select name="status" class="form-select">
                            <option value="active" {{ old('status') === 'active' ? 'selected' : '' }}>Hoạt động (Hiển thị)</option>
                            <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Ẩn</option>
                        </select>
                    </div>
                </div>

                <div class="d-flex justify-content-between">
                    <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary rounded-pill px-4">Hủy bỏ</a>
                    <button type="submit" class="btn btn-danger rounded-pill px-5 fw-bold">Lưu Danh Mục</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
