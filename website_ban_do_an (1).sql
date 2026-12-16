-- =====================================================================
-- FILE TONG HOP: website_ban_do_an.sql
-- CSDL website ban do an truc tuyen - MySQL 8.0+
--
-- Da gom: schema co ban, gio hang/dat hang, du lieu mon an mau,
-- chi tiet mon an (size/topping/anh phu), dia chinh giao hang,
-- so dia chi nhan hang va thanh toan VNPay.
--
-- Cach chay: Import/chay DUY NHAT file nay trong phpMyAdmin/Workbench.
-- LUU Y: File tao lai cac bang va DROP bang cu. Hay sao luu truoc khi chay.
--
-- Cac file upgrade_existing_db.sql, upgrade_order_statuses.sql va
-- vnpay_thanhtoan.sql la migration cho CSDL cu; cac thay doi tuong ung
-- da duoc tich hop vao file nay, tranh chay ALTER trung lap.
-- =====================================================================

-- CSDL website ban do an truc tuyen
-- He quan tri: MySQL 8.0+
-- Chay file nay trong MySQL Workbench/phpMyAdmin.

CREATE DATABASE IF NOT EXISTS website_ban_do_an
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE website_ban_do_an;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS DANHGIA;
DROP TABLE IF EXISTS THANHTOAN;
DROP TABLE IF EXISTS CHITIET_DONHANG;
DROP TABLE IF EXISTS CHITIET_GIOHANG;
DROP TABLE IF EXISTS DONHANG;
DROP TABLE IF EXISTS DIACHI_NHANHANG;
DROP TABLE IF EXISTS GIOHANG;
DROP TABLE IF EXISTS MONAN;
DROP TABLE IF EXISTS DANHMUC;
DROP TABLE IF EXISTS NGUOIDUNG;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE NGUOIDUNG (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    ho_ten          VARCHAR(150) NOT NULL,
    email           VARCHAR(255) NOT NULL,
    mat_khau        VARCHAR(255) NOT NULL,
    so_dien_thoai   VARCHAR(20),
    dia_chi         VARCHAR(500),
    vai_tro         ENUM('khach', 'admin') NOT NULL DEFAULT 'khach',
    ngay_tao        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_nguoidung_email UNIQUE (email)
) ENGINE=InnoDB;

