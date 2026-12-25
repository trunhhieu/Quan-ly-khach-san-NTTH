<?php

namespace App\Services;

class VietQrService
{
    /**
     * @return array{bankName: string, accountNo: string, accountName: string, bankBin: string}
     */
    public function bankInfo(): array
    {
        return [
            'bankBin' => (string) config('vietqr.bank_bin', '970422'),
            'bankName' => (string) config('vietqr.bank_name', 'MB Bank (Ngân hàng Quân đội)'),
            'accountNo' => (string) config('vietqr.account_no', '090123456789'),
            'accountName' => (string) config('vietqr.account_name', 'NTTH HOTELS RESORTS'),
        ];
    }

    public function memo(int $bookingId): string
    {
        return 'NTTH-' . $bookingId;
    }

    public function paymentUrl(int $bookingId, float $amount): string
    {
        $info = $this->bankInfo();

        return sprintf(
            'https://img.vietqr.io/image/%s-%s-compact2.png?amount=%d&addInfo=%s&accountName=%s',
            rawurlencode($info['bankBin']),
            rawurlencode($info['accountNo']),
            (int) round($amount),
            rawurlencode($this->memo($bookingId)),
            rawurlencode($info['accountName']),
        );
    }
}
