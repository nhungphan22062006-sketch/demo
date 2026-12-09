<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\MediaFile;
use App\Models\Product;
use App\Services\AuditLogService;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        protected MediaStorageService $mediaStorageService,
        protected AuditLogService $auditLogService
    ) {
    }

    public function index(Request $request): View
    {
        $query = Product::with('category');

        if ($request->boolean('trashed')) {
            $query->onlyTrashed();
        }

        if ($request->filled('q')) {
            $query->where('name', 'like', '%' . trim($request->q) . '%');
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
        $uploadedMedia = null;
        $data = $this->prepareProductData($request, null, $uploadedMedia);

        $product = Product::create($data);
        if ($uploadedMedia instanceof MediaFile) {
            $this->mediaStorageService->attachToModel($uploadedMedia, $product);
        }

        return redirect()->route('admin.products.index')->with('success', 'Thêm sản phẩm mới thành công.');
    }

    public function edit(Product $product): View
    {
        $categories = Category::orderBy('sort_order')->get();

        return view('admin.products.edit', compact('product', 'categories'));
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $uploadedMedia = null;
        $data = $this->prepareProductData($request, $product, $uploadedMedia);

        $product->update($data);
        if ($uploadedMedia instanceof MediaFile) {
            $this->mediaStorageService->attachToModel($uploadedMedia, $product);
        }

        return redirect()->route('admin.products.index')->with('success', 'Cập nhật sản phẩm thành công.');
    }

    /**
     * Prepare validated product payload and store uploaded product image via Laravel Storage.
     *
     * @return array<string, mixed>
     */
    private function prepareProductData(
        ProductRequest $request,
        ?Product $existingProduct = null,
        ?MediaFile &$uploadedMedia = null
    ): array {
        $data = $request->safe()->except(['image_file']);
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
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
            if ($existingProduct) {
                $this->mediaStorageService->deleteStoredPublicUrlIfUnused($existingProduct->image, 'products');
            }

            $uploadedMedia = $this->mediaStorageService->storePublicFile(
                $request->file('image_file'),
                'products',
                $request->user(),
                $existingProduct
            );
            $data['image'] = $this->mediaStorageService->toPublicUrl($uploadedMedia);
        } elseif ($existingProduct && empty(trim((string) ($data['image'] ?? '')))) {
            $data['image'] = $existingProduct->image;
        }

        return $data;
    }

    public function destroy(Product $product): RedirectResponse
    {
        // BR-016: Soft delete without deleting media files
        $product->delete();
        $this->auditLogService->record('product.soft_deleted', $product, ['slug' => $product->slug]);

        return redirect()->route('admin.products.index')->with('success', 'Đã xóa mềm sản phẩm (lưu trữ lịch sử đơn).');
    }

    public function restore(int $id): RedirectResponse
    {
        $product = Product::onlyTrashed()->findOrFail($id);

        $slugConflict = Product::where('slug', $product->slug)
            ->where('id', '!=', $product->id)
            ->exists();
        if ($slugConflict) {
            return back()->with('error', "Không thể khôi phục vì slug '{$product->slug}' đã được sử dụng bởi sản phẩm khác.");
        }

        $categoryExists = Category::where('id', $product->category_id)->exists();
        if (!$categoryExists) {
            return back()->with('error', 'Không thể khôi phục vì danh mục của sản phẩm này hiện không còn hoạt động.');
        }

        $product->restore();
        $this->auditLogService->record('product.restored', $product, ['slug' => $product->slug]);

        return redirect()->route('admin.products.index')->with('success', "Đã khôi phục sản phẩm '{$product->name}' thành công.");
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
