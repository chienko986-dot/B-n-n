<?php

class PaymentController
{
    public function vnpayReturn()
    {
        $maDon = trim((string) ($_SESSION['ma_don_hang'] ?? ''));
        redirect_to(BASE_URL . ($maDon !== '' ? '?action=vnpay-pay&ma_don=' . urlencode($maDon) : '?action=orders'));
    }

    public function vnpayIpn()
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'demo' => true,
            'message' => 'VNPay thật không được sử dụng trong chế độ mô phỏng.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function payAgain()
    {
        $maDon = trim((string) ($_GET['ma_don'] ?? $_SESSION['ma_don_hang'] ?? ''));
        if ($maDon === '') {
            set_flash('error', 'Không tìm thấy đơn hàng để thanh toán.');
            redirect_to(BASE_URL . '?action=orders');
            return;
        }

        $donHang = (new OrderModel())->findByMaDon($maDon);
        $urlChiTiet = BASE_URL . '?action=order-detail&ma_don=' . urlencode($maDon);

        if (!$donHang || ($donHang['donhang']['phuong_thuc'] ?? '') !== 'vnpay') {
            set_flash('error', 'Đơn hàng này không thể thanh toán bằng VNPay Demo.');
            redirect_to($urlChiTiet);
            return;
        }

        $userId = (int) ($_SESSION['user']['id'] ?? 0);
        $ownerId = (int) ($donHang['donhang']['nguoidung_id'] ?? 0);
        if ($ownerId > 0 && $userId !== $ownerId && $maDon !== (string) ($_SESSION['ma_don_hang'] ?? '')) {
            set_flash('error', 'Bạn không có quyền thanh toán đơn hàng này.');
            redirect_to($urlChiTiet);
            return;
        }

        if (($donHang['donhang']['trang_thai_thanh_toan'] ?? '') === 'da_tt') {
            set_flash('success', 'Đơn hàng này đã được thanh toán.');
            redirect_to($urlChiTiet);
            return;
        }

        $pending = (new VnpayModel())->getOrCreatePending($maDon, 'qr');
        if (!$pending['ok']) {
            set_flash('error', $pending['message']);
            redirect_to($urlChiTiet);
            return;
        }

        $donHang['donhang']['tong_thanh_toan'] =
            (float) $donHang['donhang']['tong_tien'] + (float) $donHang['donhang']['phi_giao_hang'];
        $giaoDich = $pending['giao_dich'];
        $_SESSION['ma_don_hang'] = $maDon;

        $title = 'VNPay Demo - Cổng thanh toán';
        $view = 'vnpay-demo';
        require_once PATH_VIEW_MAIN;
    }

    public function processDemo()
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            redirect_to(BASE_URL);
            return;
        }

        if (!is_valid_csrf_token($_POST['_csrf_token'] ?? null)) {
            set_flash('error', 'Phiên làm việc đã hết hạn, vui lòng thử lại.');
            redirect_to(BASE_URL . '?action=orders');
            return;
        }

        $maDon = trim((string) ($_POST['ma_don'] ?? ''));
        $method = trim((string) ($_POST['method'] ?? ''));
        $outcome = trim((string) ($_POST['outcome'] ?? ''));
        $bankName = trim((string) ($_POST['bank_name'] ?? ''));

        $result = (new VnpayModel())->processPayment($maDon, $method, $outcome, $bankName);
        if (!$result['ok']) {
            set_flash('error', $result['message']);
            redirect_to(BASE_URL . '?action=vnpay-pay&ma_don=' . urlencode($maDon));
            return;
        }

        $_SESSION['vnpay_demo_result'] = $result;
        $_SESSION['ma_don_hang'] = $maDon;
        redirect_to(BASE_URL . '?action=vnpay-result&ma_don=' . urlencode($maDon));
    }

    public function demoResult()
    {
        $maDon = trim((string) ($_GET['ma_don'] ?? $_SESSION['ma_don_hang'] ?? ''));
        $donHang = $maDon !== '' ? (new OrderModel())->findByMaDon($maDon) : null;
        if (!$donHang) {
            set_flash('error', 'Không tìm thấy giao dịch VNPay Demo.');
            redirect_to(BASE_URL);
            return;
        }

        $transaction = (new VnpayModel())->getLatestTransaction($maDon);
        if (!$transaction) {
            set_flash('error', 'Không tìm thấy lịch sử giao dịch.');
            redirect_to(BASE_URL);
            return;
        }

        $sessionResult = $_SESSION['vnpay_demo_result'] ?? null;
        $status = $sessionResult['status'] ?? $transaction['trang_thai'];
        $result = [
            'status' => $status,
            'amount' => (float) $transaction['so_tien'],
            'giao_dich' => $transaction['ma_giao_dich'],
            'method' => $transaction['phuong_thuc'],
            'message' => $status === 'paid'
                ? 'Thanh toán VNPay Demo thành công.'
                : ($status === 'cancelled'
                    ? 'Giao dịch VNPay Demo đã bị hủy.'
                    : 'Thanh toán VNPay Demo thất bại.'),
        ];

        $donHang['donhang']['tong_thanh_toan'] =
            (float) $donHang['donhang']['tong_tien'] + (float) $donHang['donhang']['phi_giao_hang'];

        $methodLabel = !empty($sessionResult['bank_name'])
            ? (string) $sessionResult['bank_name']
            : ($result['method'] === 'qr'
                ? 'VNPAY-QR'
                : ($result['method'] === 'bank' ? 'Ngân hàng nội địa' : 'Thẻ ATM / Quốc tế'));

        $ketQua = [
            'success' => $status === 'paid',
            'paid' => $status === 'paid',
            'cancelled' => $status === 'cancelled',
            'status' => $status,
            'message' => $result['message'],
            'ma_don' => $maDon,
            'amount' => $result['amount'],
            'giao_dich' => $result['giao_dich'],
            'ngan_hang' => $methodLabel,
        ];

        unset($_SESSION['vnpay_demo_result']);

        $title = 'Kết quả VNPay Demo';
        $view = 'payment-result';
        require_once PATH_VIEW_MAIN;
    }
}
