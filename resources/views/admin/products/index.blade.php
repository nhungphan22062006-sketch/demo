@extends('layouts.admin')

@section('title', 'Quản Lý Sản Phẩm - TATA Admin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">Quản Lý Món Ăn</h3>
        <p class="text-secondary small mb-0">Thêm mới, sửa giá, cập nhật trạng thái hoặc xóa mềm/khôi phục món ăn.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('admin.products.index') }}" class="btn btn-sm {{ !request()->boolean('trashed') ? 'btn-dark' : 'btn-outline-dark' }} rounded-pill px-3">
            Đang hoạt động
        </a>
        <a href="{{ route('admin.products.index', ['trashed' => 1]) }}" class="btn btn-sm {{ request()->boolean('trashed') ? 'btn-secondary' : 'btn-outline-secondary' }} rounded-pill px-3">
            <i class="bi bi-trash3 me-1"></i> Đã xóa mềm
        </a>
        <a href="{{ route('admin.products.create') }}" class="btn btn-danger btn-sm fw-bold rounded-pill px-4">
            <i class="bi bi-plus-circle me-1"></i> Thêm Món Mới
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
    <form action="{{ route('admin.products.index') }}" method="GET" class="row g-2 align-items-center">
        @if(request()->boolean('trashed'))
            <input type="hidden" name="trashed" value="1">
        @endif
        <div class="col-md-4">
            <input type="text" name="q" class="form-control" placeholder="Tìm tên món ăn..." value="{{ request('q') }}">
        </div>
        <div class="col-md-2">
            <select name="category_id" class="form-select">
                <option value="">Tất cả danh mục</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select">
                <option value="">Trạng thái</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Đang bán</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Ngừng bán</option>
            </select>
        </div>
        <div class="col-md-2">
            <select name="stock" class="form-select">
                <option value="">Tất cả tồn kho</option>
                <option value="in_stock" {{ request('stock') === 'in_stock' ? 'selected' : '' }}>Còn nhiều (&gt;10)</option>
                <option value="low_stock" {{ request('stock') === 'low_stock' ? 'selected' : '' }}>Sắp hết (1-10)</option>
                <option value="out_of_stock" {{ request('stock') === 'out_of_stock' ? 'selected' : '' }}>Hết hàng (0)</option>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-dark w-100 fw-bold">Lọc Dữ Liệu</button>
        </div>
    </form>
</div>

<!-- Products Table -->
<div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th class="ps-3 py-3">Món ăn</th>
                    <th class="py-3">Danh mục</th>
                    <th class="py-3 text-end">Giá niêm yết</th>
                    <th class="py-3 text-end">Giá khuyến mãi</th>
                    <th class="py-3 text-center">Tồn kho</th>
                    <th class="py-3 text-center">Nổi bật</th>
                    <th class="py-3 text-center">Trạng thái</th>
                    <th class="py-3 text-end pe-3">Hành động</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $product)
                    <tr>
                        <td class="ps-3 py-3">
                            <div class="d-flex align-items-center">
                                <img src="{{ $product->image ?: 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?w=600&auto=format&fit=crop&q=80' }}"
                                     class="rounded-3 me-3" style="width: 50px; height: 50px; object-fit: cover;" alt="">
                                <div>
                                    <div class="fw-bold">{{ $product->name }}</div>
                                    <small class="text-muted font-monospace">{{ $product->slug }}</small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $product->category?->name ?? 'Chưa phân loại' }}</span>
                        </td>
                        <td class="text-end fw-bold">{{ number_format($product->price) }}đ</td>
                        <td class="text-end">
                            @if($product->sale_price)
                                <span class="fw-bold text-danger">{{ number_format($product->sale_price) }}đ</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <div class="mb-1">
                                @if($product->stock_quantity <= 0)
                                    <span class="badge bg-danger">Hết hàng (0)</span>
                                @elseif($product->stock_quantity <= 10)
                                    <span class="badge bg-warning text-dark">Sắp hết ({{ $product->stock_quantity }})</span>
                                @else
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Còn {{ $product->stock_quantity }}</span>
                                @endif
                            </div>
                            <form action="{{ route('admin.products.update_stock', $product->id) }}" method="POST" class="d-inline-flex align-items-center gap-1 justify-content-center">
                                @csrf
                                @method('PATCH')
                                <input type="number" name="stock_quantity" value="{{ $product->stock_quantity }}" min="0" max="100000" class="form-control form-control-sm text-center" style="width: 72px;">
                                <button type="submit" class="btn btn-sm btn-outline-dark" title="Lưu tồn kho">
                                    <i class="bi bi-check-lg"></i>
                                </button>
                            </form>
                        </td>
                        <td class="text-center">
                            @if($product->is_featured)
                                <span class="badge bg-warning text-dark"><i class="bi bi-star-fill"></i> Có</span>
                            @else
                                <span class="text-muted small">Không</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($product->trashed())
                                <span class="badge bg-dark">Đã xóa mềm</span>
                            @else
                                <form action="{{ route('admin.products.toggle', $product->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm badge {{ $product->status === 'active' ? 'bg-success' : 'bg-secondary' }} border-0 py-2 px-3">
                                        {{ $product->status === 'active' ? 'Đang bán' : 'Ngừng bán' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                        <td class="text-end pe-3">
                            <div class="d-inline-flex gap-2">
                                @if($product->trashed())
                                    <form action="{{ route('admin.products.restore', $product->id) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-3">
                                            <i class="bi bi-arrow-counterclockwise me-1"></i> Khôi phục
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ route('admin.products.edit', $product->id) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('admin.products.destroy', $product->id) }}" method="POST" onsubmit="return confirm('Bạn có chắc muốn xóa món này (xóa mềm bảo lưu đơn)?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Không tìm thấy món ăn nào.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">
        {{ $products->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
