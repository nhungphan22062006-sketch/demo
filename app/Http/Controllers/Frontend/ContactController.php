<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Store;
use App\Services\WeatherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function __construct(
        protected WeatherService $weatherService
    ) {}

    public function index(): View
    {
        $stores = Store::active()->get();
        $storeWeather = [];
        foreach ($stores as $store) {
            $storeWeather[$store->id] = $this->weatherService->getStoreWeather($store);
        }

        return view('frontend.contact', compact('stores', 'storeWeather'));
    }

    public function submit(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\s().-]{8,20}$/'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:2000'],
        ], [
            'name.required' => 'Vui lòng nhập họ và tên.',
            'name.max' => 'Họ và tên không được vượt quá 255 ký tự.',
            'email.required' => 'Vui lòng nhập địa chỉ email.',
            'email.email' => 'Địa chỉ email không hợp lệ.',
            'email.max' => 'Địa chỉ email không được vượt quá 255 ký tự.',
            'phone.regex' => 'Số điện thoại không đúng định dạng.',
            'phone.max' => 'Số điện thoại không được vượt quá 20 ký tự.',
            'subject.max' => 'Chủ đề không được vượt quá 255 ký tự.',
            'message.required' => 'Vui lòng nhập nội dung liên hệ.',
            'message.max' => 'Nội dung liên hệ không được vượt quá 2000 ký tự.',
        ]);

        Contact::create($validated);

        return back()->with('success', 'Cảm ơn bạn đã gửi liên hệ! TATA sẽ phản hồi sớm nhất có thể.');
    }
}
