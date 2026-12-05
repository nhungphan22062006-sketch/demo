<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $query = Review::with(['product', 'user']);

        if ($request->boolean('trashed')) {
            $query->onlyTrashed();
        }

        if ($request->filled('q')) {
            $keyword = trim((string) $request->input('q'));
            $query->where(function ($q) use ($keyword) {
                $q->where('comment', 'like', "%{$keyword}%")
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

        $reviews = $query->latest()->paginate(15)->withQueryString();

        return view('admin.reviews.index', compact('reviews'));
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
}