CREATE TABLE DANHMUC (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    ten_danh_muc    VARCHAR(150) NOT NULL,
    mo_ta           TEXT,
    trang_thai      TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE MONAN (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    danhmuc_id      INT NOT NULL,
    ten_mon         VARCHAR(200) NOT NULL,
    gia             DECIMAL(12,2) NOT NULL,
    mo_ta           TEXT,
    hinh_anh        VARCHAR(500),
    so_luong_ton    INT NOT NULL DEFAULT 0,
    trang_thai      TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT fk_monan_danhmuc
        FOREIGN KEY (danhmuc_id) REFERENCES DANHMUC(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_monan_gia CHECK (gia >= 0),
    CONSTRAINT chk_monan_ton CHECK (so_luong_ton >= 0),
    INDEX idx_monan_danhmuc (danhmuc_id)
) ENGINE=InnoDB;

CREATE TABLE GIOHANG (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    nguoidung_id    INT NOT NULL,
    ngay_tao        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_giohang_nguoidung UNIQUE (nguoidung_id),
    CONSTRAINT fk_giohang_nguoidung
        FOREIGN KEY (nguoidung_id) REFERENCES NGUOIDUNG(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE DIACHI_NHANHANG (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    nguoidung_id    INT NOT NULL,
    ten_nguoi_nhan  VARCHAR(150) NOT NULL,
    so_dien_thoai   VARCHAR(20) NOT NULL,
    dia_chi_chi_tiet VARCHAR(500) NOT NULL,
    ghi_chu         TEXT,
    CONSTRAINT fk_diachi_nguoidung
        FOREIGN KEY (nguoidung_id) REFERENCES NGUOIDUNG(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    INDEX idx_diachi_nguoidung (nguoidung_id)
) ENGINE=InnoDB;

CREATE TABLE DONHANG (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    nguoidung_id    INT NOT NULL,
    diachi_id       INT NOT NULL,
    ngay_dat        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    tong_tien       DECIMAL(12,2) NOT NULL DEFAULT 0,
    phi_giao_hang   DECIMAL(12,2) NOT NULL DEFAULT 0,
    trang_thai      ENUM('cho_xac_nhan', 'dang_chuan_bi', 'cho_shipper_lay', 'dang_giao', 'hoan_thanh', 'huy')
                    NOT NULL DEFAULT 'cho_xac_nhan',
    ghi_chu         TEXT,
    CONSTRAINT fk_donhang_nguoidung
        FOREIGN KEY (nguoidung_id) REFERENCES NGUOIDUNG(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_donhang_diachi
        FOREIGN KEY (diachi_id) REFERENCES DIACHI_NHANHANG(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_donhang_tong_tien CHECK (tong_tien >= 0),
    CONSTRAINT chk_donhang_phi_giao CHECK (phi_giao_hang >= 0),
    INDEX idx_donhang_nguoidung (nguoidung_id),
    INDEX idx_donhang_diachi (diachi_id),
    INDEX idx_donhang_ngay_dat (ngay_dat),
    INDEX idx_donhang_trang_thai (trang_thai)
) ENGINE=InnoDB;

CREATE TABLE CHITIET_DONHANG (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    donhang_id      INT NOT NULL,
    monan_id        INT NOT NULL,
    so_luong        INT NOT NULL,
    don_gia         DECIMAL(12,2) NOT NULL,
    thanh_tien      DECIMAL(12,2) NOT NULL,
    CONSTRAINT fk_ctdh_donhang
        FOREIGN KEY (donhang_id) REFERENCES DONHANG(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_ctdh_monan
        FOREIGN KEY (monan_id) REFERENCES MONAN(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_ctdh_so_luong CHECK (so_luong > 0),
    CONSTRAINT chk_ctdh_don_gia CHECK (don_gia >= 0),
    CONSTRAINT chk_ctdh_thanh_tien CHECK (thanh_tien >= 0),
    CONSTRAINT uq_ctdh_donhang_monan UNIQUE (donhang_id, monan_id),
    INDEX idx_ctdh_monan (monan_id)
) ENGINE=InnoDB;

CREATE TABLE CHITIET_GIOHANG (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    giohang_id      INT NOT NULL,
    monan_id        INT NOT NULL,
    so_luong        INT NOT NULL DEFAULT 1,
    CONSTRAINT fk_ctgh_giohang
        FOREIGN KEY (giohang_id) REFERENCES GIOHANG(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_ctgh_monan
        FOREIGN KEY (monan_id) REFERENCES MONAN(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_ctgh_so_luong CHECK (so_luong > 0),
    CONSTRAINT uq_ctgh_giohang_monan UNIQUE (giohang_id, monan_id),
    INDEX idx_ctgh_monan (monan_id)
) ENGINE=InnoDB;

CREATE TABLE THANHTOAN (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    donhang_id      INT NOT NULL,
    phuong_thuc     ENUM('tien_mat', 'chuyen_khoan') NOT NULL,
    so_tien         DECIMAL(12,2) NOT NULL,
    trang_thai      ENUM('chua_tt', 'da_tt') NOT NULL DEFAULT 'chua_tt',
    ngay_thanh_toan DATETIME NULL,
    CONSTRAINT uq_thanhtoan_donhang UNIQUE (donhang_id),
    CONSTRAINT fk_thanhtoan_donhang
        FOREIGN KEY (donhang_id) REFERENCES DONHANG(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_thanhtoan_so_tien CHECK (so_tien >= 0)
) ENGINE=InnoDB;

CREATE TABLE GIAODICH_THANHTOAN (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    donhang_id      INT NOT NULL,
    ma_giao_dich    VARCHAR(50) NOT NULL,
    so_tien         DECIMAL(12,2) NOT NULL,
    phuong_thuc     ENUM('qr', 'bank', 'atm') NOT NULL,
    trang_thai      ENUM('pending', 'paid', 'failed', 'cancelled') NOT NULL DEFAULT 'pending',
    ngay_tao        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat   DATETIME NULL,
    CONSTRAINT uq_giaodich_ma UNIQUE (ma_giao_dich),
    CONSTRAINT fk_giaodich_donhang
        FOREIGN KEY (donhang_id) REFERENCES DONHANG(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    INDEX idx_giaodich_donhang (donhang_id),
    INDEX idx_giaodich_trang_thai (trang_thai)
) ENGINE=InnoDB;

CREATE TABLE DANHGIA (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    nguoidung_id    INT NOT NULL,
    monan_id        INT NOT NULL,
    so_sao          TINYINT UNSIGNED NOT NULL,
    binh_luan       TEXT,
    ngay_danh_gia   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_danhgia_nguoidung
        FOREIGN KEY (nguoidung_id) REFERENCES NGUOIDUNG(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_danhgia_monan
        FOREIGN KEY (monan_id) REFERENCES MONAN(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_danhgia_so_sao CHECK (so_sao BETWEEN 1 AND 5),
    INDEX idx_danhgia_nguoidung (nguoidung_id),
    INDEX idx_danhgia_monan (monan_id)
) ENGINE=InnoDB;

-- Ghi chu:
-- 1. Email nguoi dung la duy nhat.
-- 2. Moi nguoi dung co toi da mot gio hang (UNIQUE nguoidung_id).
-- 3. Moi don hang co toi da mot ban ghi thanh toan (UNIQUE donhang_id).
-- 4. Chi tiet don hang/gio hang khong lap lai cung mot mon an trong cung don/gio.
-- 5. Khi them don hang, ung dung can kiem tra diachi_id thuoc dung nguoidung_id.
-- 6. thanh_tien va tong_tien nen duoc tinh/cap nhat tu ung dung hoac trigger.


-- ======================================================================
-- PHAN 2: GIO HANG, DAT HANG VA DU LIEU MAU
-- ======================================================================

-- =====================================================================
-- FILE: database_mua_hang.sql
-- Chuc nang: Cap nhat CSDL cho tinh nang MUA HANG (gio hang + dat hang)
-- Cach dung: Import VAO SAU khi da import website_ban_do_an.sql
--            (phpMyAdmin -> chon database website_ban_do_an -> Import)
-- Luu y: Phan ALTER chi chay mot lan. Neu import lai website_ban_do_an.sql
--        (no DROP bang) thi phai import lai file nay.
-- =====================================================================

USE website_ban_do_an;

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1. CAP NHAT BANG DONHANG
--    - Them ma_don (ma don hang rieng biet)
--    - Them thong tin khach hang (vi khach khong can dang nhap)
--    - Cho phep nguoidung_id / diachi_id la NULL (don cua khach le)
-- ---------------------------------------------------------------------
ALTER TABLE DONHANG
    ADD COLUMN ma_don        VARCHAR(30)  NOT NULL AFTER id,
    ADD COLUMN ho_ten        VARCHAR(150) NULL AFTER ma_don,
    ADD COLUMN so_dien_thoai VARCHAR(20)  NULL AFTER ho_ten,
    ADD COLUMN email         VARCHAR(255) NULL AFTER so_dien_thoai,
    ADD COLUMN dia_chi_giao  VARCHAR(500) NULL AFTER email;

ALTER TABLE DONHANG MODIFY nguoidung_id INT NULL;
ALTER TABLE DONHANG MODIFY diachi_id    INT NULL;

ALTER TABLE DONHANG ADD CONSTRAINT uq_donhang_ma_don UNIQUE (ma_don);

-- ---------------------------------------------------------------------
-- 2. DU LIEU MAU: DANH MUC (khop voi phan "Danh muc" o trang chu)
-- ---------------------------------------------------------------------
INSERT INTO DANHMUC (ten_danh_muc, mo_ta, trang_thai)
SELECT 'Món Việt', 'Các món ăn truyền thống Việt Nam', 1
WHERE NOT EXISTS (SELECT 1 FROM DANHMUC WHERE ten_danh_muc = 'Món Việt');

INSERT INTO DANHMUC (ten_danh_muc, mo_ta, trang_thai)
SELECT 'Phở & Bún', 'Phở, bún và các món nước', 1
WHERE NOT EXISTS (SELECT 1 FROM DANHMUC WHERE ten_danh_muc = 'Phở & Bún');

INSERT INTO DANHMUC (ten_danh_muc, mo_ta, trang_thai)
SELECT 'Fastfood', 'Burger, gà rán và đồ ăn nhanh', 1
WHERE NOT EXISTS (SELECT 1 FROM DANHMUC WHERE ten_danh_muc = 'Fastfood');

INSERT INTO DANHMUC (ten_danh_muc, mo_ta, trang_thai)
SELECT 'Pizza & Pasta', 'Pizza và mì Ý', 1
WHERE NOT EXISTS (SELECT 1 FROM DANHMUC WHERE ten_danh_muc = 'Pizza & Pasta');

INSERT INTO DANHMUC (ten_danh_muc, mo_ta, trang_thai)
SELECT 'Tráng miệng', 'Bánh và món ngọt', 1
WHERE NOT EXISTS (SELECT 1 FROM DANHMUC WHERE ten_danh_muc = 'Tráng miệng');

INSERT INTO DANHMUC (ten_danh_muc, mo_ta, trang_thai)
SELECT 'Đồ uống', 'Trà, nước ép và đồ uống', 1
WHERE NOT EXISTS (SELECT 1 FROM DANHMUC WHERE ten_danh_muc = 'Đồ uống');

-- ---------------------------------------------------------------------
-- 3. DU LIEU MAU: MON AN (khop voi 8 mon o "Thuc don" trang chu)
-- ---------------------------------------------------------------------
INSERT INTO MONAN (danhmuc_id, ten_mon, gia, mo_ta, hinh_anh, so_luong_ton, trang_thai)
SELECT d.id, 'Cơm tấm sườn nướng', 45000,
       'Sườn nướng mật ong, cơm tấm mềm, ăn kèm bì và chả trứng.',
       'assets/images/dishes/com-tam.jpg', 100, 1
FROM DANHMUC d
WHERE d.ten_danh_muc = 'Món Việt'
  AND NOT EXISTS (SELECT 1 FROM MONAN m WHERE m.ten_mon = 'Cơm tấm sườn nướng');

INSERT INTO MONAN (danhmuc_id, ten_mon, gia, mo_ta, hinh_anh, so_luong_ton, trang_thai)
SELECT d.id, 'Phở bò đặc biệt', 59000,
       'Nước dùng hầm xương 12 tiếng, bò tái, bò viên và gầu giòn.',
       'assets/images/dishes/pho-bo.jpg', 100, 1
FROM DANHMUC d
WHERE d.ten_danh_muc = 'Phở & Bún'
  AND NOT EXISTS (SELECT 1 FROM MONAN m WHERE m.ten_mon = 'Phở bò đặc biệt');

INSERT INTO MONAN (danhmuc_id, ten_mon, gia, mo_ta, hinh_anh, so_luong_ton, trang_thai)
SELECT d.id, 'Burger bò phô mai', 69000,
       'Bò Úc nướng than, phô mai cheddar tan chảy, sốt đặc biệt.',
       'assets/images/dishes/burger.jpg', 100, 1
FROM DANHMUC d
WHERE d.ten_danh_muc = 'Fastfood'
  AND NOT EXISTS (SELECT 1 FROM MONAN m WHERE m.ten_mon = 'Burger bò phô mai');

INSERT INTO MONAN (danhmuc_id, ten_mon, gia, mo_ta, hinh_anh, so_luong_ton, trang_thai)
SELECT d.id, 'Pizza hải sản', 159000,
       'Đế mỏng giòn, tôm, mực, thanh cua và phô mai mozzarella.',
       'assets/images/dishes/pizza.jpg', 100, 1
FROM DANHMUC d
WHERE d.ten_danh_muc = 'Pizza & Pasta'
  AND NOT EXISTS (SELECT 1 FROM MONAN m WHERE m.ten_mon = 'Pizza hải sản');

INSERT INTO MONAN (danhmuc_id, ten_mon, gia, mo_ta, hinh_anh, so_luong_ton, trang_thai)
SELECT d.id, 'Bún chả Hà Nội', 49000,
       'Chả viên nướng thơm lừng, nước mắm chua ngọt chuẩn vị Hà thành.',
       'assets/images/dishes/bun-cha.jpg', 100, 1
FROM DANHMUC d
WHERE d.ten_danh_muc = 'Phở & Bún'
  AND NOT EXISTS (SELECT 1 FROM MONAN m WHERE m.ten_mon = 'Bún chả Hà Nội');

INSERT INTO MONAN (danhmuc_id, ten_mon, gia, mo_ta, hinh_anh, so_luong_ton, trang_thai)
SELECT d.id, 'Gà rán giòn cay', 79000,
       'Gà ướp sốt cay Hàn Quốc, lớp vỏ giòn rụm, ăn là mê.',
       'assets/images/dishes/ga-ran.jpg', 100, 1
FROM DANHMUC d
WHERE d.ten_danh_muc = 'Fastfood'
  AND NOT EXISTS (SELECT 1 FROM MONAN m WHERE m.ten_mon = 'Gà rán giòn cay');

INSERT INTO MONAN (danhmuc_id, ten_mon, gia, mo_ta, hinh_anh, so_luong_ton, trang_thai)
SELECT d.id, 'Bánh flan trứng', 25000,
       'Flan mềm mịn, caramel đắng nhẹ, thêm cà phê đá là hết sảy.',
       'assets/images/dishes/flan.jpg', 100, 1
FROM DANHMUC d
WHERE d.ten_danh_muc = 'Tráng miệng'
  AND NOT EXISTS (SELECT 1 FROM MONAN m WHERE m.ten_mon = 'Bánh flan trứng');

INSERT INTO MONAN (danhmuc_id, ten_mon, gia, mo_ta, hinh_anh, so_luong_ton, trang_thai)
SELECT d.id, 'Trà đào cam sả', 35000,
       'Trà đào thơm, cam tươi và sả, ly lớn 700ml giải nhiệt.',
       'assets/images/dishes/tra-dao.jpg', 100, 1
FROM DANHMUC d
WHERE d.ten_danh_muc = 'Đồ uống'
  AND NOT EXISTS (SELECT 1 FROM MONAN m WHERE m.ten_mon = 'Trà đào cam sả');

-- ---------------------------------------------------------------------
-- GHI CHU QUY TAC TIEN TE
--   DONHANG.tong_tien      = tong tien hang (chua phi giao hang)
--   DONHANG.phi_giao_hang  = phi giao hang
--   Tong thanh toan         = tong_tien + phi_giao_hang
--   Phi giao hang: mien phi voi don tu 99.000d tro len (xem configs/env.php)
-- ---------------------------------------------------------------------


-- ======================================================================
-- PHAN 3: MO RONG CHI TIET MON AN
-- ======================================================================

-- ============================================================
-- NANG CAP TRANG CHI TIET MON AN (mon an co size / topping /
-- anh phu, gia khuyen mai, chi tiet don luu lua chon)
-- ============================================================

-- 1) Them cot tren MONAN (chua co trong bang)
--    gia_goc            : gia goc de hien gia giam (NULL = khong khuyen mai)
--    thanh_phan          : thanh phan / nguyen lieu mon an
--    khau_phan           : khau phan, vd "Phần cho 1 - 2 người"
--    thoi_gian_chuan_bi  : vd "15 - 20 phút"
ALTER TABLE monan
    ADD COLUMN gia_goc DECIMAL(12,2) NULL AFTER gia,
    ADD COLUMN thanh_phan TEXT NULL AFTER mo_ta,
    ADD COLUMN khau_phan VARCHAR(100) NULL AFTER thanh_phan,
    ADD COLUMN thoi_gian_chuan_bi VARCHAR(50) NULL AFTER khau_phan;

-- 2) Anh phu cua mon an (hien tai chua co anh phu, bang dung khi them anh sau)
CREATE TABLE monan_anh (
    id INT AUTO_INCREMENT PRIMARY KEY,
    monan_id INT NOT NULL,
    hinh_anh VARCHAR(500) NOT NULL,
    thu_tu TINYINT NOT NULL DEFAULT 0,
    INDEX idx_monan_anh_monan (monan_id),
    CONSTRAINT fk_monan_anh_monan FOREIGN KEY (monan_id) REFERENCES monan (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3) Kich thuoc (size) cua tung mon
CREATE TABLE monan_size (
    id INT AUTO_INCREMENT PRIMARY KEY,
    monan_id INT NOT NULL,
    ten_size VARCHAR(50) NOT NULL,
    gia_tang DECIMAL(12,2) NOT NULL DEFAULT 0,
    mac_dinh TINYINT(1) NOT NULL DEFAULT 0,
    thu_tu TINYINT NOT NULL DEFAULT 0,
    trang_thai TINYINT(1) NOT NULL DEFAULT 1,
    INDEX idx_monan_size_monan (monan_id),
    CONSTRAINT fk_monan_size_monan FOREIGN KEY (monan_id) REFERENCES monan (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4) Topping cua tung mon
CREATE TABLE monan_topping (
    id INT AUTO_INCREMENT PRIMARY KEY,
    monan_id INT NOT NULL,
    ten_topping VARCHAR(100) NOT NULL,
    gia DECIMAL(12,2) NOT NULL DEFAULT 0,
    thu_tu TINYINT NOT NULL DEFAULT 0,
    trang_thai TINYINT(1) NOT NULL DEFAULT 1,
    INDEX idx_monan_topping_monan (monan_id),
    CONSTRAINT fk_monan_topping_monan FOREIGN KEY (monan_id) REFERENCES monan (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5) Chi tiet don hang: luu lua chon cua khach
--    size_ten     : ten size da chon, vd "Lớn"
--    topping_list : topping da chon, vd "Trứng, Phô mai"
--    ghi_chu      : ghi chu rieng cho dong nay
ALTER TABLE chitiet_donhang
    ADD COLUMN size_ten VARCHAR(50) NULL,
    ADD COLUMN topping_list VARCHAR(500) NULL,
    ADD COLUMN ghi_chu VARCHAR(255) NULL;

-- 6) Bo rang buoc "1 don chi co 1 dong cua 1 mon" de cho phep
--    cung mon nhung size / topping khac (dong nay chung len cho FK donhang_id)
ALTER TABLE chitiet_donhang ADD INDEX idx_ctdh_donhang (donhang_id);
ALTER TABLE chitiet_donhang DROP INDEX uq_ctdh_donhang_monan;


-- ======================================================================
-- PHAN 4: DU LIEU CHI TIET MON AN MAU
-- ======================================================================

-- ============================================================
-- DU LIEU THUC DON CHO TRANG CHI TIET MON AN
-- (thanh phan / khau phan / thoi gian, size, topping, gia khuyen mai)
-- ============================================================

-- ---------- MONAN: thanh phan, khau phan, thoi gian, gia khuyen mai ----------
UPDATE monan SET
    gia_goc = 199000,
    thanh_phan = 'Đế pizza mỏng, phô mai mozzarella, tôm, mực, cua thịt, ớt chuông, sốt cà chua Ý',
    khau_phan = 'Đường kính 30 cm - 2 đến 3 người',
    thoi_gian_chuan_bi = '20 - 25 phút'
WHERE id = 4;

UPDATE monan SET
    gia_goc = 99000,
    thanh_phan = 'Ức và đùi gà ướp gia vị 24 giờ, lớp bột chiên giòn, bột ớt cay Hàn Quốc',
    khau_phan = '6 miếng',
    thoi_gian_chuan_bi = '15 - 20 phút'
WHERE id = 6;

UPDATE monan SET
    thanh_phan = 'Cơm tấm, sườn nướng heo than hoa, chả trứng, mỡ hành, nước mắm pha',
    khau_phan = 'Phần cho 1 người',
    thoi_gian_chuan_bi = '15 - 20 phút'
WHERE id = 1;

UPDATE monan SET
    thanh_phan = 'Nước dùng ninh xương bò 12 giờ, bánh phở, thịt bò tái, nạm, gân, hành lá, rau mùi',
    khau_phan = 'Phần cho 1 người',
    thoi_gian_chuan_bi = '10 - 15 phút'
WHERE id = 2;

UPDATE monan SET
    thanh_phan = 'Thịt bò xay 100%, phô mai cheddar, rau xà lách, cà chua, sốt đặc biệt, bánh mì brioche',
    khau_phan = 'Phần cho 1 người',
    thoi_gian_chuan_bi = '15 - 20 phút'
WHERE id = 3;

UPDATE monan SET
    thanh_phan = 'Bún, chả viên và chả miếng nướng than hoa, nước mắm chua ngọt, rau sống, nộm đu đủ',
    khau_phan = 'Phần cho 1 người',
    thoi_gian_chuan_bi = '10 - 15 phút'
WHERE id = 5;

UPDATE monan SET
    thanh_phan = 'Trứng gà, sữa đặc, đường caramel, nước cốt dừa',
    khau_phan = '1 phần (2 cái)',
    thoi_gian_chuan_bi = '5 phút'
WHERE id = 7;

UPDATE monan SET
    thanh_phan = 'Trà đào pha sơ chế, đào miếng, cam sả, mật ong, đá viên',
    khau_phan = '500 ml',
    thoi_gian_chuan_bi = '5 phút'
WHERE id = 8;

-- ---------- SIZE ----------
INSERT INTO monan_size (monan_id, ten_size, gia_tang, mac_dinh, thu_tu, trang_thai) VALUES
(1, 'Tiêu chuẩn',      0,      1, 1, 1),
(1, 'Phần lớn',        12000,  0, 2, 1),
(2, 'Vừa',             0,      1, 1, 1),
(2, 'Lớn',             10000,  0, 2, 1),
(4, 'Vừa 26 cm',       0,      1, 1, 1),
(4, 'Lớn 32 cm',       40000,  0, 2, 1),
(5, 'Tiêu chuẩn',      0,      1, 1, 1),
(5, 'Phần lớn',        10000,  0, 2, 1),
(6, '6 miếng',         0,      1, 1, 1),
(6, '10 miếng',        35000,  0, 2, 1),
(8, 'Vừa (500 ml)',    0,      1, 1, 1),
(8, 'Lớn (700 ml)',    8000,   0, 2, 1);

-- ---------- TOPPING ----------
INSERT INTO monan_topping (monan_id, ten_topping, gia, thu_tu, trang_thai) VALUES
(1, 'Trứng ốp la',      8000,  1, 1),
(1, 'Chả trứng thêm',    10000, 2, 1),
(1, 'Sườn thêm',         25000, 3, 1),
(2, 'Thêm thịt bò',      15000, 1, 1),
(2, 'Thêm gân',          12000, 2, 1),
(2, 'Quẩy',              5000,  3, 1),
(3, 'Thêm thịt patty',   20000, 1, 1),
(3, 'Phô mai thêm',      8000,  2, 1),
(3, 'Bacon',             15000, 3, 1),
(4, 'Thêm phô mai',      15000, 1, 1),
(4, 'Thêm hải sản',      30000, 2, 1),
(4, 'Xúc xích',          20000, 3, 1),
(5, 'Chả thêm',          12000, 1, 1),
(5, 'Nem cua bể',        15000, 2, 1),
(6, 'Sốt phô mai',       10000, 1, 1),
(6, 'Sốt cay',           5000,  2, 1),
(6, 'Khoai tây chiên',   20000, 3, 1),
(7, 'Nước cốt dừa',      5000,  1, 1),
(7, 'Đậu phộng rang',    5000,  2, 1),
(8, 'Trân châu',         7000,  1, 1),
(8, 'Thạch đào',         7000,  2, 1);


-- ======================================================================
-- PHAN 5: DIA CHI GIAO HANG THEO TINH/HUYEN/XA
-- ======================================================================

-- =====================================================================
-- FILE: database_dia_chinh.sql
-- Chuc nang: Dia chi giao hang co chon Tinh / Huyen / Xa
-- Cach dung: Import VAO SAU khi da import website_ban_do_an.sql
--            va database_mua_hang.sql
--            (phpMyAdmin -> chon database website_ban_do_an -> Import)
-- =====================================================================

USE website_ban_do_an;

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1. THEM COT DIA CHINH VAO DON HANG
--    - Chi luu ID (so) de lien ket voi du lieu tinh/huyen/xa
--    - so_nha: so nha, duong (phan con lai cua dia chi)
--    - tat ca deu NULL duoc -> don cu khong bi anh huong
--    - dia_chi_giao van luu day du chuoi de hien thi (khong can tra cuu lai)
-- ---------------------------------------------------------------------
ALTER TABLE DONHANG
    ADD COLUMN tinh_id  VARCHAR(10) NULL AFTER dia_chi_giao,
    ADD COLUMN huyen_id VARCHAR(10) NULL AFTER tinh_id,
    ADD COLUMN xa_id    VARCHAR(10) NULL AFTER huyen_id,
    ADD COLUMN so_nha   VARCHAR(255) NULL AFTER xa_id;

-- ---------------------------------------------------------------------
-- 2. INDEX (ho tro loc don hang theo tinh/tinh thanh)
-- ---------------------------------------------------------------------
ALTER TABLE DONHANG ADD INDEX idx_donhang_tinh (tinh_id);


-- ======================================================================
-- PHAN 6: SO DIA CHI NHAN HANG
-- ======================================================================

-- =====================================================================
-- FILE: database_sach_dia_chi.sql
-- Bo sung cau truc cho SO DIA CHI (chon nhanh dia chi khi dat hang)
--
-- Bang DIACHI_NHANHANG da co: id, nguoidung_id, ten_nguoi_nhan,
-- so_dien_thoai, dia_chi_chi_tiet, ghi_chu
-- Chi THEM cac cot moi (khong tao bang moi, khong sua du lieu cu):
--   + tinh_id / huyen_id / xa_id : ma dia chinh de sua dia chi bang dropdown
--   + so_nha                     : so nha, duong
--   + mac_dinh                   : dia chi mac dinh (chon san khi dat hang)
-- =====================================================================

ALTER TABLE diachi_nhanhang
    ADD COLUMN tinh_id   VARCHAR(20) NULL AFTER ghi_chu,
    ADD COLUMN huyen_id  VARCHAR(20) NULL AFTER tinh_id,
    ADD COLUMN xa_id     VARCHAR(20) NULL AFTER huyen_id,
    ADD COLUMN so_nha    VARCHAR(255) NULL AFTER xa_id,
    ADD COLUMN mac_dinh  TINYINT(1) NOT NULL DEFAULT 0 AFTER so_nha;



-- =====================================================================
-- BO SUNG THANH TOAN VNPAY
-- =====================================================================
ALTER TABLE THANHTOAN
    MODIFY phuong_thuc ENUM('tien_mat', 'chuyen_khoan', 'vnpay') NOT NULL,
    ADD COLUMN ma_giao_dich VARCHAR(50) NULL AFTER ngay_thanh_toan,
    ADD COLUMN ma_ket_qua VARCHAR(20) NULL AFTER ma_giao_dich,
    ADD COLUMN ngan_hang VARCHAR(50) NULL AFTER ma_ket_qua,
    ADD INDEX idx_thanhtoan_ma_giao_dich (ma_giao_dich);

CREATE TABLE IF NOT EXISTS GIAODICH_THANHTOAN (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    donhang_id      INT NOT NULL,
    ma_giao_dich    VARCHAR(50) NOT NULL,
    so_tien         DECIMAL(12,2) NOT NULL,
    phuong_thuc     ENUM('qr', 'bank', 'atm') NOT NULL,
    trang_thai      ENUM('pending', 'paid', 'failed', 'cancelled') NOT NULL DEFAULT 'pending',
    ngay_tao        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat   DATETIME NULL,
    CONSTRAINT uq_giaodich_ma UNIQUE (ma_giao_dich),
    CONSTRAINT fk_giaodich_donhang
        FOREIGN KEY (donhang_id) REFERENCES DONHANG(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    INDEX idx_giaodich_donhang (donhang_id),
    INDEX idx_giaodich_trang_thai (trang_thai)
) ENGINE=InnoDB;

