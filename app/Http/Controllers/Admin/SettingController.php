<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SettingRequest;
use App\Models\Setting;
use App\Services\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        protected MediaStorageService $mediaStorageService
    ) {
    }
    public function index(): View
    {
        $settings = [
            'site_name' => Setting::get('site_name', 'TATA Fast Food'),
            'hotline' => Setting::get('hotline', '1900 1234'),
            'email' => Setting::get('email', 'hotro@tata.vn'),
            'shipping_fee_default' => Setting::get('shipping_fee_default', '15000'),
            'free_shipping_threshold' => Setting::get('free_shipping_threshold', '300000'),
            'allow_guest_checkout' => Setting::get('allow_guest_checkout', '1'),
            'bank_code' => Setting::get('bank_code', 'ACB'),
            'bank_account_number' => Setting::get('bank_account_number', '123456789'),
            'bank_account_name' => Setting::get('bank_account_name', 'CONG TY TNHH TATA FAST FOOD'),
            'bank_qr_image' => Setting::get('bank_qr_image', ''),
            'bank_account_info' => Setting::get('bank_account_info', ''),
        ];

        return view('admin.settings.index', compact('settings'));
    }

    public function update(SettingRequest $request): RedirectResponse
    {
        $data = $request->validated();

        Setting::set('site_name', $data['site_name']);
        Setting::set('hotline', $data['hotline']);
        Setting::set('email', $data['email']);
        Setting::set('shipping_fee_default', (string) $data['shipping_fee_default']);
        Setting::set('free_shipping_threshold', (string) $data['free_shipping_threshold']);
        Setting::set('allow_guest_checkout', $request->boolean('allow_guest_checkout') ? '1' : '0');
        if ($request->has('bank_code')) {
            Setting::set('bank_code', strtoupper(trim((string) ($data['bank_code'] ?? ''))));
        }
        if ($request->has('bank_account_number')) {
            Setting::set('bank_account_number', trim((string) ($data['bank_account_number'] ?? '')));
        }
        if ($request->has('bank_account_name')) {
            Setting::set('bank_account_name', trim((string) ($data['bank_account_name'] ?? '')));
        }

        if ($request->boolean('remove_bank_qr_image')) {
            $this->deleteLocalQrIfExists(Setting::get('bank_qr_image'));
            Setting::set('bank_qr_image', '');
        } elseif ($request->hasFile('bank_qr_image_file')) {
            $this->deleteLocalQrIfExists(Setting::get('bank_qr_image'));
            $media = $this->mediaStorageService->storePublicFile(
                $request->file('bank_qr_image_file'),
                'qr',
                $request->user()
            );
            Setting::set('bank_qr_image', $this->mediaStorageService->toPublicUrl($media));
        } elseif ($request->has('bank_qr_image')) {
            Setting::set('bank_qr_image', trim((string) ($data['bank_qr_image'] ?? '')));
        }

        Setting::set('bank_account_info', $data['bank_account_info'] ?? '');

        return back()->with('success', 'Đã lưu cấu hình hệ thống thành công.');
    }

    private function deleteLocalQrIfExists(?string $path): void
    {
        if (!$path) {
            return;
        }

        if (str_starts_with($path, '/storage/qr/')) {
            $this->mediaStorageService->deleteStoredPublicUrlIfUnused($path, 'qr');
            return;
        }

        if (str_starts_with($path, '/images/qr/')) {
            $fullPath = public_path(ltrim($path, '/'));
            if (File::exists($fullPath)) {
                File::delete($fullPath);
            }
        }
    }
}
