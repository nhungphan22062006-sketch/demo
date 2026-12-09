<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderStatusUpdateRequest;
use App\Models\Order;
use App\Services\OrderService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        protected OrderService $orderService
    ) {}

    public function index(Request $request): View
    {
        $query = Order::with(['user', 'items']);

        if ($request->filled('q')) {
            $keyword = trim($request->q);
            $query->where(function ($q) use ($keyword) {
                $q->where('order_code', 'like', "%{$keyword}%")
                    ->orWhere('phone', 'like', "%{$keyword}%")
                    ->orWhere('customer_name', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('order_status')) {
            $query->where('order_status', $request->order_status);
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $orders = $query->latest()->paginate(15)->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order): View
    {
        $order->load(['user', 'coupon', 'items.product', 'statusHistories.changer', 'feedback.user', 'feedback.repliedBy']);
        $allowedTransitions = $order->getAllowedTransitions();

        return view('admin.orders.show', compact('order', 'allowedTransitions'));
    }

    public function updateStatus(OrderStatusUpdateRequest $request, Order $order): RedirectResponse
    {
        $newStatus = $request->input('order_status');
        $note = $request->input('note');
        $user = $request->user();

        try {
            $this->orderService->updateOrderStatus($order, $newStatus, $note, $user);

            return back()->with('success', "Đã cập nhật trạng thái đơn hàng sang: {$newStatus}");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Confirm payment status for an order (e.g. bank transfer verified).
     */
    public function confirmPayment(Order $order): RedirectResponse
    {
        if ($order->payment_status === 'paid') {
            return back()->with('error', 'Đơn hàng này đã được xác nhận thanh toán trước đó.');
        }

        $order->payment_status = 'paid';
        $order->save();

        return back()->with('success', "Đã xác nhận thu tiền cho đơn hàng {$order->order_code}.");
    }
}
