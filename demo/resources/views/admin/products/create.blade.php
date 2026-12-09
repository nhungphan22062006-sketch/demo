@extends('layouts.admin')

@section('title', 'Thêm Món Ăn Mới - TATA Admin')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-9">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h4 class="fw-bold text-dark mb-4 border-bottom pb-2">Thêm Món Ăn Mới Vào Thực Đơn</h4>

            <form action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Danh mục <span class="text-danger">*</span></label>
                        <select name="category_id" class="form-select" required>
                            <option value="">-- Chọn danh mục món --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Tên món ăn <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="Ví dụ: Gà Giòn Sốt Cay" value="{{ old('name') }}" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold small">Slug đường dẫn (Để trống sẽ tự tạo)</label>
                        <input type="text" name="slug" class="form-control font-monospace" placeholder="ga-gion-sot-cay" value="{{ old('slug') }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Giá niêm yết (VNĐ) <span class="text-danger">*</span></label>
                        <input type="number" name="price" class="form-control" placeholder="35000" value="{{ old('price') }}" required min="0">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Giá khuyến mãi (VNĐ)</label>
                        <input type="number" name="sale_price" class="form-control" placeholder="Để trống nếu không giảm" value="{{ old('sale_price') }}" min="0">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Số lượng tồn kho <span class="text-danger">*</span></label>
                        <input type="number" name="stock_quantity" class="form-control @error('stock_quantity') is-invalid @enderror" value="{{ old('stock_quantity', 100) }}" required min="0">
                        @error('stock_quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold small">Hình ảnh món ăn (Lưu trữ qua Laravel Storage)</label>
                        <div class="border rounded-4 p-3 bg-light">
                            <div class="row g-3 align-items-center">
                                <div class="col-md-4 text-center">
                                    <img id="productImagePreview"
                                         src="{{ old('image') ?: 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?w=600&auto=format&fit=crop&q=80' }}"
                                         alt="Xem trước ảnh món ăn"
                                         class="rounded-3 border bg-white shadow-sm"
                                         style="width: 100%; max-width: 220px; height: 150px; object-fit: cover;">
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label small fw-semibold mb-1">Tải ảnh chính từ thiết bị (JPG, PNG, WebP - tối đa 4MB)</label>
                                    <input type="file" name="image_file" id="imageFileInput" class="form-control mb-2 @error('image_file') is-invalid @enderror" accept="image/jpeg,image/png,image/webp">
                                    @error('image_file')
                                        <div class="invalid-feedback d-block mb-2">{{ $message }}</div>
                                    @enderror
                                    <label class="form-label small text-muted mb-1">Hoặc nhập đường dẫn / URL ảnh (tùy chọn)</label>
                                    <input type="text" name="image" id="imageUrlInput" class="form-control form-control-sm @error('image') is-invalid @enderror" placeholder="/images/products/ten-mon.jpg hoặc https://..." value="{{ old('image') }}">
                                </div>
                            </div>

                            <hr class="my-3">
                            <div>
                                <label class="form-label small fw-semibold mb-1">Ảnh bộ sưu tập bổ sung (tùy chọn, chọn nhiều ảnh)</label>
                                <input type="file" name="gallery_files[]" id="galleryFilesInput" class="form-control form-control-sm @error('gallery_files.*') is-invalid @enderror" accept="image/jpeg,image/png,image/webp" multiple>
                                @error('gallery_files.*')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <div id="galleryPreview" class="d-flex flex-wrap gap-2 mt-2"></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold small">Mô tả chi tiết món ăn</label>
                        <textarea name="description" class="form-control" rows="4" placeholder="Mô tả hương vị, nguyên liệu, khẩu phần...">{{ old('description') }}</textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Trạng thái kinh doanh</label>
                        <select name="status" class="form-select">
                            <option value="active" {{ old('status') === 'active' ? 'selected' : '' }}>Đang bán (Hiển thị)</option>
                            <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Ngừng bán (Ẩn)</option>
                        </select>
                    </div>

                    <div class="col-md-6 d-flex align-items-center mt-4">
                        <div class="form-check form-switch fs-5">
                            <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="feat" {{ old('is_featured') ? 'checked' : '' }}>
                            <label class="form-check-label fs-6 fw-semibold" for="feat">Đánh dấu là món nổi bật (Hiển thị Trang Chủ)</label>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                    <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary rounded-pill px-4">Hủy bỏ</a>
                    <button type="submit" class="btn btn-danger rounded-pill px-5 fw-bold">Lưu Món Ăn</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const fileInput = document.getElementById('imageFileInput');
        const urlInput = document.getElementById('imageUrlInput');
        const preview = document.getElementById('productImagePreview');

        if (fileInput && preview) {
            fileInput.addEventListener('change', function () {
                const file = this.files && this.files[0];
                if (file) {
                    preview.src = URL.createObjectURL(file);
                }
            });
        }
        if (urlInput && preview) {
            urlInput.addEventListener('input', function () {
                if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
                    const val = this.value.trim();
                    if (val) preview.src = val;
                }
            });
        }

        const galleryInput = document.getElementById('galleryFilesInput');
        const galleryPreview = document.getElementById('galleryPreview');
        if (galleryInput && galleryPreview) {
            galleryInput.addEventListener('change', function () {
                galleryPreview.innerHTML = '';
                Array.from(this.files || []).forEach(file => {
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.className = 'rounded border bg-white';
                    img.style.width = '64px';
                    img.style.height = '64px';
                    img.style.objectFit = 'cover';
                    galleryPreview.appendChild(img);
                });
            });
        }
    })();
</script>
@endpush
