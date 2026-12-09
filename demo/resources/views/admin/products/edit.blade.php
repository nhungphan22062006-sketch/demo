@extends('layouts.admin')

@section('title', 'Chỉnh Sửa Món Ăn - TATA Admin')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-9">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h4 class="fw-bold text-dark mb-4 border-bottom pb-2">Chỉnh Sửa Món: {{ $product->name }}</h4>

            <form action="{{ route('admin.products.update', $product->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Danh mục <span class="text-danger">*</span></label>
                        <select name="category_id" class="form-select" required>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Tên món ăn <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $product->name) }}" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold small">Slug đường dẫn</label>
                        <input type="text" name="slug" class="form-control font-monospace" value="{{ old('slug', $product->slug) }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Giá niêm yết (VNĐ) <span class="text-danger">*</span></label>
                        <input type="number" name="price" class="form-control" value="{{ old('price', (int)$product->price) }}" required min="0">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Giá khuyến mãi (VNĐ)</label>
                        <input type="number" name="sale_price" class="form-control" value="{{ old('sale_price', (int)$product->sale_price) }}" min="0">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Số lượng tồn kho <span class="text-danger">*</span></label>
                        <input type="number" name="stock_quantity" class="form-control @error('stock_quantity') is-invalid @enderror" value="{{ old('stock_quantity', (int)$product->stock_quantity) }}" required min="0">
                        @error('stock_quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold small">Hình ảnh món ăn (Lưu trữ qua Laravel Storage)</label>
                        <div class="border rounded-4 p-3 bg-light">
                            <div class="row g-3 align-items-center">
                                <div class="col-md-4 text-center">
                                    <img id="productImagePreview"
                                         src="{{ old('image', $product->image) ?: 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?w=600&auto=format&fit=crop&q=80' }}"
                                         alt="{{ $product->name }}"
                                         class="rounded-3 border bg-white shadow-sm"
                                         style="width: 100%; max-width: 220px; height: 150px; object-fit: cover;">
                                    <div class="small text-muted mt-1">Ảnh hiện tại / xem trước</div>
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label small fw-semibold mb-1">Chọn ảnh mới từ thiết bị (tùy chọn — bỏ trống để giữ ảnh hiện tại)</label>
                                    <input type="file" name="image_file" id="imageFileInput" class="form-control mb-2 @error('image_file') is-invalid @enderror" accept="image/jpeg,image/png,image/webp">
                                    @error('image_file')
                                        <div class="invalid-feedback d-block mb-2">{{ $message }}</div>
                                    @enderror
                                    <label class="form-label small text-muted mb-1">Hoặc đường dẫn / URL ảnh hiện tại</label>
                                    <input type="text" name="image" id="imageUrlInput" class="form-control form-control-sm @error('image') is-invalid @enderror" value="{{ old('image', $product->image) }}">
                                    <small class="text-muted d-block mt-1">Hỗ trợ JPG, JPEG, PNG, WebP (tối đa 4MB).</small>
                                    @if($product->image)
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" name="remove_image" value="1" id="removeProductImage">
                                            <label class="form-check-label small text-danger" for="removeProductImage">Xóa ảnh chính hiện tại</label>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <hr class="my-3">
                            <div>
                                <label class="form-label small fw-semibold mb-1">Ảnh bộ sưu tập bổ sung (tải thêm nhiều ảnh)</label>
                                <input type="file" name="gallery_files[]" id="galleryFilesInput" class="form-control form-control-sm @error('gallery_files.*') is-invalid @enderror" accept="image/jpeg,image/png,image/webp" multiple>
                                @error('gallery_files.*')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <div id="galleryPreview" class="d-flex flex-wrap gap-2 mt-2"></div>

                                @if($product->images->isNotEmpty())
                                    <div class="mt-3">
                                        <div class="small text-muted mb-2">Ảnh phụ hiện có (chọn để xóa khi lưu):</div>
                                        <div class="d-flex flex-wrap gap-3">
                                            @foreach($product->images as $img)
                                                <label class="d-flex flex-column align-items-center gap-1 border rounded-3 p-2 bg-white" style="cursor: pointer;">
                                                    <img src="{{ $img->image_path }}" alt="Ảnh phụ" class="rounded" style="width: 64px; height: 64px; object-fit: cover;">
                                                    <span class="small text-danger">
                                                        <input type="checkbox" name="remove_gallery_ids[]" value="{{ $img->id }}" class="form-check-input me-1">Xóa
                                                    </span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold small">Mô tả chi tiết món ăn</label>
                        <textarea name="description" class="form-control" rows="4">{{ old('description', $product->description) }}</textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Trạng thái kinh doanh</label>
                        <select name="status" class="form-select">
                            <option value="active" {{ old('status', $product->status) === 'active' ? 'selected' : '' }}>Đang bán (Hiển thị)</option>
                            <option value="inactive" {{ old('status', $product->status) === 'inactive' ? 'selected' : '' }}>Ngừng bán (Ẩn)</option>
                        </select>
                    </div>

                    <div class="col-md-6 d-flex align-items-center mt-4">
                        <div class="form-check form-switch fs-5">
                            <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="feat" {{ old('is_featured', $product->is_featured) ? 'checked' : '' }}>
                            <label class="form-check-label fs-6 fw-semibold" for="feat">Đánh dấu là món nổi bật (Hiển thị Trang Chủ)</label>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                    <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary rounded-pill px-4">Hủy bỏ</a>
                    <button type="submit" class="btn btn-danger rounded-pill px-5 fw-bold">Cập Nhật Món Ăn</button>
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
