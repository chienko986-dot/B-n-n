USE website_ban_do_an;

SET NAMES utf8mb4;

ALTER TABLE THANHTOAN
    MODIFY phuong_thuc ENUM('tien_mat', 'chuyen_khoan', 'vnpay') NOT NULL,
    ADD COLUMN ma_giao_dich VARCHAR(50) NULL AFTER ngay_thanh_toan,
    ADD COLUMN ma_ket_qua VARCHAR(20) NULL AFTER ma_giao_dich,
    ADD COLUMN ngan_hang VARCHAR(50) NULL AFTER ma_ket_qua,
    ADD INDEX idx_thanhtoan_ma_giao_dich (ma_giao_dich);
