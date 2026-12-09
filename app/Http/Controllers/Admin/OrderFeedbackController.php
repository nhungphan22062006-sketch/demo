<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminReplyRequest;
use App\Models\OrderFeedback;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderFeedbackController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLogService
    ) {
    }

    public function index(Request $request): View
    {
        $query = OrderFeedback::with(['order', 'user', 'repliedBy']);

        if ($request->boolean('trashed')) {
            $query->onlyTrashed();
        }

        if ($request->filled('q')) {
            $keyword = trim((string) $request->input('q'));
            $query->where(function ($q) use ($keyword): void {
                $q->where('comment', 'like', "%{$keyword}%")
                    ->orWhere('admin_reply', 'like', "%{$keyword}%")
                    ->orWhereHas('order', fn ($oq) => $oq->where('order_code', 'like', "%{$keyword}%"))
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$keyword}%"));
            });
        }

        if ($request->filled('rating')) {
            $query->where('rating', (int) $request->input('rating'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('reply_status')) {
            if ($request->input('reply_status') === 'replied') {
                $query->whereNotNull('admin_reply');
            } elseif ($request->input('reply_status') === 'unreplied') {
                $query->whereNull('admin_reply');
            }
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', (string) $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', (string) $request->input('date_to'));
        }

        $feedbacks = $query->latest()->paginate(15)->withQueryString();

        return view('admin.order_feedbacks.index', compact('feedbacks'));
    }

    public function show(OrderFeedback $orderFeedback): View
    {
        $orderFeedback->load(['order.items', 'user', 'repliedBy']);

        return view('admin.order_feedbacks.show', compact('orderFeedback'));
    }

    public function reply(AdminReplyRequest $request, OrderFeedback $orderFeedback): RedirectResponse
    {
        $wasReplied = $orderFeedback->admin_reply !== null;
        $replyText = trim((string) $request->validated('admin_reply'));

        $orderFeedback->admin_reply = $replyText;
        $orderFeedback->replied_by = $request->user()->id;
        $orderFeedback->replied_at = now();
        $orderFeedback->save();

        $this->auditLogService->record(
            $wasReplied ? 'order_feedback.reply_updated' : 'order_feedback.replied',
            $orderFeedback,
            ['order_id' => $orderFeedback->order_id],
            $request->user(),
            $request
        );

        return back()->with('success', $wasReplied ? 'Đã cập nhật phản hồi feedback đơn hàng.' : 'Đã gửi phản hồi feedback đơn hàng.');
    }

    public function toggleStatus(OrderFeedback $orderFeedback): RedirectResponse
    {
        $orderFeedback->status = ($orderFeedback->status === 'approved') ? 'hidden' : 'approved';
        $orderFeedback->save();

        $this->auditLogService->record('order_feedback.status_toggled', $orderFeedback, ['status' => $orderFeedback->status]);

        $label = $orderFeedback->status === 'approved' ? 'Hiển thị' : 'Đang ẩn';

        return back()->with('success', "Đã chuyển trạng thái feedback sang '{$label}'.");
    }

    public function destroy(OrderFeedback $orderFeedback): RedirectResponse
    {
        $orderFeedback->delete();

        $this->auditLogService->record('order_feedback.soft_deleted', $orderFeedback);

        return back()->with('success', 'Đã xóa mềm feedback đơn hàng.');
    }

    public function restore(int $id): RedirectResponse
    {
        $feedback = OrderFeedback::withTrashed()->findOrFail($id);
        $feedback->restore();

        $this->auditLogService->record('order_feedback.restored', $feedback);

        return back()->with('success', 'Đã khôi phục feedback đơn hàng.');
    }
}
