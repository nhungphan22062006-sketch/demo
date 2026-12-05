<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SettingRequest extends FormRequest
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
        return [
            'site_name' => ['required', 'string', 'max:255'],
            'hotline' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255'],
            'shipping_fee_default' => ['required', 'numeric', 'min:0'],
            'free_shipping_threshold' => ['required', 'numeric', 'min:0'],
            'allow_guest_checkout' => ['nullable', 'boolean'],
            'bank_code' => ['nullable', 'string', 'max:50'],
            'bank_account_number' => ['nullable', 'string', 'max:100'],
            'bank_account_name' => ['nullable', 'string', 'max:255'],
            'bank_qr_image' => ['nullable', 'string', 'max:1000'],
            'bank_qr_image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_bank_qr_image' => ['nullable', 'boolean'],
            'bank_account_info' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'site_name.required' => 'Vui lòng nhập tên thương hiệu/website.',
            'hotline.required' => 'Vui lòng nhập số hotline.',
            'email.required' => 'Vui lòng nhập email liên hệ.',
            'email.email' => 'Email không đúng định dạng.',
            'shipping_fee_default.required' => 'Vui lòng nhập phí giao hàng mặc định.',
            'free_shipping_threshold.required' => 'Vui lòng nhập ngưỡng miễn phí giao hàng.',
        ];
    }
}
