<?php

class VnpayModel extends BaseModel
{
    public static function isConfigured()
    {
        return true;
    }

    public static function buildPaymentUrl(array $order)
    {
        $maDon = trim((string) ($order['ma_don'] ?? ''));
        $tongTien = (float) ($order['tong_thanh_toan'] ?? 0);

        if ($maDon === '' || $tongTien <= 0) {
            throw new Exception('Thông tin đơn hàng không hợp lệ để thanh toán VNPay Demo.');
        }

        return BASE_URL . '?action=vnpay-pay&ma_don=' . urlencode($maDon);
    }

    public function ensureDemoSchema()
    {
        $this->pdo->exec(
            "ALTER TABLE thanhtoan
             MODIFY phuong_thuc ENUM('tien_mat','chuyen_khoan','vnpay') NOT NULL"
        );

        $hasMaGiaoDich = $this->pdo->query("SHOW COLUMNS FROM thanhtoan LIKE 'ma_giao_dich'")->fetch();
        if (!$hasMaGiaoDich) {
            $this->pdo->exec(
                "ALTER TABLE thanhtoan
                 ADD COLUMN ma_giao_dich VARCHAR(50) NULL AFTER ngay_thanh_toan,
                 ADD COLUMN ma_ket_qua VARCHAR(20) NULL AFTER ma_giao_dich,
                 ADD COLUMN ngan_hang VARCHAR(50) NULL AFTER ma_ket_qua,
                 ADD INDEX idx_thanhtoan_ma_giao_dich (ma_giao_dich)"
            );
        } else {
            $hasMaKetQua = $this->pdo->query("SHOW COLUMNS FROM thanhtoan LIKE 'ma_ket_qua'")->fetch();
            $hasNganHang = $this->pdo->query("SHOW COLUMNS FROM thanhtoan LIKE 'ngan_hang'")->fetch();
            if (!$hasMaKetQua) {
                $this->pdo->exec("ALTER TABLE thanhtoan ADD COLUMN ma_ket_qua VARCHAR(20) NULL AFTER ma_giao_dich");
            }
            if (!$hasNganHang) {
                $this->pdo->exec("ALTER TABLE thanhtoan ADD COLUMN ngan_hang VARCHAR(50) NULL AFTER ma_ket_qua");
            }
        }

        $this->pdo->exec(
            "CREATE TABLE IF NOT EXISTS giaodich_thanhtoan (
                id INT AUTO_INCREMENT PRIMARY KEY,
                donhang_id INT NOT NULL,
                ma_giao_dich VARCHAR(50) NOT NULL,
                so_tien DECIMAL(12,2) NOT NULL,
                phuong_thuc ENUM('qr','bank','atm') NOT NULL,
                trang_thai ENUM('pending','paid','failed','cancelled') NOT NULL DEFAULT 'pending',
                ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                ngay_cap_nhat DATETIME NULL,
                CONSTRAINT uq_giaodich_ma UNIQUE (ma_giao_dich),
                CONSTRAINT fk_giaodich_donhang FOREIGN KEY (donhang_id)
                    REFERENCES donhang(id) ON UPDATE CASCADE ON DELETE CASCADE,
                INDEX idx_giaodich_donhang (donhang_id),
                INDEX idx_giaodich_trang_thai (trang_thai)
            ) ENGINE=InnoDB"
        );
    }

    public function getOrCreatePending($maDon, $method = 'qr')
    {
        $method = in_array($method, ['qr', 'bank', 'atm'], true) ? $method : 'qr';
        $this->ensureDemoSchema();

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                "SELECT dh.id, dh.tong_tien, dh.phi_giao_hang,
                        tt.id AS tt_id, tt.trang_thai AS tt_status
                 FROM donhang dh
                 JOIN thanhtoan tt ON tt.donhang_id = dh.id
                 WHERE dh.ma_don = ? AND tt.phuong_thuc = 'vnpay'
                 LIMIT 1 FOR UPDATE"
            );
            $stmt->execute([$maDon]);
            $order = $stmt->fetch();

            if (!$order) {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Không tìm thấy đơn VNPay Demo.'];
            }

            if ($order['tt_status'] === 'da_tt') {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Đơn hàng đã thanh toán thành công.'];
            }

            $amount = (float) $order['tong_tien'] + (float) $order['phi_giao_hang'];
            $stmt = $this->pdo->prepare(
                "SELECT * FROM giaodich_thanhtoan
                 WHERE donhang_id = ? AND trang_thai = 'pending'
                 ORDER BY id DESC LIMIT 1 FOR UPDATE"
            );
            $stmt->execute([(int) $order['id']]);
            $pending = $stmt->fetch();

            if (!$pending) {
                $code = 'DEMO-' . strtoupper(substr(bin2hex(random_bytes(6)), 0, 12));
                $stmt = $this->pdo->prepare(
                    "INSERT INTO giaodich_thanhtoan
                        (donhang_id, ma_giao_dich, so_tien, phuong_thuc, trang_thai)
                     VALUES (?, ?, ?, ?, 'pending')"
                );
                $stmt->execute([(int) $order['id'], $code, $amount, $method]);
                $pending = [
                    'id' => (int) $this->pdo->lastInsertId(),
                    'ma_giao_dich' => $code,
                    'so_tien' => $amount,
                    'phuong_thuc' => $method,
                    'trang_thai' => 'pending',
                ];
            } else {
                $stmt = $this->pdo->prepare(
                    "UPDATE giaodich_thanhtoan SET phuong_thuc = ?, ngay_cap_nhat = NOW() WHERE id = ?"
                );
                $stmt->execute([$method, (int) $pending['id']]);
                $pending['phuong_thuc'] = $method;
            }

            $this->pdo->commit();
            return [
                'ok' => true,
                'giao_dich' => $pending,
                'amount' => $amount,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function processPayment($maDon, $method, $outcome, $bankName = '')
    {
        $method = in_array($method, ['qr', 'bank', 'atm'], true) ? $method : '';
        $outcome = in_array($outcome, ['paid', 'failed', 'cancelled'], true) ? $outcome : '';
        $bankName = trim((string) $bankName);

        if ($method === '' || $outcome === '') {
            return ['ok' => false, 'message' => 'Thông tin giao dịch mô phỏng không hợp lệ.'];
        }

        $this->ensureDemoSchema();
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                "SELECT dh.id, dh.tong_tien, dh.phi_giao_hang,
                        tt.id AS tt_id, tt.trang_thai AS tt_status
                 FROM donhang dh
                 JOIN thanhtoan tt ON tt.donhang_id = dh.id
                 WHERE dh.ma_don = ? AND tt.phuong_thuc = 'vnpay'
                 LIMIT 1 FOR UPDATE"
            );
            $stmt->execute([$maDon]);
            $order = $stmt->fetch();

            if (!$order) {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Không tìm thấy đơn VNPay Demo.'];
            }

            if ($order['tt_status'] === 'da_tt') {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Đơn hàng đã thanh toán thành công, không thể thanh toán trùng.'];
            }

            $amount = (float) $order['tong_tien'] + (float) $order['phi_giao_hang'];
            $stmt = $this->pdo->prepare(
                "SELECT * FROM giaodich_thanhtoan
                 WHERE donhang_id = ? AND trang_thai = 'pending'
                 ORDER BY id DESC LIMIT 1 FOR UPDATE"
            );
            $stmt->execute([(int) $order['id']]);
            $transaction = $stmt->fetch();

            if (!$transaction) {
                $code = 'DEMO-' . strtoupper(substr(bin2hex(random_bytes(6)), 0, 12));
                $stmt = $this->pdo->prepare(
                    "INSERT INTO giaodich_thanhtoan
                        (donhang_id, ma_giao_dich, so_tien, phuong_thuc, trang_thai)
                     VALUES (?, ?, ?, ?, 'pending')"
                );
                $stmt->execute([(int) $order['id'], $code, $amount, $method]);
                $transactionId = (int) $this->pdo->lastInsertId();
                $transactionCode = $code;
            } else {
                $transactionId = (int) $transaction['id'];
                $transactionCode = (string) $transaction['ma_giao_dich'];
                if (abs((float) $transaction['so_tien'] - $amount) > 0.01) {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'message' => 'Số tiền giao dịch không khớp với đơn hàng.'];
                }
            }

            $stmt = $this->pdo->prepare(
                "UPDATE giaodich_thanhtoan
                 SET trang_thai = ?, phuong_thuc = ?, ngay_cap_nhat = NOW()
                 WHERE id = ? AND trang_thai = 'pending'"
            );
            $stmt->execute([$outcome, $method, $transactionId]);

            if ($stmt->rowCount() !== 1) {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Giao dịch không còn ở trạng thái pending.'];
            }

            if ($outcome === 'paid') {
                $defaultLabel = $method === 'qr'
                    ? 'VNPAY-QR'
                    : ($method === 'bank' ? 'Ngân hàng nội địa' : 'Thẻ thanh toán');
                $methodLabel = $bankName !== '' ? $bankName : $defaultLabel;
                $stmt = $this->pdo->prepare(
                    "UPDATE thanhtoan
                     SET trang_thai = 'da_tt', ngay_thanh_toan = NOW(),
                         ma_giao_dich = ?, ma_ket_qua = '00', ngan_hang = ?
                     WHERE id = ? AND trang_thai = 'chua_tt'"
                );
                $stmt->execute([$transactionCode, $methodLabel, (int) $order['tt_id']]);
                if ($stmt->rowCount() !== 1) {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'message' => 'Đơn hàng đã được thanh toán trước đó.'];
                }

                $orderStmt = $this->pdo->prepare(
                    "UPDATE donhang
                     SET trang_thai = 'dang_chuan_bi'
                     WHERE id = ? AND trang_thai = 'cho_xac_nhan'"
                );
                $orderStmt->execute([(int) $order['id']]);
            }

            $this->pdo->commit();
            $messages = [
                'paid' => 'Thanh toán VNPay Demo thành công.',
                'failed' => 'Thanh toán VNPay Demo thất bại.',
                'cancelled' => 'Giao dịch VNPay Demo đã bị hủy.',
            ];

            return [
                'ok' => true,
                'status' => $outcome,
                'amount' => $amount,
                'giao_dich' => $transactionCode,
                'method' => $method,
                'bank_name' => $bankName,
                'message' => $messages[$outcome],
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function getLatestTransaction($maDon)
    {
        $this->ensureDemoSchema();
        $stmt = $this->pdo->prepare(
            "SELECT gt.* FROM giaodich_thanhtoan gt
             JOIN donhang dh ON dh.id = gt.donhang_id
             WHERE dh.ma_don = ?
             ORDER BY gt.id DESC LIMIT 1"
        );
        $stmt->execute([$maDon]);
        return $stmt->fetch() ?: null;
    }

    public function getTransactionHistory($userId = 0)
    {
        $this->ensureDemoSchema();
        $sql =
            "SELECT gt.*, dh.ma_don, dh.ho_ten
             FROM giaodich_thanhtoan gt
             JOIN donhang dh ON dh.id = gt.donhang_id";
        $params = [];

        if ($userId > 0) {
            $sql .= " WHERE dh.nguoidung_id = ?";
            $params[] = $userId;
        }

        $sql .= " ORDER BY gt.ngay_tao DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
