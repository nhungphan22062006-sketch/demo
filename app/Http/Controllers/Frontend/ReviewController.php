<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewRequest;
use App\Models\MediaFile;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Services\MediaStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class ReviewController extends Controller
{
    public function __construct(
        protected MediaStorageService $mediaStorageService
    ) {
    }

    public function store(ReviewRequest $request, string $slug): JsonResponse|RedirectResponse
    {
        $product = Product::active()->where('slug', $slug)->firstOrFail();
        $user = $request->user();

        $isVerifiedPurchase = Order::where('user_id', $user->id)
            ->where('order_status', Order::STATUS_COMPLETED)
            ->whereHas('items', function ($q) use ($product) {
                $q->where('product_id', $product->id);
            })
            ->exists();

        $imagePath = null;
        $uploadedMedia = null;
        if ($request->hasFile('image')) {
            $uploadedMedia = $this->mediaStorageService->storePublicFile($request->file('image'), 'reviews', $user);
            $imagePath = $this->mediaStorageService->toPublicUrl($uploadedMedia);
        }

        $review = Review::create([
            'product_id' => $product->id,
            'user_id' => $user->id,
            'rating' => (int) $request->validated('rating'),
            'comment' => trim((string) $request->validated('comment')),
            'image' => $imagePath,
            'is_verified_purchase' => $isVerifiedPurchase,
            'status' => 'approved',
        ]);

        if ($uploadedMedia instanceof MediaFile) {
            $this->mediaStorageService->attachToModel($uploadedMedia, $review);
        }

        $review->load('user');

        if ($request->expectsJson()) {
            $approvedQuery = $product->approvedReviews();
            $reviewsCount = $approvedQuery->count();
            $averageRating = $reviewsCount > 0 ? round((float) $approvedQuery->avg('rating'), 1) : 0.0;

            return response()->json([
                'message' => 'Cảm ơn bạn đã gửi đánh giá món ăn!',
                'review' => [
                    'id' => $review->id,
                    'user_name' => $review->user->name,
                    'user_avatar' => $review->user->avatar,
                    'rating' => $review->rating,
                    'comment' => $review->comment,
                    'image' => $review->image,
                    'is_verified_purchase' => $review->is_verified_purchase,
                    'created_at_human' => $review->created_at?->format('d/m/Y H:i'),
                ],
                'summary' => [
                    'average_rating' => $averageRating,
                    'reviews_count' => $reviewsCount,
                ],
            ], 201);
        }

        return back()->with('success', 'Cảm ơn bạn đã gửi đánh giá món ăn!');
    }
}
