@extends('layouts.admin')

@section('title', 'Quản Lý Danh Mục Món - TATA Admin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">Danh Mục Món Ăn</h3>
        <p class="text-secondary small mb-0">Quản lý các nhóm danh mục thực đơn của website TATA.</p>
    </div>
    <a href="{{ route('admin.categories.create') }}" class="btn btn-danger fw-bold rounded-pill px-4">
        <i class="bi bi-plus-circle me-1"></i> Thêm Danh Mục
    </a>
</div>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th class="ps-3 py-3">Tên danh mục</th>
                    <th class="py-3">Slug đường dẫn</th>
                    <th class="py-3 text-center">Số lượng món</th>
                    <th class="py-3 text-center">Thứ tự</th>
                    <th class="py-3 text-center">Trạng thái</th>
                    <th class="py-3 text-end pe-3">Hành động</th>
                </tr>
            </thead>
            <tbody>
                @forelse($categories as $category)
                    <tr>
                        <td class="ps-3 py-3 fw-bold">{{ $category->name }}</td>
                        <td class="text-muted font-monospace small">{{ $category->slug }}</td>
                        <td class="text-center">
                            <span class="badge bg-secondary rounded-pill px-3">{{ $category->products_count }}</span>
                        </td>
                        <td class="text-center">{{ $category->sort_order }}</td>
                        <td class="text-center">
                            <span class="badge {{ $category->status === 'active' ? 'bg-success' : 'bg-danger' }}">
                                {{ $category->status === 'active' ? 'Hiển thị' : 'Ẩn' }}
                            </span>
                        </td>
                        <td class="text-end pe-3">
                            <div class="d-inline-flex gap-2">
                                <a href="{{ route('admin.categories.edit', $category->id) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                    <i class="bi bi-pencil"></i> Sửa
                                </a>
                                <form action="{{ route('admin.categories.destroy', $category->id) }}" method="POST" onsubmit="return confirm('Bạn có chắc muốn xóa danh mục này?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                        <i class="bi bi-trash"></i> Xóa
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Chưa có danh mục nào.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">
        {{ $categories->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
