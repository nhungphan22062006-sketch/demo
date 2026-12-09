<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderFeedback;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $isTrashed = $request->boolean('trashed');
        $type = (string) $request->input('type', 'all');
        $keyword = trim((string) $request->input('q', ''));
        $rating = $request->filled('rating') ? (int) $request->input('rating') : null;
        $status = $request->filled('status') ? (string) $request->input('status') : null;
        $replyStatus = $request->filled('reply_status') ? (string) $request->input('reply_status') : null;

        $items = collect();

        if (in_array($type, ['all', 'review'], true)) {
            $reviewQuery = Review::with(['product', 'user', 'replier']);

            if ($isTrashed) {
                $reviewQuery->onlyTrashed();
            }

            if ($keyword !== '') {
                $reviewQuery->where(function ($q) use ($keyword): void {
                    $q->where('comment', 'like', "%{$keyword}%")
                        ->orWhere('admin_reply', 'like', "%{$keyword}%")
                        ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', "%{$keyword}%"))
                        ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$keyword}%"));
                });
            }

            if ($rating !== null) {
                $reviewQuery->where('rating', $rating);
            }

            if ($status !== null) {
                $reviewQuery->where('status', $status);
            }

            if ($replyStatus === 'replied') {
                $reviewQuery->whereNotNull('admin_reply')->where('admin_reply', '!=', '');
            } elseif ($replyStatus === 'unreplied') {
                $reviewQuery->where(function ($q): void {
                    $q->whereNull('admin_reply')->orWhere('admin_reply', '');
                });
            }

            $items = $items->concat($reviewQuery->get());
        }

        if (in_array($type, ['all', 'feedback'], true)) {
            $feedbackQuery = OrderFeedback::with(['order', 'user', 'replier']);

            if ($isTrashed) {
                $feedbackQuery->onlyTrashed();
            }

            if ($keyword !== '') {
                $feedbackQuery->where(function ($q) use ($keyword): void {
                    $q->where('comment', 'like', "%{$keyword}%")
                        ->orWhere('admin_reply', 'like', "%{$keyword}%")
                        ->orWhereHas('order', fn ($oq) => $oq->where('order_code', 'like', "%{$keyword}%"))
                        ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$keyword}%"));
                });
            }

            if ($rating !== null) {
                $feedbackQuery->where('rating', $rating);
            }

            if ($status !== null) {
                $feedbackQuery->where('status', $status);
            }

            if ($replyStatus === 'replied') {
                $feedbackQuery->whereNotNull('admin_reply')->where('admin_reply', '!=', '');
            } elseif ($replyStatus === 'unreplied') {
                $feedbackQuery->where(function ($q): void {
                    $q->whereNull('admin_reply')->orWhere('admin_reply', '');
                });
            }

            $items = $items->concat($feedbackQuery->get());
        }

        $sorted = $items->sortByDesc(function (Review|OrderFeedback $item): int {
            $timestamp = $item->created_at?->timestamp ?? 0;

            return ($timestamp * 1000000) + $item->id;
        })->values();

        $perPage = 15;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $reviews = new LengthAwarePaginator(
            $sorted->slice(($currentPage - 1) * $perPage, $perPage)->values(),
            $sorted->count(),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        $productReviewsCount = Review::count();
        $orderFeedbacksCount = OrderFeedback::count();
        $unrepliedCount = Review::whereNull('admin_reply')->count() + OrderFeedback::whereNull('admin_reply')->count();

        return view('admin.reviews.index', compact(
            'reviews',
            'productReviewsCount',
            'orderFeedbacksCount',
            'unrepliedCount',
            'type'
        ));
    }

    public function replyReview(Request $request, Review $review): RedirectResponse
    {
        $validated = $request->validate([
            'admin_reply' => ['required', 'string', 'min:2', 'max:1500'],
        ], [
            'admin_reply.required' => 'Vui lòng nhập nội dung trả lời đánh giá.',
            'admin_reply.min' => 'Nội dung trả lời cần ít nhất 2 ký tự.',
            'admin_reply.max' => 'Nội dung trả lời tối đa 1500 ký tự.',
        ]);

        $review->admin_reply = trim((string) $validated['admin_reply']);
        $review->replied_by = $request->user()->id;
        $review->replied_at = now();
        $review->save();

        return back()->with('success', 'Đã gửi phản hồi cho đánh giá món ăn thành công.');
    }

    public function toggleStatus(Review $review): RedirectResponse
    {
        $review->status = ($review->status === 'approved') ? 'hidden' : 'approved';
        $review->save();

        $label = $review->status === 'approved' ? 'Hiển thị' : 'Đang ẩn';

        return back()->with('success', "Đã chuyển trạng thái đánh giá sang '{$label}'.");
    }

    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();

        return back()->with('success', 'Đã xóa mềm đánh giá thành công.');
    }

    public function restore(int $id): RedirectResponse
    {
        $review = Review::withTrashed()->findOrFail($id);
        $review->restore();

        return back()->with('success', 'Đã khôi phục đánh giá thành công.');
    }

    public function replyFeedback(Request $request, OrderFeedback $feedback): RedirectResponse
    {
        $validated = $request->validate([
            'admin_reply' => ['required', 'string', 'min:2', 'max:1500'],
        ], [
            'admin_reply.required' => 'Vui lòng nhập nội dung trả lời feedback.',
            'admin_reply.min' => 'Nội dung trả lời cần ít nhất 2 ký tự.',
            'admin_reply.max' => 'Nội dung trả lời tối đa 1500 ký tự.',
        ]);

        $feedback->admin_reply = trim((string) $validated['admin_reply']);
        $feedback->replied_by = $request->user()->id;
        $feedback->replied_at = now();
        $feedback->save();

        return back()->with('success', 'Đã gửi phản hồi cho feedback đơn hàng thành công.');
    }

    public function toggleFeedbackStatus(OrderFeedback $feedback): RedirectResponse
    {
        $feedback->status = ($feedback->status === 'approved') ? 'hidden' : 'approved';
        $feedback->save();

        $label = $feedback->status === 'approved' ? 'Hiển thị' : 'Đang ẩn';

        return back()->with('success', "Đã chuyển trạng thái feedback sang '{$label}'.");
    }

    public function destroyFeedback(OrderFeedback $feedback): RedirectResponse
    {
        $feedback->delete();

        return back()->with('success', 'Đã xóa mềm feedback đơn hàng thành công.');
    }

    public function restoreFeedback(int $id): RedirectResponse
    {
        $feedback = OrderFeedback::withTrashed()->findOrFail($id);
        $feedback->restore();

        return back()->with('success', 'Đã khôi phục feedback đơn hàng thành công.');
    }
}
