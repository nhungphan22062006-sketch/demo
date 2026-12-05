<?php

namespace App\Services;

use App\Models\Setting;

class VietQrService
{
    /**
     * Build VietQR or custom QR payment data for a transfer amount and note.
     *
     * @return array<string, mixed>
     */
    public function getPaymentData(float $amount = 0, string $transferNote = ''): array
    {
        $bankCode = trim((string) Setting::get('bank_code', 'ACB'));
        $accountNumber = trim((string) Setting::get('bank_account_number', '123456789'));
        $accountName = trim((string) Setting::get('bank_account_name', 'CONG TY TNHH TATA FAST FOOD'));
        $bankInfo = (string) Setting::get('bank_account_info', '');
        $customQrImage = trim((string) Setting::get('bank_qr_image', ''));

        $qrUrl = null;
        $isCustomQr = false;

        if ($customQrImage !== '') {
            $qrUrl = $customQrImage;
            $isCustomQr = true;
        } elseif ($bankCode !== '' && $accountNumber !== '') {
            $query = array_filter([
                'amount' => $amount > 0 ? (string) (int) round($amount) : null,
                'addInfo' => $transferNote !== '' ? $transferNote : null,
                'accountName' => $accountName !== '' ? $accountName : null,
            ], fn ($v) => $v !== null);

            $qrUrl = sprintf(
                'https://img.vietqr.io/image/%s-%s-compact2.png',
                rawurlencode($bankCode),
                rawurlencode($accountNumber)
            );

            if (!empty($query)) {
                $qrUrl .= '?' . http_build_query($query);
            }
        }

        return [
            'qr_url' => $qrUrl,
            'is_custom_qr' => $isCustomQr,
            'bank_code' => $bankCode,
            'account_number' => $accountNumber,
            'account_name' => $accountName,
            'bank_info' => $bankInfo,
            'amount' => (int) round($amount),
            'transfer_note' => $transferNote,
        ];
    }
}
