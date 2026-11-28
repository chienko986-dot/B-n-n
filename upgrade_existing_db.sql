USE website_ban_do_an;

SET NAMES utf8mb4;

ALTER TABLE DONHANG
    ADD COLUMN ma_don        VARCHAR(30)  NULL AFTER id,
    ADD COLUMN ho_ten        VARCHAR(150) NULL AFTER ma_don,
    ADD COLUMN so_dien_thoai VARCHAR(20)  NULL AFTER ho_ten,
    ADD COLUMN email         VARCHAR(255) NULL AFTER so_dien_thoai,
    ADD COLUMN dia_chi_giao  VARCHAR(500) NULL AFTER email;

UPDATE DONHANG
SET ma_don = CONCAT('DH', DATE_FORMAT(ngay_dat, '%y%m%d'), LPAD(id, 6, '0'))
WHERE ma_don IS NULL OR ma_don = '';

ALTER TABLE DONHANG MODIFY ma_don VARCHAR(30) NOT NULL;
ALTER TABLE DONHANG ADD CONSTRAINT uq_donhang_ma_don UNIQUE (ma_don);
ALTER TABLE DONHANG MODIFY nguoidung_id INT NULL;
ALTER TABLE DONHANG MODIFY diachi_id INT NULL;
ALTER TABLE DONHANG
    MODIFY trang_thai ENUM(
        'cho_xac_nhan',
        'dang_chuan_bi',
        'cho_shipper_lay',
        'dang_giao',
        'hoan_thanh',
        'huy'
    ) NOT NULL DEFAULT 'cho_xac_nhan';

ALTER TABLE THANHTOAN
    MODIFY phuong_thuc ENUM('tien_mat', 'chuyen_khoan', 'vnpay') NOT NULL,
    ADD COLUMN ma_giao_dich VARCHAR(50) NULL AFTER ngay_thanh_toan,
    ADD COLUMN ma_ket_qua VARCHAR(20) NULL AFTER ma_giao_dich,
    ADD COLUMN ngan_hang VARCHAR(50) NULL AFTER ma_ket_qua,
    ADD INDEX idx_thanhtoan_ma_giao_dich (ma_giao_dich);
