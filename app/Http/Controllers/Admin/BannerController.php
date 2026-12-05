<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BannerRequest;
use App\Models\Banner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BannerController extends Controller
{
    public function index(): View
    {
        $banners = Banner::orderBy('sort_order')->latest()->paginate(15);

        return view('admin.banners.index', compact('banners'));
    }

    public function create(): View
    {
        return view('admin.banners.create');
    }

    public function store(BannerRequest $request): RedirectResponse
    {
        $data = $this->prepareBannerData($request);
        Banner::create($data);

        return redirect()->route('admin.banners.index')->with('success', 'Thêm banner mới thành công.');
    }

    public function edit(Banner $banner): View
    {
        return view('admin.banners.edit', compact('banner'));
    }

    public function update(BannerRequest $request, Banner $banner): RedirectResponse
    {
        $data = $this->prepareBannerData($request, $banner);
        $banner->update($data);

        return redirect()->route('admin.banners.index')->with('success', 'Cập nhật banner thành công.');
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $this->deleteUploadedImageIfLocal($banner->image);
        $banner->delete();

        return redirect()->route('admin.banners.index')->with('success', 'Đã xóa banner thành công.');
    }

    public function toggleStatus(Banner $banner): RedirectResponse
    {
        $banner->status = ($banner->status === 'active') ? 'inactive' : 'active';
        $banner->save();

        return back()->with('success', "Đã đổi trạng thái banner sang '{$banner->status}'.");
    }

    /**
     * Prepare validated payload and handle optional uploaded banner image.
     *
     * @return array<string, mixed>
     */
    private function prepareBannerData(BannerRequest $request, ?Banner $existingBanner = null): array
    {
        $data = $request->safe()->except(['image_file']);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        if ($request->hasFile('image_file')) {
            $uploadDir = public_path('images/banners/uploads');
            if (!File::isDirectory($uploadDir)) {
                File::makeDirectory($uploadDir, 0755, true);
            }

            $file = $request->file('image_file');
            $filename = 'banner-' . Str::uuid() . '.' . $file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);

            if ($existingBanner) {
                $this->deleteUploadedImageIfLocal($existingBanner->image);
            }

            $data['image'] = '/images/banners/uploads/' . $filename;
        }

        return $data;
    }

    private function deleteUploadedImageIfLocal(?string $imagePath): void
    {
        if ($imagePath && str_starts_with($imagePath, '/images/banners/uploads/')) {
            $fullPath = public_path(ltrim($imagePath, '/'));
            if (File::exists($fullPath)) {
                File::delete($fullPath);
            }
        }
    }
}
