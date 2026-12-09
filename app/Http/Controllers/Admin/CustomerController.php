<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function __construct(
        protected MediaStorageService $mediaStorageService,
        protected AuditLogService $auditLogService
    ) {
    }
    public function index(Request $request): View
    {
        $query = User::where('role', 'customer')
            ->withCount('orders')
            ->withSum(['orders as total_spent' => fn ($q) => $q->where('order_status', Order::STATUS_COMPLETED)], 'total_amount');

        if ($request->boolean('trashed')) {
            $query->onlyTrashed();
        }

        if ($request->filled('q')) {
            $keyword = trim((string) $request->q);
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('email', 'like', "%{$keyword}%")
                    ->orWhere('phone', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $customers = $query->latest()->paginate(15)->withQueryString();

        return view('admin.customers.index', compact('customers'));
    }

    public function create(): View
    {
        return view('admin.customers.create');
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['avatar', 'password']);
        $data['role'] = 'customer';
        $data['password'] = Hash::make((string) $request->validated('password'));

        $uploadedMedia = null;
        if ($request->hasFile('avatar')) {
            $uploadedMedia = $this->mediaStorageService->storePublicFile(
                $request->file('avatar'),
                'avatars',
                $request->user()
            );
            $data['avatar'] = $this->mediaStorageService->toPublicUrl($uploadedMedia);
        }

        $created = User::create($data);
        if ($uploadedMedia) {
            $this->mediaStorageService->attachToModel($uploadedMedia, $created);
        }

        return redirect()->route('admin.customers.index')->with('success', 'Thêm tài khoản khách hàng thành công.');
    }

    public function show(User $customer): View
    {
        abort_if(!$customer->isCustomer(), 404);

        $customer->load(['orders.items', 'orderFeedbacks.order']);
        $totalSpent = $customer->orders()->where('order_status', Order::STATUS_COMPLETED)->sum('total_amount');

        return view('admin.customers.show', compact('customer', 'totalSpent'));
    }

    public function edit(User $customer): View
    {
        abort_if(!$customer->isCustomer(), 404);

        return view('admin.customers.edit', compact('customer'));
    }

    public function update(CustomerRequest $request, User $customer): RedirectResponse
    {
        abort_if(!$customer->isCustomer(), 403);

        $data = $request->safe()->except(['avatar', 'password']);
        if ($request->filled('password')) {
            $data['password'] = Hash::make((string) $request->validated('password'));
        }

        if ($request->hasFile('avatar')) {
            $this->mediaStorageService->deleteStoredPublicUrlIfUnused($customer->avatar, 'avatars');
            $media = $this->mediaStorageService->storePublicFile(
                $request->file('avatar'),
                'avatars',
                $request->user(),
                $customer
            );
            $data['avatar'] = $this->mediaStorageService->toPublicUrl($media);
        }

        $customer->update($data);

        return redirect()->route('admin.customers.index')->with('success', "Cập nhật tài khoản '{$customer->email}' thành công.");
    }

    public function toggleStatus(User $customer): RedirectResponse
    {
        abort_if(!$customer->isCustomer(), 403);

        $customer->status = ($customer->status === 'active') ? 'banned' : 'active';
        $customer->save();

        if ($customer->status !== 'active') {
            DB::table('sessions')->where('user_id', $customer->id)->delete();
        }

        $this->auditLogService->record('customer.status_toggled', $customer, ['status' => $customer->status]);

        $action = ($customer->status === 'banned') ? 'Khóa' : 'Kích hoạt lại';

        return back()->with('success', "Đã {$action} tài khoản {$customer->email} thành công.");
    }

    public function destroy(User $customer): RedirectResponse
    {
        abort_if(!$customer->isCustomer(), 403);

        $customer->delete();
        DB::table('sessions')->where('user_id', $customer->id)->delete();
        $this->auditLogService->record('customer.soft_deleted', $customer, ['email' => $customer->email]);

        return redirect()->route('admin.customers.index')->with('success', "Đã xóa mềm tài khoản '{$customer->email}' (vẫn bảo lưu lịch sử đơn hàng).");
    }

    public function restore(int $id): RedirectResponse
    {
        $customer = User::onlyTrashed()->where('role', 'customer')->findOrFail($id);

        $emailConflict = User::where('email', $customer->email)
            ->where('id', '!=', $customer->id)
            ->exists();
        if ($emailConflict) {
            return back()->with('error', "Không thể khôi phục vì email '{$customer->email}' đã tồn tại ở tài khoản khác.");
        }

        $customer->restore();
        $this->auditLogService->record('customer.restored', $customer, ['email' => $customer->email]);

        return redirect()->route('admin.customers.index')->with('success', "Đã khôi phục tài khoản '{$customer->email}' thành công.");
    }
}
