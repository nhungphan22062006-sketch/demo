<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (empty(trim((string) $this->input('slug'))) && !empty(trim((string) $this->input('name')))) {
            $this->merge([
                'slug' => Str::slug((string) $this->input('name')),
            ]);
        }
    }

    public function rules(): array
    {
        $productId = $this->route('san_pham')?->id ?? $this->route('product')?->id ?? $this->id;

        return [
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($productId)],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'lt:price'],
            'stock_quantity' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'image' => ['nullable', 'string', 'max:1000'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'status' => ['required', 'in:active,inactive'],
            'is_featured' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Vui lòng chọn danh mục.',
            'category_id.exists' => 'Danh mục đã chọn không hợp lệ.',
            'name.required' => 'Vui lòng nhập tên sản phẩm.',
            'name.max' => 'Tên sản phẩm không được vượt quá 255 ký tự.',
            'slug.required' => 'Vui lòng nhập slug đường dẫn.',
            'slug.max' => 'Slug đường dẫn không được vượt quá 255 ký tự.',
            'slug.unique' => 'Slug đường dẫn này đã tồn tại.',
            'price.required' => 'Vui lòng nhập giá bán.',
            'price.numeric' => 'Giá sản phẩm phải là số.',
            'price.min' => 'Giá bán phải lớn hơn hoặc bằng 0.',
            'sale_price.numeric' => 'Giá khuyến mãi phải là số.',
            'sale_price.min' => 'Giá khuyến mãi không được âm.',
            'sale_price.lt' => 'Giá khuyến mãi phải nhỏ hơn giá gốc.',
            'stock_quantity.integer' => 'Số lượng tồn kho phải là số nguyên.',
            'stock_quantity.min' => 'Số lượng tồn kho không được âm.',
            'stock_quantity.max' => 'Số lượng tồn kho tối đa là 100.000.',
            'status.required' => 'Vui lòng chọn trạng thái kinh doanh.',
            'status.in' => 'Trạng thái kinh doanh không hợp lệ.',
            'image_file.image' => 'Tệp tải lên phải là hình ảnh hợp lệ.',
            'image_file.mimes' => 'Ảnh món ăn chỉ hỗ trợ định dạng JPG, JPEG, PNG hoặc WebP.',
            'image_file.max' => 'Kích thước ảnh món ăn không được vượt quá 5MB.',
        ];
    }
}
