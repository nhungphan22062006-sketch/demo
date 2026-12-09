<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReviewRequest extends FormRequest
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
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'min:3', 'max:1000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.required' => 'Vui lòng chọn số sao đánh giá.',
            'rating.integer' => 'Số sao đánh giá phải là số nguyên.',
            'rating.min' => 'Số sao tối thiểu là 1 sao.',
            'rating.max' => 'Số sao tối đa là 5 sao.',
            'comment.required' => 'Vui lòng nhập nội dung nhận xét.',
            'comment.min' => 'Nội dung nhận xét cần ít nhất 3 ký tự.',
            'comment.max' => 'Nội dung nhận xét không vượt quá 1000 ký tự.',
            'image.image' => 'Tệp đính kèm phải là hình ảnh hợp lệ.',
            'image.mimes' => 'Ảnh đánh giá chỉ hỗ trợ JPG, JPEG, PNG hoặc WebP.',
            'image.max' => 'Kích thước ảnh đánh giá tối đa 2MB.',
        ];
    }
}
