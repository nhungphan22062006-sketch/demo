<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRequest;
use App\Models\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StoreController extends Controller
{
    public function index(Request $request): View
    {
        $query = Store::query();

        if ($request->filled('q')) {
            $keyword = trim((string) $request->input('q'));
            $query->where(function ($q) use ($keyword): void {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('address', 'like', "%{$keyword}%")
                    ->orWhere('phone', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $stores = $query->latest()->paginate(15)->withQueryString();

        return view('admin.stores.index', compact('stores'));
    }

    public function create(): View
    {
        return view('admin.stores.create');
    }

    public function store(StoreRequest $request): RedirectResponse
    {
        Store::create($request->validated());

        return redirect()->route('admin.stores.index')->with('success', 'Thêm chi nhánh cửa hàng mới thành công.');
    }

    public function edit(Store $store): View
    {
        return view('admin.stores.edit', compact('store'));
    }

    public function update(StoreRequest $request, Store $store): RedirectResponse
    {
        $store->update($request->validated());

        return redirect()->route('admin.stores.index')->with('success', 'Cập nhật thông tin cửa hàng thành công.');
    }

    public function destroy(Store $store): RedirectResponse
    {
        $store->delete();

        return redirect()->route('admin.stores.index')->with('success', 'Đã xóa chi nhánh cửa hàng.');
    }

    public function toggleStatus(Store $store): RedirectResponse
    {
        $store->status = ($store->status === 'active') ? 'inactive' : 'active';
        $store->save();

        return back()->with('success', "Đã đổi trạng thái cửa hàng sang '{$store->status}'.");
    }
}
