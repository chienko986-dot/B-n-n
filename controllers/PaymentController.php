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
            // findByMaDon chi tra tong_tien + phi_giao_hang -> tinh tong_thanh_toan
            $don = $donHang['donhang'];
            $don['tong_thanh_toan'] = (float) $don['tong_tien'] + (float) $don['phi_giao_hang'];

            redirect_to(VnpayModel::buildPaymentUrl($don, true));
        } catch (Exception $e) {
            set_flash('error', $e->getMessage());
            redirect_to($urlChiTiet);
        }
    }

    /**
     * Cong thanh toan VNPay MO PHONG (VNP_SIMULATE) - da cap nhat buoc nhu VNPay that.
     *
     * Luong: chon ngan hang -> nhap the -> OTP -> ket qua.
     * Trang thai luu trong $_SESSION['vnpay_sim']; moi buoc dung PRG redirect.
     *
     * GET  buoc: 1 | 2 | 3 | thanh-cong | loi | huy | tra-ve
     * POST hanh_dong: chon_ngan_hang | nhap_the | xac_nhan_otp | thu_lai
     * View render standalone (khong header/footer cua site) nhu cong thanh toan that.
     */
    public function vnpaySimulate()
    {
        if (!VnpayModel::isSimulated()) {
            set_flash('error', 'Chế độ mô phỏng VNPay đang tắt.');
            redirect_to(BASE_URL);
            return;
        }

        $maDon = trim((string) ($_GET['ma_don'] ?? $_POST['ma_don'] ?? $_SESSION['ma_don_hang'] ?? ''));

        if ($maDon === '') {
            set_flash('error', 'Không tìm thấy đơn hàng cần thanh toán.');
            redirect_to(BASE_URL . '?action=orders');
            return;
        }

        $orderModel = new OrderModel();
        $donHang    = $orderModel->findByMaDon($maDon);

        // Chi mo phong duoc don cua minh (giong quyen xem trang chi tiet / QR)
        $userId       = (int) ($_SESSION['user']['id'] ?? 0);
        $laDonCuaMinh = $donHang && (
            $maDon === (string) ($_SESSION['ma_don_hang'] ?? '')
            || ($userId > 0 && (int) ($donHang['donhang']['nguoidung_id'] ?? 0) === $userId)
        );

        if (!$laDonCuaMinh) {
            set_flash('error', 'Không tìm thấy đơn hàng cần thanh toán.');
            redirect_to(BASE_URL . '?action=orders');
            return;
        }

        $don = $donHang['donhang'];

        if (($don['phuong_thuc'] ?? '') !== 'vnpay') {
            set_flash('error', 'Đơn hàng này không sử dụng hình thức thanh toán VNPay.');
            redirect_to(BASE_URL . '?action=order-detail&ma_don=' . urlencode($maDon));
            return;
        }

        $tongThanhToan = (float) $don['tong_tien'] + (float) $don['phi_giao_hang'];
        $daThanhToan   = ($don['trang_thai_thanh_toan'] ?? '') === 'da_tt';
        $urlSim        = BASE_URL . '?action=vnpay-simulate&ma_don=' . urlencode($maDon);

        if ($daThanhToan) {
            set_flash('success', 'Đơn hàng này đã được thanh toán.');
            redirect_to(BASE_URL . '?action=order-detail&ma_don=' . urlencode($maDon));
            return;
        }

        // ---------- Trang thai mo phong (session) ----------
        $sim = $_SESSION['vnpay_sim'] ?? null;
        if (!is_array($sim) || ($sim['ma_don'] ?? '') !== $maDon) {
            $sim = $this->simStateMoi($maDon);
        }

        // ---------- POST: xu ly hanh dong moi buoc ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!is_valid_csrf_token($_POST['_csrf_token'] ?? null)) {
                set_flash('error', 'Phiên làm việc đã hết hạn, vui lòng tải lại trang.');
                redirect_to($urlSim . '&buoc=1');
                return;
            }

            $hanhDong = (string) ($_POST['hanh_dong'] ?? '');

            switch ($hanhDong) {
                case 'chon_ngan_hang':
                    $nganHang = strtoupper(trim((string) ($_POST['ngan_hang'] ?? '')));

                    if (!isset($this->dsNganHang()[$nganHang])) {
                        $sim['thong_bao'] = 'Vui lòng chọn ngân hàng.';
                        $_SESSION['vnpay_sim'] = $sim;
                        redirect_to($urlSim . '&buoc=1');
                        return;
                    }

                    $sim['ngan_hang']    = $nganHang;
                    $sim['thong_bao']    = '';
                    $_SESSION['vnpay_sim'] = $sim;
                    redirect_to($urlSim . '&buoc=2');
                    return;

                case 'nhap_the':
                    $soThe = preg_replace('/\D/', '', (string) ($_POST['so_the'] ?? ''));

                    if (strlen($soThe) < 13 || strlen($soThe) > 19) {
                        $sim['thong_bao'] = 'Số thẻ không hợp lệ (13-19 chữ số).';
                        $_SESSION['vnpay_sim'] = $sim;
                        redirect_to($urlSim . '&buoc=2');
                        return;
                    }

                    $sim['so_the'] = $soThe;
                    $maKetQuaThe   = $this->ketQuaTheTest($soThe);

                    // The that bai troc OTP -> trang loi (giong VNPay that)
                    if ($maKetQuaThe !== '') {
                        $sim['ma_ket_qua'] = $maKetQuaThe;
                        $sim['thong_bao']  = '';
                        $_SESSION['vnpay_sim'] = $sim;
                        redirect_to($urlSim . '&buoc=loi');
                        return;
                    }

                    $sim['ma_otp']      = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                    $sim['otp_het_han'] = time() + 120;
                    $sim['lan_sai']     = 0;
                    $sim['otp_ok']      = false;
                    $sim['ma_ket_qua']  = '';
                    $sim['thong_bao']   = '';
                    $_SESSION['vnpay_sim'] = $sim;
                    redirect_to($urlSim . '&buoc=3');
                    return;

                case 'xac_nhan_otp':
                    if (($sim['ma_otp'] ?? '') === '') {
                        redirect_to($urlSim . '&buoc=1');
                        return;
                    }

                    // Het han OTP -> tao ma moi (giong hanh vi gui lai ma)
                    if (time() > (int) ($sim['otp_het_han'] ?? 0)) {
                        $sim['ma_otp']      = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                        $sim['otp_het_han'] = time() + 120;
                        $sim['thong_bao']   = 'Mã OTP đã hết hạn, mã mới đã được gửi lại.';
                        $_SESSION['vnpay_sim'] = $sim;
                        redirect_to($urlSim . '&buoc=3');
                        return;
                    }

                    if (trim((string) ($_POST['ma_otp'] ?? '')) === $sim['ma_otp']) {
                        $sim['otp_ok']     = true;
                        $sim['thong_bao']  = '';
                        $_SESSION['vnpay_sim'] = $sim;
                        redirect_to($urlSim . '&buoc=thanh-cong');
                        return;
                    }

                    $sim['lan_sai'] = (int) ($sim['lan_sai'] ?? 0) + 1;

                    // 3 lan sai -> loi 13, khong cho thu nua
                    if ($sim['lan_sai'] >= 3) {
                        $sim['ma_ket_qua'] = '13';
                        $sim['thong_bao']  = '';
                        $_SESSION['vnpay_sim'] = $sim;
                        redirect_to($urlSim . '&buoc=loi');
                        return;
                    }

                    $sim['thong_bao'] = 'Mã OTP không đúng. Lần thử ' . $sim['lan_sai'] . '/3.';
                    $_SESSION['vnpay_sim'] = $sim;
                    redirect_to($urlSim . '&buoc=3');
                    return;

                case 'thu_lai':
                    $_SESSION['vnpay_sim'] = $this->simStateMoi($maDon);
                    redirect_to($urlSim . '&buoc=1');
                    return;

                default:
                    redirect_to($urlSim . '&buoc=1');
                    return;
            }
        }

        // ---------- GET: chuyen buoc / trang ket qua ----------
        $buoc = (string) ($_GET['buoc'] ?? '1');

        switch ($buoc) {
            // Khach huy giao dich -> tra ve VNPay voi ma 24
            case 'huy':
                unset($_SESSION['vnpay_sim']);
                try {
                    redirect_to(VnpayModel::buildSimulatedReturnUrl($maDon, $tongThanhToan, '24'));
                } catch (Exception $e) {
                    set_flash('error', $e->getMessage());
                    redirect_to($urlSim . '&buoc=1');
                }
                return;

            // Trang loi: quay ve cua hang voi ma ket qua da luu
            case 'tra-ve':
                $maKetQua = (string) ($sim['ma_ket_qua'] ?? '');
                if ($maKetQua === '') {
                    redirect_to($urlSim . '&buoc=1');
                    return;
                }
                unset($_SESSION['vnpay_sim']);
                try {
                    redirect_to(VnpayModel::buildSimulatedReturnUrl($maDon, $tongThanhToan, $maKetQua));
                } catch (Exception $e) {
                    set_flash('error', $e->getMessage());
                    redirect_to($urlSim . '&buoc=1');
                }
                return;

            case '2':
                if (($sim['ngan_hang'] ?? '') === '') {
                    redirect_to($urlSim . '&buoc=1');
                    return;
                }
                break;

            case '3':
                if (($sim['ma_otp'] ?? '') === '') {
                    redirect_to($urlSim . '&buoc=1');
                    return;
                }
                if (time() > (int) ($sim['otp_het_han'] ?? 0)) {
                    $sim['ma_otp']      = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                    $sim['otp_het_han'] = time() + 120;
                    $sim['thong_bao']   = 'Mã OTP đã hết hạn, mã mới đã được gửi lại.';
                    $_SESSION['vnpay_sim'] = $sim;
                }
                break;

            case 'thanh-cong':
                if (empty($sim['otp_ok'])) {
                    redirect_to($urlSim . '&buoc=1');
                    return;
                }
                break;

            case 'loi':
                if (($sim['ma_ket_qua'] ?? '') === '') {
                    redirect_to($urlSim . '&buoc=1');
                    return;
                }
                break;

            case '1':
            default:
                // Buoc 1 = bat dau moi -> reset trang thai
                $buoc = '1';
                $sim  = $this->simStateMoi($maDon);
                $_SESSION['vnpay_sim'] = $sim;
                break;
        }

        // URL tra ve co chu ky cho trang thanh cong
        $urlTraVe = '';
        if ($buoc === 'thanh-cong') {
            try {
                $urlTraVe = VnpayModel::buildSimulatedReturnUrl($maDon, $tongThanhToan, '00');
            } catch (Exception $e) {
                set_flash('error', $e->getMessage());
                redirect_to($urlSim . '&buoc=1');
                return;
            }
        }

        $nganHangs = $this->dsNganHang();

        require PATH_VIEW . 'vnpay-simulate.php';
        exit;
    }

    /**
     * Trang thai mo phong moi cho 1 don hang.
     */
    private function simStateMoi($maDon)
    {
        return [
            'ma_don'      => (string) $maDon,
            'ngan_hang'   => '',
            'so_the'      => '',
            'ma_otp'      => '',
            'otp_het_han' => 0,
            'lan_sai'     => 0,
            'otp_ok'      => false,
            'ma_ket_qua'  => '',
            'thong_bao'  => '',
        ];
    }

    /**
     * Danh sach ngan hang trong cong mo phong (ma => ten + mau logo).
     */
    private function dsNganHang()
    {
        return [
            'VCB'  => ['ten' => 'Vietcombank',  'mau' => '#0066B3'],
            'BIDV' => ['ten' => 'BIDV',         'mau' => '#005EA6'],
            'TCB'  => ['ten' => 'Techcombank',  'mau' => '#00994D'],
            'VIB'  => ['ten' => 'VIB',          'mau' => '#0072BC'],
            'ACB'  => ['ten' => 'ACB',          'mau' => '#005596'],
            'MB'   => ['ten' => 'MB Bank',      'mau' => '#0066B3'],
            'VPB'  => ['ten' => 'VPBank',       'mau' => '#0072BC'],
            'SHB'  => ['ten' => 'SHB',          'mau' => '#0072BC'],
            'HDB'  => ['ten' => 'HDBank',       'mau' => '#00873C'],
            'TPB'  => ['ten' => 'TPBank',       'mau' => '#00A9E5'],
            'MSB'  => ['ten' => 'MSB',          'mau' => '#005596'],
            'SAC'  => ['ten' => 'Sacombank',    'mau' => '#0066B3'],
        ];
    }

    /**
     * The thu nghiem -> ma ket qua VNPay ('' = thanh cong, di qua OTP).
     */
    private function ketQuaTheTest($soThe)
    {
        $map = [
            '4512345678901234' => '',
            '5200000000000005' => '51',
            '4000000000000002' => '12',
            '4111111111111111' => '07',
            '4000000000000069' => '10',
        ];

        return $map[$soThe] ?? '';
    }

    private function ipnResponse($code, $message)
    {
        echo json_encode(['RspCode' => $code, 'Message' => $message], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
