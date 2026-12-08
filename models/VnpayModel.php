<?php

class VnpayModel
{
    public static function isConfigured()
    {
        return VNP_TMNCODE !== '' && VNP_HASHSECRET !== '';
    }

    public static function buildPaymentUrl(array $order, $retry = false)
    {
        if (!self::isConfigured()) {
            throw new Exception('VNPay chưa được cấu hình (TMNCode / HashSecret).');
        }

        $maDon = trim((string) ($order['ma_don'] ?? ''));
        $amount = (int) round(((float) ($order['tong_thanh_toan'] ?? 0)) * 100);

        if ($maDon === '' || $amount <= 0) {
            throw new Exception('Thông tin đơn hàng không hợp lệ để thanh toán VNPay.');
        }

        $timezone = new DateTimeZone('Asia/Ho_Chi_Minh');
        $now = new DateTime('now', $timezone);
        $expire = (clone $now)->modify('+' . max(1, VNP_EXPIRE_MINUTES) . ' minutes');

        $params = [
            'vnp_Version'    => '2.1.0',
            'vnp_Command'    => 'pay',
            'vnp_TmnCode'    => VNP_TMNCODE,
            'vnp_Amount'     => $amount,
            'vnp_CreateDate' => $now->format('YmdHis'),
            'vnp_CurrCode'   => 'VND',
            'vnp_IpAddr'     => self::clientIp(),
            'vnp_Locale'     => 'vn',
            'vnp_OrderInfo'  => 'Thanh toan don hang ' . $maDon,
            'vnp_OrderType'  => 'other',
            'vnp_ReturnUrl'  => VNP_RETURN_URL,
            'vnp_TxnRef'     => self::txnRef($maDon, $retry),
            'vnp_ExpireDate' => $expire->format('YmdHis'),
        ];

        ksort($params);

        $query = http_build_query($params, '', '&');
        $secureHash = hash_hmac('sha512', self::buildHashData($params), VNP_HASHSECRET);

        return VNP_PAY_URL . '?' . $query . '&vnp_SecureHash=' . $secureHash;
    }

    public static function verifyResponse(array $params)
    {
        $ketQua = [
            'valid'      => false,
            'success'    => false,
            'ma_don'     => self::maDonFromTxnRef(self::value($params, 'vnp_TxnRef')),
            'amount'     => (int) self::value($params, 'vnp_Amount') / 100,
            'giao_dich'  => self::value($params, 'vnp_TransactionNo'),
            'ma_ket_qua' => self::value($params, 'vnp_ResponseCode'),
            'ngan_hang'  => self::value($params, 'vnp_BankCode'),
            'message'    => '',
        ];

        if (!self::isConfigured()) {
            $ketQua['message'] = 'VNPay chưa được cấu hình.';
            return $ketQua;
        }

        if (!self::verifySignature($params)) {
            $ketQua['message'] = 'Chữ ký phản hồi VNPay không hợp lệ.';
            return $ketQua;
        }

        $ketQua['valid'] = true;

        $transactionStatus = self::value($params, 'vnp_TransactionStatus');
        if ($ketQua['ma_ket_qua'] !== '00' || ($transactionStatus !== '' && $transactionStatus !== '00')) {
            $ketQua['message'] = self::responseMessage($ketQua['ma_ket_qua']);
            return $ketQua;
        }

        if ($ketQua['ma_don'] === '' || $ketQua['amount'] <= 0) {
            $ketQua['message'] = 'Phản hồi VNPay thiếu mã đơn hoặc số tiền.';
            return $ketQua;
        }

        $ketQua['success'] = true;
        $ketQua['message'] = 'Thanh toán VNPay thành công.';

        return $ketQua;
    }

    public static function responseMessage($code)
    {
        $messages = [
            '00' => 'Giao dịch thành công.',
            '07' => 'Trừ tiền thành công nhưng giao dịch bị nghi ngờ (liên quan tới đánh gian lận).',
            '09' => 'Giao dịch không thành công do thẻ hoặc tài khoản thanh toán đã thực hiện giao dịch cùng nội dung này.',
            '10' => 'Giao dịch không thành công do hết hạn chờ thanh toán.',
            '11' => 'Giao dịch không thành công do số tiền vượt quá hạn mức giao dịch.',
            '12' => 'Thẻ/tài khoản bị khóa.',
            '13' => 'Sai thông tin OTP.',
            '24' => 'Giao dịch không thành công do khách hàng hủy giao dịch.',
            '51' => 'Giao dịch không thành công do tài khoản không đủ số dư.',
            '65' => 'Giao dịch không thành công do vượt quá hạn mức giao dịch trong ngày.',
            '75' => 'Ngân hàng thanh toán đang bảo trì.',
            '79' => 'Giao dịch không thành công do nhập sai mật khẩu thanh toán quá số lần quy định.',
            '99' => 'Lỗi không xác định từ VNPay.',
        ];

        return $messages[(string) $code] ?? ('Giao dịch không thành công (mã lỗi ' . (string) $code . ').');
    }

    private static function verifySignature(array $params)
    {
        $secureHash = strtolower(self::value($params, 'vnp_SecureHash'));
        if ($secureHash === '' || self::value($params, 'vnp_TmnCode') !== VNP_TMNCODE) {
            return false;
        }

        $inputData = [];

        foreach ($params as $key => $value) {
            if (strpos((string) $key, 'vnp_') !== 0
                || $key === 'vnp_SecureHash'
                || $key === 'vnp_SecureHashType') {
                continue;
            }
            if (!is_scalar($value)) {
                return false;
            }
            $inputData[$key] = (string) $value;
        }

        ksort($inputData);
        $expected = hash_hmac('sha512', self::buildHashData($inputData), VNP_HASHSECRET);

        return hash_equals($expected, $secureHash);
    }

    private static function buildHashData(array $params)
    {
        $parts = [];

        foreach ($params as $key => $value) {
            $parts[] = urlencode((string) $key) . '=' . urlencode((string) $value);
        }

        return implode('&', $parts);
    }

    /**
     * vnp_TxnRef phai duy nhat trong ngay -> lan thu lai (retry) them hieu so.
     * @param string $maDon
     * @param bool $retry
     * @return string
     */
    private static function txnRef($maDon, $retry = false)
    {
        return $retry ? $maDon . '-' . time() : (string) $maDon;
    }

    /**
     * Lay lai ma don tu vnp_TxnRef (bo hieu so retry "-<timestamp>").
     * @param string $txnRef
     * @return string
     */
    public static function maDonFromTxnRef($txnRef)
    {
        return (string) preg_replace('/-\d+$/', '', trim((string) $txnRef));
    }

    private static function value(array $params, $key)
    {
        $value = $params[$key] ?? '';
        return is_scalar($value) ? (string) $value : '';
    }

    private static function clientIp()
    {
        foreach (['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP'] as $header) {
            $value = (string) ($_SERVER[$header] ?? '');
            foreach (explode(',', $value) as $ip) {
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    return $ip;
                }
            }
        }

        $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        return filter_var($remote, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? $remote : '127.0.0.1';
    }
}
