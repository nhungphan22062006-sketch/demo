<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderFeedbackRequest;
use App\Models\Order;
use App\Models\OrderFeedback;
use App\Services\VietQrService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(
        protected VietQrService $vietQrService
    ) {}
    public function profile(): View
    {
        $user = Auth::user();

        return view('frontend.account.profile', compact('user'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ], [
            'name.required' => 'Họ tên không được để trống.',
            'phone.required' => 'Số điện thoại không được để trống.',
            'avatar.image' => 'Ảnh đại diện phải là tệp hình ảnh hợp lệ.',
            'avatar.mimes' => 'Ảnh đại diện chỉ hỗ trợ JPG, JPEG, PNG hoặc WebP.',
            'avatar.max' => 'Kích thước ảnh đại diện tối đa 2MB.',
            'password.min' => 'Mật khẩu mới tối thiểu 6 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu mới không khớp.',
        ]);

        if ($request->hasFile('avatar')) {
            if ($user->avatar && str_starts_with($user->avatar, '/storage/avatars/')) {
                $oldRelative = substr($user->avatar, strlen('/storage/'));
                if (Storage::disk('public')->exists($oldRelative)) {
                    Storage::disk('public')->delete($oldRelative);
                }
            }
            $storedAvatar = $request->file('avatar')->store('avatars', 'public');
            $user->avatar = '/storage/' . $storedAvatar;
        } elseif ($request->boolean('remove_avatar')) {
            if ($user->avatar && str_starts_with($user->avatar, '/storage/avatars/')) {
                $oldRelative = substr($user->avatar, strlen('/storage/'));
                if (Storage::disk('public')->exists($oldRelative)) {
                    Storage::disk('public')->delete($oldRelative);
                }
            }
            $user->avatar = null;
        }

        $user->name = $validated['name'];
        $user->phone = $validated['phone'];

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return back()->with('success', 'Cập nhật thông tin cá nhân thành công.');
    }

    public function orders(): View
    {
        $user = Auth::user();
        $orders = Order::where('user_id', $user->id)
            ->with(['items', 'feedback'])
            ->latest()
            ->paginate(10);

        return view('frontend.account.orders', compact('orders'));
    }

    public function orderDetail(string $orderCode): View
    {
        $user = Auth::user();

        // Enforce ownership check (BR-011)
        $order = Order::where('order_code', $orderCode)
            ->where('user_id', $user->id)
            ->with(['items.product', 'coupon', 'statusHistories.changer', 'feedback.replier'])
            ->firstOrFail();

        $qrData = $this->vietQrService->getPaymentData(
            (float) $order->total_amount,
            $order->order_code . ' ' . $order->phone
        );

        return view('frontend.account.order_detail', compact('order', 'qrData'));
    }

    public function submitFeedback(OrderFeedbackRequest $request, string $orderCode): JsonResponse|RedirectResponse
    {
        $user = Auth::user();

        $order = Order::where('order_code', $orderCode)
            ->where('user_id', $user->id)
            ->with('feedback')
            ->firstOrFail();

        if ($order->order_status !== Order::STATUS_COMPLETED) {
            $msg = 'Chỉ có thể gửi feedback sau khi đơn hàng đã giao nhận thành công (Completed).';
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        if ($order->feedback) {
            $msg = 'Bạn đã gửi feedback cho đơn hàng này rồi.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $mediaPath = null;
        $mediaType = null;
        if ($request->hasFile('media')) {
            $file = $request->file('media');
            $mime = (string) $file->getMimeType();
            $storedPath = $file->store('feedbacks', 'public');
            $mediaPath = '/storage/' . $storedPath;
            $mediaType = str_starts_with($mime, 'video/') ? 'video' : 'image';
        }

        $feedback = OrderFeedback::create([
            'order_id' => $order->id,
            'user_id' => $user->id,
            'rating' => (int) $request->validated('rating'),
            'comment' => trim((string) $request->validated('comment')),
            'media_path' => $mediaPath,
            'media_type' => $mediaType,
            'status' => 'approved',
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Cảm ơn bạn đã gửi feedback về đơn hàng!',
                'feedback' => [
                    'rating' => $feedback->rating,
                    'comment' => $feedback->comment,
                    'media_path' => $feedback->media_path,
                    'media_type' => $feedback->media_type,
                    'created_at_human' => $feedback->created_at?->format('d/m/Y H:i'),
                ],
            ], 201);
        }

        return back()->with('success', 'Cảm ơn bạn đã gửi feedback về đơn hàng!');
    }
}
