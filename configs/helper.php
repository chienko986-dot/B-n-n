<?php

if (!function_exists('debug')) {
    function debug($data)
    {
        echo '<pre>';
        print_r($data);
        die;
    }
}

if (!function_exists('format_price')) {
    /**
     * Dinh dang tien te: 45000 -> 45.000đ
     */
    function format_price($price)
    {
        return number_format((float) $price, 0, ',', '.') . 'đ';
    }
}

if (!function_exists('redirect_to')) {
    /**
     * Chuyen huong den 1 URL roi dung script
     */
    function redirect_to($url)
    {
        header('Location: ' . $url);
        exit;
    }
}

if (!function_exists('tinh_phi_giao_hang')) {
    /**
     * Tinh phi giao hang:
     *  - Don tu 99.000d tro len -> mien phi (0đ)
     *  - Nho hon -> 30.000đ
     */
    function tinh_phi_giao_hang($tongTienHang)
    {
        if ((float) $tongTienHang >= MIEN_PHI_GIAO_TU) {
            return 0;
        }

        return PHI_GIAO_HANG;
    }
}

if (!function_exists('cart_details')) {
    /**
     * Doc gio hang trong session va tinh tien TUYET DOI tu CSDL.
     * Khong lay gia/gui tu trinh duyet.
     *
     * Moi dong co the co lua chon: size / topping / ghi chu.
     * Don gia = gia mon + gia tang size + tong gia topping (lay tu CSDL).
     *
     * @return array [
     *   'items'          => danh sach mon da format (co key / size_ten / topping_list / ghi_chu),
     *   'so_mon'         => so dong mon,
     *   'so_luong'       => tong so luong,
     *   'tong_tien_hang' => tong tien hang,
     *   'phi_giao_hang'  => phi giao hang,
     *   'tong_thanh_toan'=> tong tien phai tra,
     * ]
     */
    function cart_details()
    {
        $ketQua = [
            'items'           => [],
            'so_mon'          => 0,
            'so_luong'        => 0,
            'tong_tien_hang'  => 0,
            'phi_giao_hang'   => 0,
            'tong_thanh_toan' => 0,
        ];

        $gioHang = CartModel::items();

        if (empty($gioHang)) {
            return $ketQua;
        }

        $productModel = new ProductModel();
        $idTrongGio   = CartModel::ids();
        $danhSachMon  = $productModel->findManyByIds($idTrongGio);

        // Lay size / topping cho cac mon trong gio (2 query cho toan bo gio)
        $dishModel    = new DishModel();
        $sizeTheoMon  = $dishModel->sizesFor($idTrongGio);
        $topTheoMon   = $dishModel->toppingsFor($idTrongGio);

        foreach ($gioHang as $key => $dong) {
            $idMon = (int) ($dong['id'] ?? $key);

            // Mon an da bi xoa hoac ngung ban -> xoa khoi gio hang
            if (!isset($danhSachMon[$idMon])) {
                CartModel::remove($key);
                continue;
            }

            $mon     = $danhSachMon[$idMon];
            $soLuong = max(1, (int) ($dong['so_luong'] ?? 1));
            $donGia  = (float) $mon['gia'];

            // ---- Lua chon: size (chi tinh size con ban) ----
            $sizeTen = null;
            $sizeId  = (int) ($dong['size_id'] ?? 0);

            if ($sizeId > 0) {
                foreach (($sizeTheoMon[$idMon] ?? []) as $size) {
                    if ((int) $size['id'] === $sizeId) {
                        $sizeTen = (string) $size['ten_size'];
                        $donGia += (float) $size['gia_tang'];
                        break;
                    }
                }
            }

            // ---- Lua chon: topping (chi tinh topping con ban) ----
            $topNames   = [];
            $topIdsChon = array_values(array_unique(array_filter(array_map(
                'intval',
                (array) ($dong['topping_ids'] ?? [])
            ))));

            foreach (($topTheoMon[$idMon] ?? []) as $top) {
                if (in_array((int) $top['id'], $topIdsChon, true)) {
                    $topNames[] = (string) $top['ten_topping'];
                    $donGia    += (float) $top['gia'];
                }
            }

            $ghiChu = trim((string) ($dong['ghi_chu'] ?? ''));

            $ketQua['items'][] = [
                'id'            => (int) $mon['id'],
                'key'           => (string) $key,
                'ten_mon'       => $mon['ten_mon'],
                'ten_danh_muc'  => $mon['ten_danh_muc'],
                'hinh_anh'      => $mon['hinh_anh'],
                'don_gia'       => $donGia,
                'so_luong'      => $soLuong,
                'thanh_tien'    => $donGia * $soLuong,
                'ton_kho'       => (int) $mon['so_luong_ton'],
                'het_hang'      => (int) $mon['so_luong_ton'] < $soLuong,
                'size_ten'      => $sizeTen,
                'topping_list'  => implode(', ', $topNames),
                'ghi_chu'       => $ghiChu,
            ];

            $ketQua['so_mon']       += 1;
            $ketQua['so_luong']    += $soLuong;
            $ketQua['tong_tien_hang'] += $donGia * $soLuong;
        }

        $ketQua['phi_giao_hang']   = tinh_phi_giao_hang($ketQua['tong_tien_hang']);
        $ketQua['tong_thanh_toan'] = $ketQua['tong_tien_hang'] + $ketQua['phi_giao_hang'];

        return $ketQua;
    }
}

