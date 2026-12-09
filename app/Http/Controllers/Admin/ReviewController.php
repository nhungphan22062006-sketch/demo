<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminReplyRequest;
use App\Models\Review;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLogService
    ) {
    }

    public function index(Request $request): View
    {
        $query = Review::with(['product', 'user', 'repliedBy']);

        if ($request->boolean('trashed')) {
            $query->onlyTrashed();
        }

        if ($request->filled('q')) {
            $keyword = trim((string) $request->input('q'));
            $query->where(function ($q) use ($keyword) {
                $q->where('comment', 'like', "%{$keyword}%")
                    ->orWhere('admin_reply', 'like', "%{$keyword}%")
                    ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', "%{$keyword}%"))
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

        $reviews = $query->latest()->paginate(15)->withQueryString();

        return view('admin.reviews.index', compact('reviews'));
    }

    public function show(Review $review): View
    {
        $review->load(['product', 'user', 'repliedBy']);

        return view('admin.reviews.show', compact('review'));
    }

    public function reply(AdminReplyRequest $request, Review $review): RedirectResponse
    {
        $wasReplied = $review->admin_reply !== null;
        $replyText = trim((string) $request->validated('admin_reply'));

        $review->admin_reply = $replyText;
        $review->replied_by = $request->user()->id;
        $review->replied_at = now();
        $review->save();

        $this->auditLogService->record(
            $wasReplied ? 'review.reply_updated' : 'review.replied',
            $review,
            ['product_id' => $review->product_id],
            $request->user(),
            $request
        );

        return back()->with('success', $wasReplied ? 'Đã cập nhật phản hồi đánh giá thành công.' : 'Đã gửi phản hồi đánh giá thành công.');
    }

    public function toggleStatus(Review $review): RedirectResponse
    {
        $review->status = ($review->status === 'approved') ? 'hidden' : 'approved';
        $review->save();

        $this->auditLogService->record('review.status_toggled', $review, ['status' => $review->status]);

        $label = $review->status === 'approved' ? 'Hiển thị' : 'Đang ẩn';

        return back()->with('success', "Đã chuyển trạng thái đánh giá sang '{$label}'.");
    }

    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();

        $this->auditLogService->record('review.soft_deleted', $review);

        return back()->with('success', 'Đã xóa mềm đánh giá thành công.');
    }

    public function restore(int $id): RedirectResponse
    {
        $review = Review::withTrashed()->findOrFail($id);
        $review->restore();

        $this->auditLogService->record('review.restored', $review);

        return back()->with('success', 'Đã khôi phục đánh giá thành công.');
    }
}
