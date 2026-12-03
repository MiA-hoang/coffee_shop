
CREATE DATABASE IF NOT EXISTS db_coffeeshop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_coffeeshop;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS tblDanhMuc (
 maDanhMuc INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 tenDanhMuc VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tblSanPham (
 maSanPham INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 tenSanPham VARCHAR(150) NOT NULL,
 gia INT UNSIGNED NOT NULL,
 moTa VARCHAR(500) NULL,
 hinhAnh VARCHAR(255) NULL,
 maDanhMuc INT UNSIGNED NOT NULL,
 FOREIGN KEY (maDanhMuc) REFERENCES tblDanhMuc(maDanhMuc) ON DELETE RESTRICT,
 CHECK (gia > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tblNguoiDung (
 maNguoiDung INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 tenDangNhap VARCHAR(50) NOT NULL UNIQUE,
 email VARCHAR(255) NULL UNIQUE,
 soDienThoai VARCHAR(20) NULL,
 matKhau VARCHAR(255) NOT NULL,
 hoTen VARCHAR(100) NOT NULL,
 vaiTro VARCHAR(10) NOT NULL DEFAULT 'customer',
 CONSTRAINT chk_tblNguoiDung_vaiTro CHECK (vaiTro IN ('admin','customer'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET @emailColumnExists = (
 SELECT COUNT(*) FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tblNguoiDung' AND COLUMN_NAME = 'email'
);
SET @addEmailSql = IF(@emailColumnExists = 0,
 'ALTER TABLE tblNguoiDung ADD COLUMN email VARCHAR(255) NULL UNIQUE AFTER tenDangNhap',
 'SELECT 1'
);
PREPARE addEmailStatement FROM @addEmailSql;
EXECUTE addEmailStatement;
DEALLOCATE PREPARE addEmailStatement;

SET @phoneColumnExists = (
 SELECT COUNT(*) FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tblNguoiDung' AND COLUMN_NAME = 'soDienThoai'
);
SET @addPhoneSql = IF(@phoneColumnExists = 0,
 'ALTER TABLE tblNguoiDung ADD COLUMN soDienThoai VARCHAR(20) NULL AFTER email',
 'SELECT 1'
);
PREPARE addPhoneStatement FROM @addPhoneSql;
EXECUTE addPhoneStatement;
DEALLOCATE PREPARE addPhoneStatement;

UPDATE tblNguoiDung
SET vaiTro = 'customer'
WHERE vaiTro NOT IN ('admin', 'customer');

SET @oldRoleCheck = (
 SELECT tc.CONSTRAINT_NAME
 FROM information_schema.TABLE_CONSTRAINTS tc
 JOIN information_schema.CHECK_CONSTRAINTS cc
   ON cc.CONSTRAINT_SCHEMA = tc.CONSTRAINT_SCHEMA
  AND cc.CONSTRAINT_NAME = tc.CONSTRAINT_NAME
 WHERE tc.CONSTRAINT_SCHEMA = DATABASE()
   AND tc.TABLE_NAME = 'tblNguoiDung'
   AND tc.CONSTRAINT_TYPE = 'CHECK'
   AND cc.CHECK_CLAUSE LIKE '%vaiTro%'
 LIMIT 1
);
SET @dropRoleCheckSql = IF(
 @oldRoleCheck IS NOT NULL,
 CONCAT('ALTER TABLE tblNguoiDung DROP CHECK `', REPLACE(@oldRoleCheck, '`', '``'), '`'),
 'SELECT 1'
);
PREPARE dropRoleCheckStatement FROM @dropRoleCheckSql;
EXECUTE dropRoleCheckStatement;
DEALLOCATE PREPARE dropRoleCheckStatement;

SET @newRoleCheckExists = (
 SELECT COUNT(*)
 FROM information_schema.TABLE_CONSTRAINTS
 WHERE CONSTRAINT_SCHEMA = DATABASE()
   AND TABLE_NAME = 'tblNguoiDung'
   AND CONSTRAINT_NAME = 'chk_tblNguoiDung_vaiTro'
   AND CONSTRAINT_TYPE = 'CHECK'
);
SET @addRoleCheckSql = IF(
 @newRoleCheckExists = 0,
 'ALTER TABLE tblNguoiDung ADD CONSTRAINT chk_tblNguoiDung_vaiTro CHECK (vaiTro IN (''admin'', ''customer''))',
 'SELECT 1'
);
PREPARE addRoleCheckStatement FROM @addRoleCheckSql;
EXECUTE addRoleCheckStatement;
DEALLOCATE PREPARE addRoleCheckStatement;

INSERT IGNORE INTO tblNguoiDung
 (tenDangNhap, email, soDienThoai, matKhau, hoTen, vaiTro)
VALUES
 ('admin', 'admin@coffeeshop.local', '0900000000',
  '$2y$12$IVi4re7bPXCthiRTw8dJ4uZGfTXdWNeVucuQlaN6aNUOO3wvZ5You',
  'Quản trị viên', 'admin');

INSERT IGNORE INTO tblNguoiDung
 (tenDangNhap, email, soDienThoai, matKhau, hoTen, vaiTro)
VALUES
 ('ngocanh01', 'ngocanh01@example.com', '0900000001',
  '$2y$12$k.WLAKmx96477Yy9J6mH9OxQIq6/gQYLGAyVG9kBHGagX/Nkf4Ane',
  'Nguyễn Ngọc Anh', 'customer'),
 ('minhthu02', 'minhthu02@example.com', '0900000002',
  '$2y$12$k.WLAKmx96477Yy9J6mH9OxQIq6/gQYLGAyVG9kBHGagX/Nkf4Ane',
  'Trần Minh Thư', 'customer'),
 ('hoangnam03', 'hoangnam03@example.com', '0900000003',
  '$2y$12$k.WLAKmx96477Yy9J6mH9OxQIq6/gQYLGAyVG9kBHGagX/Nkf4Ane',
  'Lê Hoàng Nam', 'customer'),
 ('thanhha04', 'thanhha04@example.com', '0900000004',
  '$2y$12$k.WLAKmx96477Yy9J6mH9OxQIq6/gQYLGAyVG9kBHGagX/Nkf4Ane',
  'Phạm Thanh Hà', 'customer'),
 ('quocbao05', 'quocbao05@example.com', '0900000005',
  '$2y$12$k.WLAKmx96477Yy9J6mH9OxQIq6/gQYLGAyVG9kBHGagX/Nkf4Ane',
  'Đỗ Quốc Bảo', 'customer'),
 ('linhchi06', 'linhchi06@example.com', '0900000006',
  '$2y$12$k.WLAKmx96477Yy9J6mH9OxQIq6/gQYLGAyVG9kBHGagX/Nkf4Ane',
  'Vũ Linh Chi', 'customer'),
 ('tuananh07', 'tuananh07@example.com', '0900000007',
  '$2y$12$k.WLAKmx96477Yy9J6mH9OxQIq6/gQYLGAyVG9kBHGagX/Nkf4Ane',
  'Ngô Tuấn Anh', 'customer'),
 ('phuonguyen08', 'phuonguyen08@example.com', '0900000008',
  '$2y$12$k.WLAKmx96477Yy9J6mH9OxQIq6/gQYLGAyVG9kBHGagX/Nkf4Ane',
  'Bùi Phương Uyên', 'customer'),
 ('ducanh09', 'ducanh09@example.com', '0900000009',
  '$2y$12$k.WLAKmx96477Yy9J6mH9OxQIq6/gQYLGAyVG9kBHGagX/Nkf4Ane',
  'Đặng Đức Anh', 'customer'),
 ('thuyduong10', 'thuyduong10@example.com', '0900000010',
  '$2y$12$k.WLAKmx96477Yy9J6mH9OxQIq6/gQYLGAyVG9kBHGagX/Nkf4Ane',
  'Phan Thùy Dương', 'customer');


CREATE TABLE IF NOT EXISTS tblPasswordReset (
 maReset BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 maNguoiDung INT UNSIGNED NOT NULL,
 tokenHash CHAR(64) NOT NULL UNIQUE,
 expiresAt DATETIME NOT NULL,
 usedAt DATETIME NULL,
 createdAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_password_reset_user (maNguoiDung),
 FOREIGN KEY (maNguoiDung) REFERENCES tblNguoiDung(maNguoiDung) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tblDonHang (
 maDonHang INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 maNguoiDung INT UNSIGNED NULL,
 tenKhach VARCHAR(100) NOT NULL,
 soDienThoai VARCHAR(20) NOT NULL,
 ngayDat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 tongTien INT UNSIGNED NOT NULL DEFAULT 0,
 INDEX idx_order_customer (maNguoiDung),
 FOREIGN KEY (maNguoiDung) REFERENCES tblNguoiDung(maNguoiDung) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET @orderUserColumnExists = (
 SELECT COUNT(*) FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tblDonHang' AND COLUMN_NAME = 'maNguoiDung'
);
SET @addOrderUserSql = IF(@orderUserColumnExists = 0,
 'ALTER TABLE tblDonHang ADD COLUMN maNguoiDung INT UNSIGNED NULL, ADD INDEX idx_order_customer (maNguoiDung), ADD CONSTRAINT fk_order_customer FOREIGN KEY (maNguoiDung) REFERENCES tblNguoiDung(maNguoiDung) ON DELETE SET NULL',
 'SELECT 1'
);
PREPARE addOrderUserStatement FROM @addOrderUserSql;
EXECUTE addOrderUserStatement;
DEALLOCATE PREPARE addOrderUserStatement;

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

INSERT IGNORE INTO tblDanhMuc (maDanhMuc,tenDanhMuc) VALUES
(1,'Espresso'),(2,'Latte'),(3,'Cold Brew'),(4,'Tea'),(5,'Pastry'),(6,'Seasonal');

INSERT INTO tblSanPham (tenSanPham,gia,moTa,maDanhMuc)
SELECT 'Espresso',35000,'Double shot, thick crema, bittersweet finish.',1 WHERE NOT EXISTS (SELECT 1 FROM tblSanPham WHERE tenSanPham='Espresso')
UNION ALL SELECT 'Americano',39000,'Espresso lengthened with hot water.',1 WHERE NOT EXISTS (SELECT 1 FROM tblSanPham WHERE tenSanPham='Americano')
UNION ALL SELECT 'Ristretto',37000,'A shorter, sweeter pull of espresso.',1 WHERE NOT EXISTS (SELECT 1 FROM tblSanPham WHERE tenSanPham='Ristretto')
UNION ALL SELECT 'Latte',49000,'Espresso with steamed milk and a thin layer of foam.',2 WHERE NOT EXISTS (SELECT 1 FROM tblSanPham WHERE tenSanPham='Latte')
UNION ALL SELECT 'Vanilla Latte',55000,'Latte sweetened with house-made vanilla syrup.',2 WHERE NOT EXISTS (SELECT 1 FROM tblSanPham WHERE tenSanPham='Vanilla Latte')
UNION ALL SELECT 'Mocha',55000,'Espresso, dark chocolate and steamed milk.',2 WHERE NOT EXISTS (SELECT 1 FROM tblSanPham WHERE tenSanPham='Mocha')
UNION ALL SELECT 'Classic Cold Brew',49000,'Steeped for 18 hours, smooth and low in acidity.',3 WHERE NOT EXISTS (SELECT 1 FROM tblSanPham WHERE tenSanPham='Classic Cold Brew')
UNION ALL SELECT 'Cold Brew Tonic',55000,'Cold brew over tonic water and orange peel.',3 WHERE NOT EXISTS (SELECT 1 FROM tblSanPham WHERE tenSanPham='Cold Brew Tonic')
UNION ALL SELECT 'Peach Tea',45000,'Black tea, peach slices and lemongrass.',4 WHERE NOT EXISTS (SELECT 1 FROM tblSanPham WHERE tenSanPham='Peach Tea')
UNION ALL SELECT 'Jasmine Green Tea',40000,'Lightly floral, served hot or iced.',4 WHERE NOT EXISTS (SELECT 1 FROM tblSanPham WHERE tenSanPham='Jasmine Green Tea')
UNION ALL SELECT 'Butter Croissant',35000,'Baked each morning.',5 WHERE NOT EXISTS (SELECT 1 FROM tblSanPham WHERE tenSanPham='Butter Croissant')
UNION ALL SELECT 'Basque Cheesecake',52000,'Burnt top, creamy centre.',5 WHERE NOT EXISTS (SELECT 1 FROM tblSanPham WHERE tenSanPham='Basque Cheesecake');

UPDATE tblSanPham SET hinhAnh = 'espresso.jpg' WHERE tenSanPham = 'Espresso' AND hinhAnh IS NULL;
UPDATE tblSanPham SET hinhAnh = 'americano.jpg' WHERE tenSanPham = 'Americano' AND hinhAnh IS NULL;
UPDATE tblSanPham SET hinhAnh = 'latte.jpg' WHERE tenSanPham = 'Latte' AND hinhAnh IS NULL;
UPDATE tblSanPham SET hinhAnh = 'vanilla-latte.jpg' WHERE tenSanPham = 'Vanilla Latte' AND hinhAnh IS NULL;
UPDATE tblSanPham SET hinhAnh = 'mocha.jpg' WHERE tenSanPham = 'Mocha' AND hinhAnh IS NULL;
UPDATE tblSanPham SET hinhAnh = 'cold-brew.jpg' WHERE tenSanPham = 'Classic Cold Brew' AND hinhAnh IS NULL;

SET @statusColumnExists = (
 SELECT COUNT(*) FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tblDonHang' AND COLUMN_NAME = 'trangThai'
);
SET @addStatusSql = IF(@statusColumnExists = 0,
 'ALTER TABLE tblDonHang ADD COLUMN trangThai VARCHAR(20) NOT NULL DEFAULT ''cho_xac_nhan'', ADD CONSTRAINT chk_donhang_trangthai CHECK (trangThai IN (''cho_xac_nhan'',''dang_chuan_bi'',''hoan_thanh'',''da_huy''))',
 'SELECT 1'
);
PREPARE addStatusStatement FROM @addStatusSql;
EXECUTE addStatusStatement;
DEALLOCATE PREPARE addStatusStatement;

SET @payColumnExists = (
 SELECT COUNT(*) FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tblDonHang' AND COLUMN_NAME = 'phuongThucThanhToan'
);
SET @addPaySql = IF(@payColumnExists = 0,
 'ALTER TABLE tblDonHang ADD COLUMN phuongThucThanhToan VARCHAR(20) NOT NULL DEFAULT ''COD''',
 'SELECT 1'
);
PREPARE addPayStatement FROM @addPaySql;
EXECUTE addPayStatement;
DEALLOCATE PREPARE addPayStatement;

SET @addressColumnExists = (
 SELECT COUNT(*) FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tblDonHang' AND COLUMN_NAME = 'diaChi'
);
SET @addAddressSql = IF(@addressColumnExists = 0,
 'ALTER TABLE tblDonHang ADD COLUMN diaChi VARCHAR(255) NULL',
 'SELECT 1'
);
PREPARE addAddressStatement FROM @addAddressSql;
EXECUTE addAddressStatement;
DEALLOCATE PREPARE addAddressStatement;

SET @noteColumnExists = (
 SELECT COUNT(*) FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tblDonHang' AND COLUMN_NAME = 'ghiChu'
);
SET @addNoteSql = IF(@noteColumnExists = 0,
 'ALTER TABLE tblDonHang ADD COLUMN ghiChu VARCHAR(500) NULL',
 'SELECT 1'
);
PREPARE addNoteStatement FROM @addNoteSql;
EXECUTE addNoteStatement;
DEALLOCATE PREPARE addNoteStatement;

CREATE TABLE IF NOT EXISTS tblDanhGiaSanPham (
 maDanhGia BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 maSanPham INT UNSIGNED NOT NULL,
 maNguoiDung INT UNSIGNED NULL,
 tenNguoiDanhGia VARCHAR(80) NULL,
 soSao TINYINT UNSIGNED NOT NULL,
 binhLuan VARCHAR(2000) NOT NULL,
 ngayTao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 phanHoiAdmin VARCHAR(2000) NULL,
 ngayPhanHoi DATETIME NULL,
 INDEX idx_danh_gia_san_pham (maSanPham, ngayTao),
 UNIQUE KEY uq_danh_gia_tai_khoan (maSanPham, maNguoiDung),
 CONSTRAINT fk_danh_gia_san_pham FOREIGN KEY (maSanPham)
   REFERENCES tblSanPham(maSanPham) ON DELETE CASCADE,
 CONSTRAINT fk_danh_gia_tai_khoan FOREIGN KEY (maNguoiDung)
   REFERENCES tblNguoiDung(maNguoiDung) ON DELETE SET NULL,
 CHECK (soSao BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET @reviewUserColumnExists = (
 SELECT COUNT(*) FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tblDanhGiaSanPham' AND COLUMN_NAME = 'maNguoiDung'
);
SET @addReviewUserSql = IF(@reviewUserColumnExists = 0,
 'ALTER TABLE tblDanhGiaSanPham ADD COLUMN maNguoiDung INT UNSIGNED NULL AFTER maSanPham',
 'SELECT 1'
);
PREPARE addReviewUserStatement FROM @addReviewUserSql;
EXECUTE addReviewUserStatement;
DEALLOCATE PREPARE addReviewUserStatement;

SET @reviewUniqueExists = (
 SELECT COUNT(*) FROM information_schema.STATISTICS
 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tblDanhGiaSanPham' AND INDEX_NAME = 'uq_danh_gia_tai_khoan'
);
SET @addReviewUniqueSql = IF(@reviewUniqueExists = 0,
 'ALTER TABLE tblDanhGiaSanPham ADD UNIQUE KEY uq_danh_gia_tai_khoan (maSanPham, maNguoiDung)',
 'SELECT 1'
);
PREPARE addReviewUniqueStatement FROM @addReviewUniqueSql;
EXECUTE addReviewUniqueStatement;
DEALLOCATE PREPARE addReviewUniqueStatement;

SET @reviewForeignKeyExists = (
 SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
 WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'tblDanhGiaSanPham'
   AND CONSTRAINT_NAME = 'fk_danh_gia_tai_khoan'
);
SET @addReviewForeignKeySql = IF(@reviewForeignKeyExists = 0,
 'ALTER TABLE tblDanhGiaSanPham ADD CONSTRAINT fk_danh_gia_tai_khoan FOREIGN KEY (maNguoiDung) REFERENCES tblNguoiDung(maNguoiDung) ON DELETE SET NULL',
 'SELECT 1'
);
PREPARE addReviewForeignKeyStatement FROM @addReviewForeignKeySql;
EXECUTE addReviewForeignKeyStatement;
DEALLOCATE PREPARE addReviewForeignKeyStatement;

SET @reviewStatusColumnExists = (
 SELECT COUNT(*) FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tblDanhGiaSanPham' AND COLUMN_NAME = 'trangThaiDuyet'
);
SET @addReviewStatusSql = IF(@reviewStatusColumnExists = 0,
 'ALTER TABLE tblDanhGiaSanPham ADD COLUMN trangThaiDuyet VARCHAR(20) NOT NULL DEFAULT ''cho_duyet'' AFTER binhLuan',
 'SELECT 1'
);
PREPARE addReviewStatusStatement FROM @addReviewStatusSql;
EXECUTE addReviewStatusStatement;
DEALLOCATE PREPARE addReviewStatusStatement;

SET @reviewReplyColumnExists = (
 SELECT COUNT(*) FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tblDanhGiaSanPham' AND COLUMN_NAME = 'phanHoiAdmin'
);
SET @addReviewReplySql = IF(@reviewReplyColumnExists = 0,
 'ALTER TABLE tblDanhGiaSanPham ADD COLUMN phanHoiAdmin VARCHAR(2000) NULL',
 'SELECT 1'
);
PREPARE addReviewReplyStatement FROM @addReviewReplySql;
EXECUTE addReviewReplyStatement;
DEALLOCATE PREPARE addReviewReplyStatement;

SET @reviewReplyDateColumnExists = (
 SELECT COUNT(*) FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tblDanhGiaSanPham' AND COLUMN_NAME = 'ngayPhanHoi'
);
SET @addReviewReplyDateSql = IF(@reviewReplyDateColumnExists = 0,
 'ALTER TABLE tblDanhGiaSanPham ADD COLUMN ngayPhanHoi DATETIME NULL',
 'SELECT 1'
);
PREPARE addReviewReplyDateStatement FROM @addReviewReplyDateSql;
EXECUTE addReviewReplyDateStatement;
DEALLOCATE PREPARE addReviewReplyDateStatement;