if (!function_exists('set_flash')) {
    /**
     * Luu thong bao 1 lan (hien thi xong thi mat)
     */
    function set_flash($type, $message)
    {
        $_SESSION['flash'] = [
            'type'    => $type,
            'message' => $message,
        ];

        if (!isset($_SESSION['_flash'])) {
            $_SESSION['_flash'] = [];
        }
        $_SESSION['_flash'][$type] = $message;
    }
}

if (!function_exists('get_flash')) {
    /**
     * Lay thong bao 1 lan
     * Ho tro ca get_flash() (tra ve mang) hoac get_flash('success') (tra ve chuoi)
     * @param string|null $key
     * @return array|string|null
     */
    function get_flash($key = null)
    {
        if ($key !== null) {
            if (isset($_SESSION['_flash'][$key])) {
                $msg = $_SESSION['_flash'][$key];
                unset($_SESSION['_flash'][$key]);
                return $msg;
            }
            if (isset($_SESSION['flash']) && is_array($_SESSION['flash']) && ($_SESSION['flash']['type'] ?? '') === $key) {
                $msg = $_SESSION['flash']['message'];
                unset($_SESSION['flash']);
                return $msg;
            }
            return null;
        }

        if (empty($_SESSION['flash'])) {
            return null;
        }

        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);

        return $flash;
    }
}

if (!function_exists('field_error')) {
    /**
     * Hien thi thong bao loi cua 1 o form
     * @param array  $errors mang loi
     * @param string $key    ten o
     * @return string
     */
    function field_error($errors, $key)
    {
        if (empty($errors[$key])) {
            return '';
        }

        return '<div class="field-error"><i class="bi bi-exclamation-circle-fill"></i> '
            . htmlspecialchars($errors[$key], ENT_QUOTES, 'UTF-8') . '</div>';
    }
}

