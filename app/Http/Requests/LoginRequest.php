<?php

namespace App\Http\Requests;

use App\Services\CaptchaService;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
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
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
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
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không đúng định dạng.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'hp_website.max' => 'Yêu cầu bị từ chối do phát hiện hành vi tự động (bot).',
            'captcha_answer.required' => 'Vui lòng nhập kết quả xác thực chống bot (CAPTCHA).',
            'captcha_answer.string' => 'Kết quả xác thực chống bot (CAPTCHA) không hợp lệ.',
        ];
    }
}
