<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::with('category');

        if ($request->filled('q')) {
            $query->where('name', 'like', '%' . trim((string) $request->q) . '%');
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('stock')) {
            match ($request->stock) {
                'out_of_stock' => $query->where('stock_quantity', '<=', 0),
                'low_stock' => $query->whereBetween('stock_quantity', [1, 10]),
                'in_stock' => $query->where('stock_quantity', '>', 10),
                default => null,
            };
        }

        $products = $query->latest()->paginate(15)->withQueryString();
        $categories = Category::orderBy('sort_order')->get();
        $lowOrOutCount = Product::where('stock_quantity', '<=', 10)->count();

        return view('admin.products.index', compact('products', 'categories', 'lowOrOutCount'));
    }

    public function create(): View
    {
        $categories = Category::active()->orderBy('sort_order')->get();

        return view('admin.products.create', compact('categories'));
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $data = $this->prepareProductData($request);
        $product = Product::create($data);

        $this->syncGalleryImages($request, $product);

        return redirect()->route('admin.products.index')->with('success', 'Thêm sản phẩm mới thành công.');
    }

    public function edit(Product $product): View
    {
        $product->load('images');
        $categories = Category::orderBy('sort_order')->get();

        return view('admin.products.edit', compact('product', 'categories'));
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $data = $this->prepareProductData($request, $product);
        $product->update($data);

        $this->syncGalleryImages($request, $product);

        return redirect()->route('admin.products.index')->with('success', 'Cập nhật sản phẩm thành công.');
    }

    /**
     * Prepare validated product payload and store uploaded product image via Laravel Storage.
     *
     * @return array<string, mixed>
     */
    private function prepareProductData(ProductRequest $request, ?Product $existingProduct = null): array
    {
        $data = $request->safe()->except(['image_file', 'remove_image', 'gallery_files', 'remove_gallery_ids']);
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug((string) $data['name']);
        }
        $data['is_featured'] = (bool) $request->boolean('is_featured');
        if ($existingProduct) {
            $data['stock_quantity'] = (array_key_exists('stock_quantity', $data) && $data['stock_quantity'] !== null)
                ? (int) $data['stock_quantity']
                : (int) $existingProduct->stock_quantity;
        } else {
            $data['stock_quantity'] = (int) ($data['stock_quantity'] ?? 100);
        }

        if ($request->hasFile('image_file')) {
            $storedPath = $request->file('image_file')->store('products', 'public');

            if ($existingProduct) {
                $this->deleteStoredProductImage($existingProduct->image);
            }

            $data['image'] = '/storage/' . $storedPath;
        } elseif ($request->boolean('remove_image') && $existingProduct) {
            $this->deleteStoredProductImage($existingProduct->image);
            $data['image'] = null;
        } elseif ($existingProduct && empty(trim((string) ($data['image'] ?? '')))) {
            $data['image'] = $existingProduct->image;
        }

        return $data;
    }

    /**
     * Store additional product gallery images and remove checked ones via Laravel Storage.
     */
    private function syncGalleryImages(ProductRequest $request, Product $product): void
    {
        $removeIds = $request->input('remove_gallery_ids', []);
        if (is_array($removeIds) && !empty($removeIds)) {
            $toRemove = ProductImage::where('product_id', $product->id)
                ->whereIn('id', $removeIds)
                ->get();

            foreach ($toRemove as $img) {
                $this->deleteStoredProductImage($img->image_path);
                $img->delete();
            }
        }

        if ($request->hasFile('gallery_files')) {
            $nextSortOrder = ((int) $product->images()->max('sort_order')) + 1;
            foreach ((array) $request->file('gallery_files') as $file) {
                if (!$file) {
                    continue;
                }
                $storedPath = $file->store('products/gallery', 'public');
                ProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => '/storage/' . $storedPath,
                    'sort_order' => $nextSortOrder++,
                ]);
            }
        }
    }

    private function deleteStoredProductImage(?string $imagePath): void
    {
        if ($imagePath && str_starts_with($imagePath, '/storage/products/')) {
            $relativePath = substr($imagePath, strlen('/storage/'));
            if (Storage::disk('public')->exists($relativePath)) {
                Storage::disk('public')->delete($relativePath);
            }
        }
    }

    public function destroy(Product $product): RedirectResponse
    {
        // BR-016: Soft delete
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Đã xóa sản phẩm (lưu trữ lịch sử đơn).');
    }

    public function toggleStatus(Product $product): RedirectResponse
    {
        $product->status = ($product->status === 'active') ? 'inactive' : 'active';
        $product->save();

        return back()->with('success', "Đã đổi trạng thái sản phẩm sang '{$product->status}'.");
    }

    public function updateStock(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:100000'],
        ], [
            'stock_quantity.required' => 'Vui lòng nhập số lượng tồn kho.',
            'stock_quantity.integer' => 'Số lượng tồn kho phải là số nguyên.',
            'stock_quantity.min' => 'Số lượng tồn kho không được âm.',
        ]);

        $product->stock_quantity = (int) $validated['stock_quantity'];
        $product->save();

        return back()->with('success', "Đã cập nhật tồn kho món '{$product->name}' thành {$product->stock_quantity}.");
    }
}
