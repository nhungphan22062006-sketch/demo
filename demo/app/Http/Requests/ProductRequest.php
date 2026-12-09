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
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_image' => ['nullable', 'boolean'],
            'gallery_files' => ['nullable', 'array', 'max:8'],
            'gallery_files.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_gallery_ids' => ['nullable', 'array'],
            'remove_gallery_ids.*' => ['integer', 'exists:product_images,id'],
            'status' => ['required', 'in:active,inactive'],
            'is_featured' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Vui lòng chọn danh mục.',
            'name.required' => 'Vui lòng nhập tên sản phẩm.',
            'slug.required' => 'Vui lòng nhập slug đường dẫn.',
            'slug.unique' => 'Slug đường dẫn này đã tồn tại.',
            'price.required' => 'Vui lòng nhập giá bán.',
            'price.min' => 'Giá bán phải lớn hơn hoặc bằng 0.',
            'sale_price.lt' => 'Giá khuyến mãi phải nhỏ hơn giá gốc.',
            'stock_quantity.integer' => 'Số lượng tồn kho phải là số nguyên.',
            'stock_quantity.min' => 'Số lượng tồn kho không được âm.',
            'image_file.image' => 'Tệp tải lên phải là hình ảnh hợp lệ.',
            'image_file.mimes' => 'Ảnh món ăn chỉ hỗ trợ định dạng JPG, JPEG, PNG hoặc WebP.',
            'image_file.max' => 'Kích thước ảnh món ăn không được vượt quá 4MB.',
            'gallery_files.max' => 'Chỉ có thể tải lên tối đa 8 ảnh phụ cùng lúc.',
            'gallery_files.*.image' => 'Tệp ảnh phụ tải lên phải là hình ảnh hợp lệ.',
            'gallery_files.*.mimes' => 'Ảnh phụ chỉ hỗ trợ định dạng JPG, JPEG, PNG hoặc WebP.',
            'gallery_files.*.max' => 'Kích thước mỗi ảnh phụ không được vượt quá 4MB.',
        ];
    }
}
