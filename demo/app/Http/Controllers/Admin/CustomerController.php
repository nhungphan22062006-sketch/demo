<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerRequest;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CustomerController extends Controller
{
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

        if ($request->hasFile('avatar')) {
            $data['avatar'] = '/storage/' . $request->file('avatar')->store('avatars', 'public');
        }

        User::create($data);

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
            if ($customer->avatar && str_starts_with($customer->avatar, '/storage/avatars/')) {
                $oldRelative = substr($customer->avatar, strlen('/storage/'));
                if (Storage::disk('public')->exists($oldRelative)) {
                    Storage::disk('public')->delete($oldRelative);
                }
            }
            $data['avatar'] = '/storage/' . $request->file('avatar')->store('avatars', 'public');
        }

        $customer->update($data);

        return redirect()->route('admin.customers.index')->with('success', "Cập nhật tài khoản '{$customer->email}' thành công.");
    }

    public function toggleStatus(User $customer): RedirectResponse
    {
        abort_if(!$customer->isCustomer(), 403);

        $customer->status = ($customer->status === 'active') ? 'banned' : 'active';
        $customer->save();

        $action = ($customer->status === 'banned') ? 'Khóa' : 'Kích hoạt lại';

        return back()->with('success', "Đã {$action} tài khoản {$customer->email} thành công.");
    }

    public function destroy(User $customer): RedirectResponse
    {
        abort_if(!$customer->isCustomer(), 403);

        $customer->delete();

        return redirect()->route('admin.customers.index')->with('success', "Đã xóa mềm tài khoản '{$customer->email}' (vẫn bảo lưu lịch sử đơn hàng).");
    }

    public function restore(int $id): RedirectResponse
    {
        $customer = User::withTrashed()->where('role', 'customer')->findOrFail($id);
        $customer->restore();

        return redirect()->route('admin.customers.index')->with('success', "Đã khôi phục tài khoản '{$customer->email}' thành công.");
    }
}
