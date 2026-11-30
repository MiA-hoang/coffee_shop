-- Nâu Coffee database. All table and column names use Vietnamese.
-- Safe to import repeatedly: products/reviews are inserted only once.
CREATE DATABASE IF NOT EXISTS coffee_shop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE coffee_shop;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS tblDanhMuc (
    maDanhMuc INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenDanhMuc VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tblNguoiDung (
    maNguoiDung INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenDangNhap VARCHAR(50) NOT NULL UNIQUE,
    diaChiEmail VARCHAR(255) NULL UNIQUE,
    soDienThoai VARCHAR(20) NULL,
    matKhau VARCHAR(255) NOT NULL,
    hoTen VARCHAR(100) NOT NULL,
    vaiTro VARCHAR(10) NOT NULL DEFAULT 'customer',
    CHECK (vaiTro IN ('customer','admin'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tblSanPham (
    maSanPham INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenSanPham VARCHAR(180) NOT NULL UNIQUE,
    gia INT UNSIGNED NOT NULL,
    moTa VARCHAR(500) NULL,
    hinhAnh VARCHAR(500) NULL,
    maDanhMuc INT UNSIGNED NOT NULL,
    dangBan TINYINT(1) NOT NULL DEFAULT 1,
    ngayTao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (maDanhMuc) REFERENCES tblDanhMuc(maDanhMuc) ON DELETE RESTRICT,
    CHECK (gia > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tblPasswordReset (
    maReset BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    maNguoiDung INT UNSIGNED NOT NULL,
    maBamToken CHAR(64) NOT NULL UNIQUE,
    hanDung DATETIME NOT NULL,
    daDungLuc DATETIME NULL,
    ngayTao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_dat_lai_mat_khau_nguoi_dung (maNguoiDung),
    FOREIGN KEY (maNguoiDung) REFERENCES tblNguoiDung(maNguoiDung) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tblDonHang (
    maDonHang INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    maNguoiDung INT UNSIGNED NULL,
    tenKhach VARCHAR(100) NOT NULL,
    soDienThoai VARCHAR(20) NOT NULL,
    ngayDat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    tongTien INT UNSIGNED NOT NULL DEFAULT 0,
    trangThai VARCHAR(20) NOT NULL DEFAULT 'cho_xac_nhan',
    phuongThucThanhToan VARCHAR(20) NOT NULL DEFAULT 'COD',
    diaChi VARCHAR(255) NULL,
    ghiChu VARCHAR(500) NULL,
    INDEX idx_don_hang_nguoi_dung (maNguoiDung),
    FOREIGN KEY (maNguoiDung) REFERENCES tblNguoiDung(maNguoiDung) ON DELETE SET NULL,
    CHECK (trangThai IN ('cho_xac_nhan','dang_chuan_bi','hoan_thanh','da_huy'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tblChiTietDonHang (
    maChiTiet INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    maDonHang INT UNSIGNED NOT NULL,
    maSanPham INT UNSIGNED NOT NULL,
    soLuong SMALLINT UNSIGNED NOT NULL,
    donGia INT UNSIGNED NOT NULL,
    FOREIGN KEY (maDonHang) REFERENCES tblDonHang(maDonHang) ON DELETE CASCADE,
    FOREIGN KEY (maSanPham) REFERENCES tblSanPham(maSanPham) ON DELETE RESTRICT,
    CHECK (soLuong > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tblDanhGiaSanPham (
    maDanhGia BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    maSanPham INT UNSIGNED NOT NULL,
    tenNguoiDanhGia VARCHAR(80) NOT NULL,
    soSao TINYINT UNSIGNED NOT NULL,
    binhLuan VARCHAR(2000) NOT NULL,
    ngayTao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_danh_gia_san_pham (maSanPham, ngayTao),
    FOREIGN KEY (maSanPham) REFERENCES tblSanPham(maSanPham) ON DELETE CASCADE,
    CHECK (soSao BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add columns when upgrading the earlier Vietnamese product table.
SET @hasDangBan = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tblSanPham' AND COLUMN_NAME='dangBan');
SET @sql = IF(@hasDangBan=0, 'ALTER TABLE tblSanPham ADD COLUMN dangBan TINYINT(1) NOT NULL DEFAULT 1', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @hasNgayTao = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tblSanPham' AND COLUMN_NAME='ngayTao');
SET @sql = IF(@hasNgayTao=0, 'ALTER TABLE tblSanPham ADD COLUMN ngayTao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Translate account/reset attributes on an existing local schema.
SET @hasEmail = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tblNguoiDung' AND COLUMN_NAME='email');
SET @hasDiaChiEmail = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tblNguoiDung' AND COLUMN_NAME='diaChiEmail');
SET @sql = IF(@hasEmail=1 AND @hasDiaChiEmail=0, 'ALTER TABLE tblNguoiDung CHANGE COLUMN email diaChiEmail VARCHAR(255) NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @hasTokenHash = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tblPasswordReset' AND COLUMN_NAME='tokenHash');
SET @hasMaBamToken = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tblPasswordReset' AND COLUMN_NAME='maBamToken');
SET @sql = IF(@hasTokenHash=1 AND @hasMaBamToken=0, 'ALTER TABLE tblPasswordReset CHANGE COLUMN tokenHash maBamToken CHAR(64) NOT NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @hasExpiresAt = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tblPasswordReset' AND COLUMN_NAME='expiresAt');
SET @hasHanDung = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tblPasswordReset' AND COLUMN_NAME='hanDung');
SET @sql = IF(@hasExpiresAt=1 AND @hasHanDung=0, 'ALTER TABLE tblPasswordReset CHANGE COLUMN expiresAt hanDung DATETIME NOT NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @hasUsedAt = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tblPasswordReset' AND COLUMN_NAME='usedAt');
SET @hasDaDungLuc = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tblPasswordReset' AND COLUMN_NAME='daDungLuc');
SET @sql = IF(@hasUsedAt=1 AND @hasDaDungLuc=0, 'ALTER TABLE tblPasswordReset CHANGE COLUMN usedAt daDungLuc DATETIME NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @hasCreatedAt = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tblPasswordReset' AND COLUMN_NAME='createdAt');
SET @hasNgayTaoReset = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tblPasswordReset' AND COLUMN_NAME='ngayTao');
SET @sql = IF(@hasCreatedAt=1 AND @hasNgayTaoReset=0, 'ALTER TABLE tblPasswordReset CHANGE COLUMN createdAt ngayTao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO tblDanhMuc (maDanhMuc, tenDanhMuc) VALUES
(1,'Espresso'),(2,'Latte'),(3,'Cold Brew'),(4,'Tea'),(5,'Pastry'),(6,'Seasonal');

INSERT INTO tblSanPham (tenSanPham,gia,moTa,hinhAnh,maDanhMuc,dangBan)
SELECT v.tenSanPham,v.gia,v.moTa,v.hinhAnh,d.maDanhMuc,1
FROM (
    SELECT 'Nâu Signature' tenSanPham,45000 gia,'Espresso đậm, sữa tươi và lớp kem cốt dừa béo nhẹ.' moTa,'assets/images/nâu.jpg' hinhAnh,'Latte' tenDanhMuc
    UNION ALL SELECT 'Bạc xỉu kem muối',42000,'Vị sữa ngọt dịu, phủ kem muối mặn nhẹ ở cuối ngụm.','assets/images/cafemuoi.jpg','Latte'
    UNION ALL SELECT 'Cold brew cam sả',55000,'Ủ lạnh 18 giờ, thêm cam tươi và chút sả thơm.','assets/images/coldbrew.jpg','Cold Brew'
    UNION ALL SELECT 'Cappuccino caramel',49000,'Bọt sữa mịn, caramel cháy nhẹ trên nền espresso.','assets/images/caramelcapucino.jpg','Latte'
    UNION ALL SELECT 'Cafe Latte',45000,'Espresso đậm hòa cùng sữa tươi, phủ lớp latte art mềm mịn.','assets/images/cafelatte.jpg','Latte'
    UNION ALL SELECT 'Cappuccino dừa',52000,'Cappuccino thơm béo với lớp kem dừa nhẹ nhàng.','assets/images/cappuccinodua.jpg','Latte'
    UNION ALL SELECT 'Cà phê Mocha',52000,'Espresso hòa quyện chocolate và sữa tươi, vị đậm thơm dễ uống.','assets/images/caphemocha.jpg','Latte'
    UNION ALL SELECT 'Chanh leo cam sả',48000,'Chanh leo chua dịu kết hợp cam tươi và hương sả thơm.','assets/images/chanhleocamsa.jpg','Seasonal'
    UNION ALL SELECT 'Mango Coconut Sparkling Cooler',55000,'Xoài chín, dừa mát và soda sủi nhẹ cho ngày nắng.','assets/images/mangococonutsparklingcooler.jpg','Seasonal'
    UNION ALL SELECT 'Matcha Latte',50000,'Matcha thơm dịu hòa cùng sữa tươi, phủ lớp kem mịn.','assets/images/matchalatte.jpg','Latte'
    UNION ALL SELECT 'Trà cam',42000,'Trà thanh mát kết hợp cam tươi và chút hương thảo mộc.','assets/images/tracam.jpg','Tea'
    UNION ALL SELECT 'Trà vải',45000,'Trà thơm nhẹ dùng cùng vải ngọt và đá mát lạnh.','assets/images/travai.jpg','Tea'
    UNION ALL SELECT 'Vanilla Jasmine',48000,'Vị vanilla dịu ngọt hòa cùng hương hoa nhài thanh tao.','assets/images/vanillajasmine.jpg','Tea'
) v JOIN tblDanhMuc d ON d.tenDanhMuc=v.tenDanhMuc
WHERE NOT EXISTS (SELECT 1 FROM tblSanPham s WHERE s.tenSanPham=v.tenSanPham);

-- Remove the earlier placeholder products, if no saved order references them.
DELETE FROM tblSanPham
WHERE tenSanPham IN ('Espresso','Americano','Ristretto','Latte','Vanilla Latte','Mocha','Classic Cold Brew','Cold Brew Tonic','Peach Tea','Jasmine Green Tea','Butter Croissant','Basque Cheesecake')
AND NOT EXISTS (SELECT 1 FROM tblChiTietDonHang c WHERE c.maSanPham=tblSanPham.maSanPham);

-- Demo reviews use the same Vietnamese table/column names and are inserted once.
INSERT INTO tblDanhGiaSanPham (maSanPham,tenNguoiDanhGia,soSao,binhLuan)
SELECT p.maSanPham,v.tenNguoiDanhGia,v.soSao,v.binhLuan
FROM (
    SELECT 'Cold brew cam sả' tenSanPham,'Thu Hà' tenNguoiDanhGia,4 soSao,'Khá ngon và lạ miệng' binhLuan
    UNION ALL SELECT 'Nâu Signature','Minh',5,'Vị cà phê đậm, lớp kem béo nhẹ và uống khá cân bằng.'
    UNION ALL SELECT 'Nâu Signature','Lan',4,'Thơm và dễ uống, mình thích hậu vị cà phê.'
    UNION ALL SELECT 'Bạc xỉu kem muối','Gia Huy',5,'Kem muối mặn nhẹ, hợp với vị sữa ngọt.'
    UNION ALL SELECT 'Bạc xỉu kem muối','Vy',4,'Vị dịu, lớp kem không quá mặn.'
    UNION ALL SELECT 'Cold brew cam sả','Girl đẹp gái tím tái con tim',5,'Vị cam sả thơm, uống lạnh rất hợp ngày nóng.'
    UNION ALL SELECT 'Cold brew cam sả','Thu Trang',4,'Cà phê thanh, mùi cam dễ chịu.'
    UNION ALL SELECT 'Cappuccino caramel','Khoa',5,'Bọt sữa mịn, caramel thơm và không quá ngọt.'
    UNION ALL SELECT 'Cappuccino caramel','Thắng Chó',4,'Cappuccino thơm, hợp uống buổi sáng.'
    UNION ALL SELECT 'Cafe Latte','Mai Anh',5,'Lớp sữa mịn, cà phê thơm và dễ uống.'
    UNION ALL SELECT 'Cafe Latte','Quốc Bảo',4,'Vị cân bằng, hợp uống buổi sáng.'
    UNION ALL SELECT 'Cappuccino dừa','Thảo Vy',5,'Kem dừa béo nhẹ, thơm mà không ngấy.'
    UNION ALL SELECT 'Cappuccino dừa','Tuấn',4,'Cappuccino lạ miệng, vị dừa khá hài hòa.'
    UNION ALL SELECT 'Cà phê Mocha','Ngọc',5,'Chocolate thơm, hòa với espresso rất hợp.'
    UNION ALL SELECT 'Cà phê Mocha','Minh Khang',4,'Vị đậm và hơi ngọt, uống ngon khi còn lạnh.'
    UNION ALL SELECT 'Chanh leo cam sả','Hà My',5,'Chua ngọt vừa phải, hương sả thơm mát.'
    UNION ALL SELECT 'Chanh leo cam sả','Đức',4,'Cam và chanh leo kết hợp dễ uống.'
    UNION ALL SELECT 'Mango Coconut Sparkling Cooler','Linh',5,'Xoài thơm, soda mát và có vị dừa nhẹ.'
    UNION ALL SELECT 'Mango Coconut Sparkling Cooler','Phương',4,'Thức uống trái cây mát, hợp ngày nóng.'
    UNION ALL SELECT 'Matcha Latte','Yến Nhi',5,'Matcha thơm, lớp sữa béo vừa phải.'
    UNION ALL SELECT 'Matcha Latte','Hoàng',4,'Vị matcha dịu, không quá ngọt.'
    UNION ALL SELECT 'Trà cam','Kim',5,'Trà thơm, cam tươi và vị thanh mát.'
    UNION ALL SELECT 'Trà cam','Duy',4,'Vị cam nhẹ nhàng, uống giải khát tốt.'
    UNION ALL SELECT 'Trà vải','Thanh',5,'Vải ngọt thơm, trà không bị gắt.'
    UNION ALL SELECT 'Trà vải','Bảo Ngọc',4,'Trà vải dễ uống, vị ngọt vừa.'
    UNION ALL SELECT 'Vanilla Jasmine','Trâm',5,'Hương nhài thơm, vanilla dịu và béo nhẹ.'
    UNION ALL SELECT 'Vanilla Jasmine','Khánh',4,'Mùi hoa nhài thanh, vị vanilla dễ chịu.'
) v JOIN tblSanPham p ON p.tenSanPham=v.tenSanPham
WHERE NOT EXISTS (SELECT 1 FROM tblDanhGiaSanPham r WHERE r.maSanPham=p.maSanPham AND r.tenNguoiDanhGia=v.tenNguoiDanhGia AND r.binhLuan=v.binhLuan);
