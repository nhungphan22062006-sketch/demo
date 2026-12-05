<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OrderFeedbackRequest extends FormRequest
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
            'comment' => ['required', 'string', 'min:3', 'max:1500'],
            'media' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,mp4,mov,webm', 'max:20480'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.required' => 'Vui lòng chọn số sao đánh giá.',
            'rating.integer' => 'Số sao phải là số nguyên.',
            'rating.min' => 'Số sao tối thiểu là 1 sao.',
            'rating.max' => 'Số sao tối đa là 5 sao.',
            'comment.required' => 'Vui lòng nhập nội dung đánh giá.',
            'comment.min' => 'Nội dung đánh giá cần ít nhất 3 ký tự.',
            'comment.max' => 'Nội dung đánh giá tối đa 1500 ký tự.',
            'media.file' => 'Tệp đính kèm không hợp lệ.',
            'media.mimes' => 'Chỉ hỗ trợ ảnh (JPG, PNG, WebP) hoặc video (MP4, MOV, WebM).',
            'media.max' => 'Dung lượng ảnh/video đính kèm tối đa 20MB.',
        ];
    }
}
