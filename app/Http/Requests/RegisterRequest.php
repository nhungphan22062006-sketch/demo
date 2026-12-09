<?php

namespace App\Http\Requests;

use App\Services\CaptchaService;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $captchaService = app(CaptchaService::class);
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\s().-]{8,20}$/'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'hp_website' => ['nullable', 'max:0'],
        ];

        if ($captchaService->isEnabled() && $captchaService->driver() === 'builtin') {
            $rules['captcha_answer'] = ['required', 'string'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập họ và tên.',
            'name.max' => 'Họ và tên không được vượt quá 255 ký tự.',
            'email.required' => 'Vui lòng nhập địa chỉ email.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
            'email.max' => 'Địa chỉ email không được vượt quá 255 ký tự.',
            'email.unique' => 'Email này đã được sử dụng.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.regex' => 'Số điện thoại không đúng định dạng.',
            'phone.max' => 'Số điện thoại không được vượt quá 20 ký tự.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu phải chứa ít nhất 6 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu không khớp.',
            'hp_website.max' => 'Yêu cầu bị từ chối do phát hiện hành vi tự động (bot).',
            'captcha_answer.required' => 'Vui lòng nhập kết quả xác thực chống bot (CAPTCHA).',
            'captcha_answer.string' => 'Kết quả xác thực chống bot (CAPTCHA) không hợp lệ.',
        ];
    }
}
