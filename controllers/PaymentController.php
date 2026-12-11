<?php

class PaymentController
{
    public function vnpayReturn()
    {
        $ketQua = VnpayModel::verifyResponse($_GET);
        $maDon = $ketQua['ma_don'] !== ''
            ? $ketQua['ma_don']
            : (string) ($_SESSION['ma_don_hang'] ?? '');

        $ketQua['ma_don'] = $maDon;
        $ketQua['paid'] = false;
        $ketQua['success'] = $ketQua['success'] === true;

        $orderModel = new OrderModel();
        $donHang = $maDon !== '' ? $orderModel->findByMaDon($maDon) : null;

        if (!$ketQua['valid']) {
            $ketQua['success'] = false;
        } elseif (!$donHang) {
            $ketQua['success'] = false;
            $ketQua['message'] = 'Không tìm thấy đơn hàng tương ứng với giao dịch VNPay.';
        } elseif (($donHang['donhang']['phuong_thuc'] ?? '') !== 'vnpay') {
            $ketQua['success'] = false;
            $ketQua['message'] = 'Đơn hàng này không sử dụng hình thức thanh toán VNPay.';
        } elseif (($donHang['donhang']['trang_thai_thanh_toan'] ?? '') === 'da_tt') {
            $ketQua['paid'] = true;
            $ketQua['success'] = true;
            $ketQua['message'] = 'Đơn hàng đã được thanh toán trước đó.';
        } elseif ($ketQua['success']) {
            $xacNhan = $orderModel->markVnpayPaid($maDon, $ketQua);

            // '02' = IPN da truoc confirm (race) -> don van coi da thanh toan
            if ($xacNhan['ok'] || ($xacNhan['error'] ?? '') === '02') {
                $ketQua['paid'] = true;
                $ketQua['message'] = $xacNhan['message'];
                $_SESSION['ma_don_hang'] = $maDon;
            } else {
                $ketQua['success'] = false;
                $ketQua['message'] = $xacNhan['message'];
            }
        }

        $title = 'Kết quả thanh toán - AnLaMe';
        $view  = 'payment-result';

        require_once PATH_VIEW_MAIN;
    }

    public function vnpayIpn()
    {
        header('Content-Type: application/json; charset=utf-8');

        $params = array_merge($_GET, $_POST);
        $ketQua = VnpayModel::verifyResponse($params);

        if (!$ketQua['valid']) {
            $this->ipnResponse('97', 'Invalid Signature');
        }

        $maDon = $ketQua['ma_don'];
        $orderModel = new OrderModel();
        $donHang = $maDon !== '' ? $orderModel->findByMaDon($maDon) : null;

        if (!$donHang || ($donHang['donhang']['phuong_thuc'] ?? '') !== 'vnpay') {
            $this->ipnResponse('01', 'Order Not Found');
        }

        if (($donHang['donhang']['trang_thai_thanh_toan'] ?? '') === 'da_tt') {
            $this->ipnResponse('02', 'Order Already Confirmed');
        }

        if (!$ketQua['success']) {
            $this->ipnResponse('00', 'Confirm Success');
        }

        $xacNhan = $orderModel->markVnpayPaid($maDon, $ketQua);

        if ($xacNhan['ok']) {
            $this->ipnResponse('00', 'Confirm Success');
        }

        $this->ipnResponse($xacNhan['error'] ?? '99', $xacNhan['message'] ?? 'Unknown Error');
    }

    public function payAgain()
    {
        $maDon = trim((string) ($_GET['ma_don'] ?? $_SESSION['ma_don_hang'] ?? ''));

        if ($maDon === '') {
            set_flash('error', 'Không tìm thấy đơn hàng để thanh toán lại.');
            redirect_to(BASE_URL . '?action=order-detail');
        }

        $donHang = (new OrderModel())->findByMaDon($maDon);
        $urlChiTiet = BASE_URL . '?action=order-detail&ma_don=' . urlencode($maDon);

        if (!$donHang || ($donHang['donhang']['phuong_thuc'] ?? '') !== 'vnpay') {
            set_flash('error', 'Đơn hàng này không thể thanh toán qua VNPay.');
            redirect_to($urlChiTiet);
        }

        if (($donHang['donhang']['trang_thai_thanh_toan'] ?? '') === 'da_tt') {
            set_flash('success', 'Đơn hàng này đã được thanh toán.');
            redirect_to($urlChiTiet);
        }

        try {
            redirect_to(VnpayModel::buildPaymentUrl($donHang['donhang'], true));
        } catch (Exception $e) {
            set_flash('error', $e->getMessage());
            redirect_to($urlChiTiet);
        }
    }

    private function ipnResponse($code, $message)
    {
        echo json_encode(['RspCode' => $code, 'Message' => $message], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