if (!function_exists('old_value')) {
    /**
     * Lay gia tri cu da nhap de hien thi lai khi co loi
     * @param array  $old
     * @param string $key
     * @return string
     */
    function old_value($old, $key)
    {
        return htmlspecialchars($old[$key] ?? '', ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('dia_chinh_du_lieu')) {
    /**
     * Doc du lieu dia chinh 2 cap: 34 tinh / thanh pho -> 3321 phuong / xa
     * (hieu luc 01/7/2025, theo Quyết định 19/2025/QĐ-TTg).
     * Nguon: HuyChuong/vietnam-administrative-units (CC BY 4.0),
     * du lieu den 20/09/2026. File JSON tai 1 lan, giua cac lan goi.
     * @return array
     */
    function dia_chinh_du_lieu()
    {
        static $duLieu = null;

        if ($duLieu === null) {
            $file = PATH_ROOT . 'assets/data/vn-address.json';

            $duLieu = is_readable($file)
                ? (json_decode((string) file_get_contents($file), true) ?: [])
                : [];
        }

        return $duLieu;
    }
}

if (!function_exists('dia_chinh_ten')) {
    /**
     * Tra ve ten tinh / xa tu id (2 cap, khong con cap huyen).
     *
     * @param string $tinhId
     * @param string $xaId
     * @return array ['tinh' => '', 'xa' => '']
     */
    function dia_chinh_ten($tinhId, $xaId)
    {
        $ketQua = ['tinh' => '', 'xa' => ''];

        foreach (dia_chinh_du_lieu() as $tinh) {
            if ((string) ($tinh['id'] ?? '') !== (string) $tinhId) {
                continue;
            }

            $ketQua['tinh'] = (string) ($tinh['name'] ?? '');

            foreach (($tinh['wards'] ?? []) as $xa) {
                if ((string) ($xa['id'] ?? '') === (string) $xaId) {
                    $ketQua['xa'] = (string) ($xa['name'] ?? '');
                    break 2;
                }
            }

            break;
        }

        return $ketQua;
    }
}

if (!function_exists('dia_chinh_ds_noi_thanh_ha_noi')) {
    /** Danh sách phường thuộc 12 quận nội thành Hà Nội trước đợt sắp xếp 2025. */
    function dia_chinh_ds_noi_thanh_ha_noi()
    {
        $ids = [
            '00004', '00008', '00025', '00070', '00082', '00097',
            '00091', '00103', '00118', '00127', '00136', '00145',
            '00160', '00166', '00175', '00190', '00199', '00226',
            '00229', '00235', '00256', '00283', '00292', '00301',
            '00316', '00322', '00328', '00331', '00337', '00340',
            '00352', '00364', '00367', '00592', '00598', '00602',
            '00611', '00613', '00619', '00622', '00634', '00637',
            '09552', '09556', '09562', '09568', '09886',
        ];
        $ketQua = [];

        foreach (dia_chinh_du_lieu() as $tinh) {
            if ((string) ($tinh['id'] ?? '') !== '01') {
                continue;
            }
            $phuong = array_values(array_filter($tinh['wards'] ?? [], function ($xa) use ($ids) {
                return in_array((string) ($xa['id'] ?? ''), $ids, true);
            }));
            $ketQua[] = ['id' => '01', 'name' => $tinh['name'] ?? 'Thành phố Hà Nội', 'wards' => $phuong];
            break;
        }

        return $ketQua;
    }
}

if (!function_exists('dia_chinh_la_noi_thanh_ha_noi')) {
    function dia_chinh_la_noi_thanh_ha_noi($tinhId, $xaId)
    {
        if ((string) $tinhId !== '01' || (string) $xaId === '') {
            return false;
        }
        foreach (dia_chinh_ds_noi_thanh_ha_noi() as $tinh) {
            foreach ($tinh['wards'] as $xa) {
                if ((string) $xa['id'] === (string) $xaId) {
                    return true;
                }
            }
        }
        return false;
    }
}

if (!function_exists('dia_chinh_ghep')) {
    /**
     * Noi thanh 1 chuoi dia chi day du de luu vao donhang.dia_chi_giao.
     *
     * @param string $soNha
     * @param string $tenXa
     * @param string $tenTinh
     * @return string
     */
    function dia_chinh_ghep($soNha, $tenXa, $tenTinh)
    {
        $phan = array_filter([
            trim((string) $soNha),
            trim((string) $tenXa),
            trim((string) $tenTinh),
        ], function ($v) {
            return $v !== '';
        });

        return implode(', ', $phan);
    }
}

if (!function_exists('upload_file')) {
    function upload_file($folder, $file)
    {
        $uploadDir = PATH_ASSETS_UPLOADS . trim($folder, '/');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        // Tạo tên file an toàn
        $extension = pathinfo($file["name"], PATHINFO_EXTENSION);
        $safeName = time() . '-' . bin2hex(random_bytes(4)) . '.' . strtolower($extension);
        $targetPath = $uploadDir . '/' . $safeName;
        $relativePath = trim($folder, '/') . '/' . $safeName;

        if (move_uploaded_file($file["tmp_name"], $targetPath)) {
            return $relativePath;
        }

        throw new Exception('Upload file không thành công!');
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token()
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf_token'];
    }
}

if (!function_exists('is_valid_csrf_token')) {
    function is_valid_csrf_token($token)
    {
        return is_string($token)
            && isset($_SESSION['_csrf_token'])
            && is_string($_SESSION['_csrf_token'])
            && hash_equals($_SESSION['_csrf_token'], $token);
    }
}

if (!function_exists('is_admin')) {
    function is_admin()
    {
        return !empty($_SESSION['user']) && ($_SESSION['user']['vai_tro'] ?? '') === 'admin';
    }
}

if (!function_exists('dish_image_url')) {
    function dish_image_url($path)
    {
        if (empty($path)) {
            return BASE_URL . 'assets/images/hero-bowl.jpg';
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        if (str_starts_with($path, 'assets/')) {
            return BASE_URL . $path;
        }
        return BASE_ASSETS_UPLOADS . $path;
    }
}

if (!function_exists('order_status_label')) {
    function order_status_label($status)
    {
        return match ($status) {
            'cho_xac_nhan' => 'Chờ xác nhận',
            'dang_chuan_bi' => 'Quán đang chuẩn bị món',
            'cho_shipper_lay' => 'Đang đợi shipper đến lấy',
            'dang_giao'    => 'Đang giao',
            'hoan_thanh'   => 'Hoàn thành',
            'huy'          => 'Đã hủy',
            default        => 'Không xác định',
        };
    }
}

if (!function_exists('order_awaiting_payment_confirm')) {
    /**
     * Don chuyen khoan dang cho admin xac nhan nhan tien.
     * Chi dung khi don van o buoc dau (cho_xac_nhan) - neu admin da day
     * trang thai don sang lam thi khach phai thay trang thai that.
     *
     * @param string $trangThai   trang_thai cua DONHANG
     * @param string $phuongThuc  phuong_thuc cua THANHTOAN
     * @param bool   $daThanhToan trang_thai_thanh_toan === 'da_tt'
     */
    function order_awaiting_payment_confirm($trangThai, $phuongThuc = '', $daThanhToan = false)
    {
        return $phuongThuc === 'chuyen_khoan'
            && !$daThanhToan
            && $trangThai === 'cho_xac_nhan';
    }
}

if (!function_exists('order_status_display')) {
    /**
     * Trang thai don hang cho giao dien khach hang (label / icon / tone).
     * Label + icon dong voi order_status_label()/order_status_badge() cua admin.
     *
     * @param string $trangThai   trang_thai cua DONHANG
     * @param string $phuongThuc  phuong_thuc cua THANHTOAN
     * @param bool   $daThanhToan trang_thai_thanh_toan === 'da_tt'
     * @return array [label, icon, tone]
     */
    function order_status_display($trangThai, $phuongThuc = '', $daThanhToan = false)
    {
        if (order_awaiting_payment_confirm($trangThai, $phuongThuc, $daThanhToan)) {
            return ['Chờ xác nhận thanh toán', 'bi-hourglass-split', 'warning'];
        }

        return match ($trangThai) {
            'cho_xac_nhan'    => ['Chờ xác nhận', 'bi-clock-history', 'warning'],
            'dang_chuan_bi'   => ['Quán đang chuẩn bị món', 'bi-fire', 'info'],
            'cho_shipper_lay' => ['Đang đợi shipper đến lấy', 'bi-box-seam', 'secondary'],
            'dang_giao'       => ['Đang giao', 'bi-truck', 'primary'],
            'hoan_thanh'      => ['Hoàn thành', 'bi-check-circle', 'success'],
            'huy'             => ['Đã hủy', 'bi-x-circle', 'danger'],
            default           => ['Không xác định', 'bi-question-circle', 'info'],
        };
    }
}

if (!function_exists('order_status_badge')) {
    function order_status_badge($status)
    {
        return match ($status) {
            'cho_xac_nhan' => '<span class="badge bg-warning text-dark"><i class="bi bi-clock-history me-1"></i>Chờ xác nhận</span>',
            'dang_chuan_bi' => '<span class="badge bg-info text-dark"><i class="bi bi-fire me-1"></i>Quán đang chuẩn bị món</span>',
            'cho_shipper_lay' => '<span class="badge bg-secondary"><i class="bi bi-box-seam me-1"></i>Đang đợi shipper đến lấy</span>',
            'dang_giao'    => '<span class="badge bg-primary"><i class="bi bi-truck me-1"></i>Đang giao</span>',
            'hoan_thanh'   => '<span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Hoàn thành</span>',
            'huy'          => '<span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Đã hủy</span>',
            default        => '<span class="badge bg-secondary">' . htmlspecialchars($status) . '</span>',
        };
    }
}
