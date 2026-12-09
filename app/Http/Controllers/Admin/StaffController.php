<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StaffRequest;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLogService
    ) {
    }

    public function index(Request $request): View
    {
        $query = User::whereIn('role', ['admin', 'staff']);

        if ($request->boolean('trashed')) {
            $query->onlyTrashed();
        }

        if ($request->filled('q')) {
            $keyword = trim((string) $request->input('q'));
            $query->where(function ($q) use ($keyword): void {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('email', 'like', "%{$keyword}%")
                    ->orWhere('phone', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $staffMembers = $query->latest()->paginate(15)->withQueryString();

        return view('admin.staff.index', compact('staffMembers'));
    }

    public function create(): View
    {
        return view('admin.staff.create');
    }

    public function store(StaffRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['password'] = Hash::make($data['password']);

        User::create($data);

        return redirect()->route('admin.staff.index')->with('success', 'Tạo tài khoản nhân sự quản trị thành công.');
    }

    public function edit(User $staff): View
    {
        abort_if($staff->isCustomer(), 404);

        return view('admin.staff.edit', compact('staff'));
    }

    public function update(StaffRequest $request, User $staff): RedirectResponse
    {
        abort_if($staff->isCustomer(), 404);

        $data = $request->validated();

        // Prevent logged-in admin from locking or demoting their own active account
        if ($request->user()->id === $staff->id) {
            if ($data['role'] !== 'admin') {
                return back()->withInput()->with('error', 'Không thể tự hạ quyền tài khoản Admin đang đăng nhập.');
            }
            if ($data['status'] !== 'active') {
                return back()->withInput()->with('error', 'Không thể tự khóa tài khoản Admin đang đăng nhập.');
            }
        }

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $staff->update($data);

        return redirect()->route('admin.staff.index')->with('success', 'Cập nhật tài khoản nhân sự thành công.');
    }

    public function toggleStatus(Request $request, User $staff): RedirectResponse
    {
        abort_if($staff->isCustomer(), 403);

        if ($request->user()->id === $staff->id) {
            return back()->with('error', 'Không thể tự khóa tài khoản đang đăng nhập.');
        }

        $staff->status = ($staff->status === 'active') ? 'banned' : 'active';
        $staff->save();

        if ($staff->status !== 'active') {
            DB::table('sessions')->where('user_id', $staff->id)->delete();
        }

        $this->auditLogService->record('staff.status_toggled', $staff, ['status' => $staff->status]);

        $action = ($staff->status === 'banned') ? 'Khóa' : 'Kích hoạt lại';

        return back()->with('success', "Đã {$action} tài khoản {$staff->email} thành công.");
    }

    public function destroy(Request $request, User $staff): RedirectResponse
    {
        abort_if($staff->isCustomer(), 403);

        if ($request->user()->id === $staff->id) {
            return back()->with('error', 'Không thể tự xóa tài khoản đang đăng nhập.');
        }

        $staff->delete();
        DB::table('sessions')->where('user_id', $staff->id)->delete();
        $this->auditLogService->record('staff.soft_deleted', $staff, ['email' => $staff->email]);

        return redirect()->route('admin.staff.index')->with('success', 'Đã xóa mềm tài khoản nhân sự.');
    }

    public function restore(int $id): RedirectResponse
    {
        $staff = User::onlyTrashed()->whereIn('role', ['admin', 'staff'])->findOrFail($id);

        $emailConflict = User::where('email', $staff->email)
            ->where('id', '!=', $staff->id)
            ->exists();
        if ($emailConflict) {
            return back()->with('error', "Không thể khôi phục vì email '{$staff->email}' đã tồn tại ở tài khoản khác.");
        }

        $staff->restore();
        $this->auditLogService->record('staff.restored', $staff, ['email' => $staff->email]);

        return redirect()->route('admin.staff.index')->with('success', "Đã khôi phục tài khoản '{$staff->email}' thành công.");
    }
}
