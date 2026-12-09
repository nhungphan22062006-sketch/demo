@extends('layouts.admin')

@section('title', 'Quản Lý Nhân Sự & Phân Quyền - TATA Admin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">Nhân Sự &amp; Tài Khoản Quản Trị</h3>
        <p class="text-secondary small mb-0">Quản lý tài khoản Admin và Nhân viên (Staff) vận hành Kênh Quản Trị.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('admin.staff.index') }}" class="btn btn-sm {{ !request()->boolean('trashed') ? 'btn-dark' : 'btn-outline-dark' }} rounded-pill px-3">
            Đang hoạt động
        </a>
        <a href="{{ route('admin.staff.index', ['trashed' => 1]) }}" class="btn btn-sm {{ request()->boolean('trashed') ? 'btn-secondary' : 'btn-outline-secondary' }} rounded-pill px-3">
            <i class="bi bi-trash3 me-1"></i> Đã xóa mềm
        </a>
        <a href="{{ route('admin.staff.create') }}" class="btn btn-danger btn-sm fw-bold rounded-pill px-4">
            <i class="bi bi-person-plus me-1"></i> Thêm Nhân Sự
        </a>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
    <form action="{{ route('admin.staff.index') }}" method="GET" class="row g-2 align-items-center">
        @if(request()->boolean('trashed'))
            <input type="hidden" name="trashed" value="1">
        @endif
        <div class="col-md-5">
            <input type="text" name="q" class="form-control" placeholder="Tìm theo tên, email, SĐT..." value="{{ request('q') }}">
        </div>
        <div class="col-md-3">
            <select name="role" class="form-select">
                <option value="">Tất cả vai trò</option>
                <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                <option value="staff" {{ request('role') === 'staff' ? 'selected' : '' }}>Staff (Nhân viên)</option>
            </select>
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select">
                <option value="">Trạng thái</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Hoạt động</option>
                <option value="banned" {{ request('status') === 'banned' ? 'selected' : '' }}>Đã khóa</option>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-dark w-100 fw-bold">Lọc</button>
        </div>
    </form>
</div>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th class="ps-3 py-3">Họ và tên</th>
                    <th class="py-3">Email</th>
                    <th class="py-3">Số điện thoại</th>
                    <th class="py-3 text-center">Vai trò</th>
                    <th class="py-3 text-center">Trạng thái</th>
                    <th class="py-3 text-end pe-3">Hành động</th>
                </tr>
            </thead>
            <tbody>
                @forelse($staffMembers as $member)
                    <tr>
                        <td class="ps-3 py-3 fw-bold">
                            {{ $member->name }}
                            @if(Auth::id() === $member->id)
                                <span class="badge bg-light text-primary border ms-1">Bạn</span>
                            @endif
                        </td>
                        <td>{{ $member->email }}</td>
                        <td>{{ $member->phone ?: '-' }}</td>
                        <td class="text-center">
                            <span class="badge {{ $member->role === 'admin' ? 'bg-danger' : 'bg-primary' }} text-uppercase px-3 py-2">
                                {{ $member->role }}
                            </span>
                        </td>
                        <td class="text-center">
                            @if($member->trashed())
                                <span class="badge bg-dark">Đã xóa mềm</span>
                            @else
                                <span class="badge {{ $member->status === 'active' ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $member->status === 'active' ? 'Hoạt động' : 'Đã khóa' }}
                                </span>
                            @endif
                        </td>
                        <td class="text-end pe-3">
                            <div class="d-inline-flex gap-2">
                                @if($member->trashed())
                                    <form action="{{ route('admin.staff.restore', $member->id) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-3">
                                            <i class="bi bi-arrow-counterclockwise me-1"></i> Khôi phục
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ route('admin.staff.edit', $member->id) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                        <i class="bi bi-pencil"></i> Sửa
                                    </a>
                                    @if(Auth::id() !== $member->id)
                                        <form action="{{ route('admin.staff.toggle', $member->id) }}" method="POST" onsubmit="return confirm('Bạn có chắc muốn đổi trạng thái tài khoản nhân sự này?')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm {{ $member->status === 'active' ? 'btn-outline-warning' : 'btn-outline-success' }} rounded-pill px-3">
                                                {{ $member->status === 'active' ? 'Khóa' : 'Mở khóa' }}
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.staff.destroy', $member->id) }}" method="POST" onsubmit="return confirm('Bạn có chắc muốn xóa mềm tài khoản nhân sự này?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Không tìm thấy tài khoản nhân sự nào.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">
        {{ $staffMembers->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
