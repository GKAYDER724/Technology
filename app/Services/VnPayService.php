<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Http\Request;
use RuntimeException;

class VnPayService
{
    /**
     * Tạo chuỗi tham số theo quy tắc ký của VNPay.
     */
    private function buildSignData(array $params): string
    {
        ksort($params);

        $parts = [];

        foreach ($params as $key => $value) {
            $parts[] = urlencode((string) $key)
                . '='
                . urlencode((string) $value);
        }

        return implode('&', $parts);
    }

    /**
     * Tạo URL thanh toán VNPay.
     */
    public function createPaymentUrl(
        Payment $payment,
        Request $request,
        string $orderInfo
    ): string {
        $config = config('services.vnpay');

        $tmnCode = trim((string) ($config['tmn_code'] ?? ''));
        $hashSecret = trim((string) ($config['hash_secret'] ?? ''));
        $paymentUrl = trim((string) ($config['url'] ?? ''));
        $returnUrl = trim((string) ($config['return_url'] ?? ''));

        if (
            $tmnCode === '' ||
            $hashSecret === '' ||
            $paymentUrl === '' ||
            $returnUrl === ''
        ) {
            throw new RuntimeException(
                'VNPay chưa được cấu hình đầy đủ.'
            );
        }

        if ($payment->status !== 'pending') {
            throw new RuntimeException(
                'Giao dịch không ở trạng thái chờ thanh toán.'
            );
        }

        if ((float) $payment->amount <= 0) {
            throw new RuntimeException(
                'Số tiền thanh toán không hợp lệ.'
            );
        }

        // VNPay yêu cầu số tiền VND nhân 100.
        $formattedAmount = number_format(
            (float) $payment->amount,
            2,
            '.',
            ''
        );

        $amount = (string) ((int) str_replace('.', '', $formattedAmount));

        $params = [
            'vnp_Version' => $config['version'] ?? '2.1.0',
            'vnp_Command' => $config['command'] ?? 'pay',
            'vnp_TmnCode' => $tmnCode,
            'vnp_Amount' => $amount,
            'vnp_CurrCode' => $config['currency'] ?? 'VND',
            'vnp_TxnRef' => $payment->payment_code,
            'vnp_OrderInfo' => $orderInfo,
            'vnp_OrderType' => 'other',
            'vnp_Locale' => $config['locale'] ?? 'vn',
            'vnp_ReturnUrl' => $returnUrl,
            'vnp_IpAddr' => $request->ip() ?: '127.0.0.1',
            'vnp_CreateDate' => now()->format('YmdHis'),
        ];

        ksort($params);

        $signData = $this->buildSignData($params);

        $secureHash = hash_hmac(
            'sha512',
            $signData,
            $hashSecret
        );

        // Chuỗi URL cũng được mã hóa theo urlencode.
        $query = $this->buildSignData($params);

        return $paymentUrl . '?'
            . $query
            . '&vnp_SecureHash='
            . $secureHash;
    }

    /**
     * Xác minh chữ ký dữ liệu VNPay trả về.
     */
    public function verifySignature(array $data): bool
    {
        $hashSecret = trim(
            (string) config('services.vnpay.hash_secret', '')
        );

        if ($hashSecret === '') {
            return false;
        }

        $receivedHash = strtolower(
            trim((string) ($data['vnp_SecureHash'] ?? ''))
        );

        if (
            $receivedHash === '' ||
            !preg_match('/^[a-f0-9]{128}$/', $receivedHash)
        ) {
            return false;
        }

        unset(
            $data['vnp_SecureHash'],
            $data['vnp_SecureHashType']
        );

        $params = [];

        foreach ($data as $key => $value) {
            if ($value !== null && !is_array($value)) {
                $params[$key] = (string) $value;
            }
        }

        $signData = $this->buildSignData($params);

        $calculatedHash = hash_hmac(
            'sha512',
            $signData,
            $hashSecret
        );

        return hash_equals(
            strtolower($calculatedHash),
            $receivedHash
        );
    }

    /**
     * Kiểm tra cấu hình VNPay.
     */
    public function isConfigured(): bool
    {
        $config = config('services.vnpay');

        return !empty($config['tmn_code'])
            && !empty($config['hash_secret'])
            && !empty($config['url'])
            && !empty($config['return_url'])
            && !empty($config['ipn_url']);
    }
}
