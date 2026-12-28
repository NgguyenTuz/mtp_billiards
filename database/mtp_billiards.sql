-- =====================================================================
-- CƠ SỞ DỮ LIỆU HỆ THỐNG QUẢN LÝ & THU NGÂN QUÁN BIDA - MTP BILLIARDS
-- Toàn bộ tên bảng và cột sử dụng Tiếng Việt không dấu (chuẩn snake_case)
-- Cách dùng: Import trực tiếp file này vào phpMyAdmin
-- =====================================================================

DROP DATABASE IF EXISTS mtp_billiards;
CREATE DATABASE mtp_billiards CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mtp_billiards;

-- 1. Bảng người dùng (2 chế độ: quan_ly & thu_ngan)
CREATE TABLE nguoi_dung (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ten_dang_nhap VARCHAR(50) UNIQUE NOT NULL,
    mat_khau VARCHAR(255) NOT NULL,
    ho_ten VARCHAR(100) NOT NULL,
    vai_tro ENUM('quan_ly', 'thu_ngan') NOT NULL DEFAULT 'thu_ngan',
    trang_thai TINYINT(1) NOT NULL DEFAULT 1,
    ngay_tao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tài khoản mẫu bị vô hiệu hóa cho đến khi quản trị viên đặt mật khẩu mới.
INSERT INTO nguoi_dung (ten_dang_nhap, mat_khau, ho_ten, vai_tro) VALUES
('admin', '!DISABLED_CHANGE_BEFORE_LOGIN!', 'Quản lý MTP Billiards', 'quan_ly'),
('thungan', '!DISABLED_CHANGE_BEFORE_LOGIN!', 'Thu ngân Ca Sáng', 'thu_ngan'),
('thungan2', '!DISABLED_CHANGE_BEFORE_LOGIN!', 'Thu ngân Ca Tối', 'thu_ngan');

-- 2. Bảng bàn bida (25 bàn chia 3 khu A, B, C)
CREATE TABLE ban_bida (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ma_ban VARCHAR(15) UNIQUE NOT NULL,
    ten_ban VARCHAR(50) NOT NULL,
    khu_vuc ENUM('A', 'B', 'C') NOT NULL,
    loai_ban ENUM('lo', 'lip', '3_bang') NOT NULL,
    gia_gio INT NOT NULL,
    trang_thai ENUM('trong', 'dang_choi', 'dat_truoc') NOT NULL DEFAULT 'trong',
    ghi_chu_dat VARCHAR(150) NULL
) ENGINE=InnoDB;

-- Khu A: 6 bàn lỗ (70.000đ/h)
INSERT INTO ban_bida (ma_ban, ten_ban, khu_vuc, loai_ban, gia_gio) VALUES
('A01', 'Bàn A01 (Lỗ)', 'A', 'lo', 70000),
('A02', 'Bàn A02 (Lỗ)', 'A', 'lo', 70000),
('A03', 'Bàn A03 (Lỗ)', 'A', 'lo', 70000),
('A04', 'Bàn A04 (Lỗ)', 'A', 'lo', 70000),
('A05', 'Bàn A05 (Lỗ)', 'A', 'lo', 70000),
('A06', 'Bàn A06 (Lỗ)', 'A', 'lo', 70000);

-- Khu B: 10 bàn lỗ (60.000đ/h)
INSERT INTO ban_bida (ma_ban, ten_ban, khu_vuc, loai_ban, gia_gio) VALUES
('B01', 'Bàn B01 (Lỗ)', 'B', 'lo', 60000),
('B02', 'Bàn B02 (Lỗ)', 'B', 'lo', 60000),
('B03', 'Bàn B03 (Lỗ)', 'B', 'lo', 60000),
('B04', 'Bàn B04 (Lỗ)', 'B', 'lo', 60000),
('B05', 'Bàn B05 (Lỗ)', 'B', 'lo', 60000),
('B06', 'Bàn B06 (Lỗ)', 'B', 'lo', 60000),
('B07', 'Bàn B07 (Lỗ)', 'B', 'lo', 60000),
('B08', 'Bàn B08 (Lỗ)', 'B', 'lo', 60000),
('B09', 'Bàn B09 (Lỗ)', 'B', 'lo', 60000),
('B10', 'Bàn B10 (Lỗ)', 'B', 'lo', 60000);

-- Khu C: 5 bàn Líp (60.000đ/h) & 4 bàn 3 Băng (80.000đ/h)
INSERT INTO ban_bida (ma_ban, ten_ban, khu_vuc, loai_ban, gia_gio) VALUES
('C01', 'Bàn C01 (Líp)', 'C', 'lip', 60000),
('C02', 'Bàn C02 (Líp)', 'C', 'lip', 60000),
('C03', 'Bàn C03 (Líp)', 'C', 'lip', 60000),
('C04', 'Bàn C04 (Líp)', 'C', 'lip', 60000),
('C05', 'Bàn C05 (Líp)', 'C', 'lip', 60000),
('C06', 'Bàn C06 (3 Băng)', 'C', '3_bang', 80000),
('C07', 'Bàn C07 (3 Băng)', 'C', '3_bang', 80000),
('C08', 'Bàn C08 (3 Băng)', 'C', '3_bang', 80000),
('C09', 'Bàn C09 (3 Băng)', 'C', '3_bang', 80000);

-- 3. Bảng gói Combo giờ chơi theo khu vực
CREATE TABLE goi_combo (
    id INT AUTO_INCREMENT PRIMARY KEY,
    khu_vuc ENUM('A', 'B', 'C') NOT NULL,
    ten_combo VARCHAR(120) NOT NULL,
    thoi_luong_phut INT NOT NULL,
    gia_combo INT NOT NULL,
    so_nuoc_tang INT NOT NULL DEFAULT 0,
    dang_hoat_dong TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

INSERT INTO goi_combo (khu_vuc, ten_combo, thoi_luong_phut, gia_combo, so_nuoc_tang) VALUES
('A', 'Combo 2 tiếng Khu A (Tặng 1 nước)', 120, 129000, 1),
('A', 'Combo 3 tiếng Khu A (Tặng 3 nước)', 180, 169000, 3),
('B', 'Combo 2 tiếng Khu B', 120, 99000, 0),
('B', 'Combo 3 tiếng Khu B (Tặng 3 nước)', 180, 159000, 3);

-- 4. Bảng sản phẩm (Menu đồ ăn, nước uống & tồn kho)
CREATE TABLE san_pham (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ten_san_pham VARCHAR(120) NOT NULL,
    danh_muc ENUM('nuoc_uong', 'do_an', 'khac') NOT NULL,
    don_vi_tinh VARCHAR(30) NOT NULL DEFAULT 'Lon/Chai',
    gia_nhap INT NOT NULL DEFAULT 0,
    gia_ban INT NOT NULL DEFAULT 0,
    ton_kho INT NOT NULL DEFAULT 0,
    dang_ban TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

INSERT INTO san_pham (ten_san_pham, danh_muc, don_vi_tinh, gia_nhap, gia_ban, ton_kho) VALUES
('Sting Dâu', 'nuoc_uong', 'Chai', 8000, 18000, 120),
('RedBull Thái', 'nuoc_uong', 'Lon', 10000, 22000, 100),
('Coca Cola', 'nuoc_uong', 'Lon', 7500, 18000, 96),
('Nước suối Aquafina', 'nuoc_uong', 'Chai', 4000, 12000, 150),
('Trà chanh tươi', 'nuoc_uong', 'Ly', 4000, 15000, 200),
('Bia Tiger Bạc', 'nuoc_uong', 'Lon', 15000, 28000, 96),
('Cà phê sữa đá', 'nuoc_uong', 'Ly', 7000, 22000, 80),
('Mì xào bò trứng', 'do_an', 'Đĩa', 18000, 45000, 50),
('Cơm chiên dương châu', 'do_an', 'Đĩa', 20000, 50000, 40),
('Khoai tây chiên', 'do_an', 'Đĩa', 12000, 35000, 45),
('Khô gà lá chanh', 'do_an', 'Đĩa', 15000, 35000, 60),
('Khăn lạnh', 'khac', 'Cái', 1000, 5000, 300),
('Thuốc lá 555', 'khac', 'Gói', 32000, 45000, 40);

-- 5. Bảng hóa đơn / phiên chơi bàn
CREATE TABLE hoa_don (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ma_hoa_don VARCHAR(35) UNIQUE NOT NULL,
    ban_id INT NOT NULL,
    nguoi_dung_id INT NOT NULL,
    combo_id INT NULL,
    so_nuoc_tang_toi_da INT NOT NULL DEFAULT 0,
    ten_khach_hang VARCHAR(100) NULL,
    gio_bat_dau DATETIME NOT NULL,
    gio_ket_thuc DATETIME NULL,
    tien_ban INT NOT NULL DEFAULT 0,
    tien_do_an INT NOT NULL DEFAULT 0,
    giam_gia INT NOT NULL DEFAULT 0,
    tong_tien INT NOT NULL DEFAULT 0,
    trang_thai ENUM('dang_choi', 'da_thanh_toan', 'da_huy') NOT NULL DEFAULT 'dang_choi',
    phuong_thuc_tt ENUM('tien_mat', 'chuyen_khoan') NOT NULL DEFAULT 'tien_mat',
    ghi_chu VARCHAR(255) NULL,
    FOREIGN KEY (ban_id) REFERENCES ban_bida(id),
    FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung(id),
    FOREIGN KEY (combo_id) REFERENCES goi_combo(id)
) ENGINE=InnoDB;

-- 6. Bảng chi tiết hóa đơn (đồ ăn, nước uống đã gọi)
CREATE TABLE chi_tiet_hoa_don (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hoa_don_id INT NOT NULL,
    san_pham_id INT NOT NULL,
    so_luong INT NOT NULL,
    gia_nhap INT NOT NULL DEFAULT 0,
    don_gia INT NOT NULL DEFAULT 0,
    la_hang_tang TINYINT(1) NOT NULL DEFAULT 0,
    thoi_gian_goi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hoa_don_id) REFERENCES hoa_don(id) ON DELETE CASCADE,
    FOREIGN KEY (san_pham_id) REFERENCES san_pham(id)
) ENGINE=InnoDB;

-- 7. Bảng lịch sử nhập kho / xuất kho
CREATE TABLE lich_su_kho (
    id INT AUTO_INCREMENT PRIMARY KEY,
    san_pham_id INT NOT NULL,
    nguoi_dung_id INT NOT NULL,
    loai_phieu ENUM('nhap_kho', 'xuat_ban', 'xuat_huy', 'hoan_kho') NOT NULL,
    so_luong INT NOT NULL,
    don_gia_nhap INT NOT NULL DEFAULT 0,
    ghi_chu VARCHAR(255) NULL,
    ngay_tao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (san_pham_id) REFERENCES san_pham(id),
    FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung(id)
) ENGINE=InnoDB;

-- 8. Bảng phiếu thu - chi (Sổ quỹ quán)
CREATE TABLE phieu_thu_chi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nguoi_dung_id INT NOT NULL,
    loai_phieu ENUM('thu', 'chi') NOT NULL,
    hang_muc VARCHAR(100) NOT NULL,
    so_tien INT NOT NULL,
    mo_ta VARCHAR(255) NULL,
    ngay_giao_dich DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung(id)
) ENGINE=InnoDB;

-- =====================================================================
-- DỮ LIỆU MẪU ĐỂ BÁO CÁO DOANH THU & LỜI LÃI HIỂN THỊ NGAY KHI CHẠY THỬ
-- =====================================================================
INSERT INTO hoa_don (ma_hoa_don, ban_id, nguoi_dung_id, combo_id, so_nuoc_tang_toi_da, ten_khach_hang, gio_bat_dau, gio_ket_thuc, tien_ban, tien_do_an, giam_gia, tong_tien, trang_thai, phuong_thuc_tt) VALUES
('MTP-MAU-001', 1, 2, 1, 1, 'Anh Minh', DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_ADD(DATE_SUB(NOW(), INTERVAL 2 DAY), INTERVAL 120 MINUTE), 129000, 63000, 0, 192000, 'da_thanh_toan', 'chuyen_khoan'),
('MTP-MAU-002', 7, 2, 4, 3, 'Nhóm bạn Khoa', DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(DATE_SUB(NOW(), INTERVAL 1 DAY), INTERVAL 180 MINUTE), 159000, 95000, 10000, 244000, 'da_thanh_toan', 'tien_mat'),
('MTP-MAU-003', 22, 2, NULL, 0, 'Chú Hùng', DATE_SUB(NOW(), INTERVAL 4 HOUR), DATE_SUB(NOW(), INTERVAL 2 HOUR), 160000, 56000, 0, 216000, 'da_thanh_toan', 'tien_mat');

INSERT INTO chi_tiet_hoa_don (hoa_don_id, san_pham_id, so_luong, gia_nhap, don_gia, la_hang_tang) VALUES
(1, 1, 1, 8000, 0, 1),
(1, 8, 1, 18000, 45000, 0),
(1, 1, 1, 8000, 18000, 0),
(2, 2, 3, 10000, 0, 1),
(2, 9, 1, 20000, 50000, 0),
(2, 8, 1, 18000, 45000, 0),
(3, 6, 2, 15000, 28000, 0);

INSERT INTO phieu_thu_chi (nguoi_dung_id, loai_phieu, hang_muc, so_tien, mo_ta, ngay_giao_dich) VALUES
(1, 'chi', 'Nhập kho', 1200000, 'Nhập thùng Sting, RedBull và Bia Tiger đầu kỳ', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1, 'chi', 'Tiền điện nước', 350000, 'Tạm ứng tiền điện điều hòa tuần này', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1, 'thu', 'Thu khác', 150000, 'Khách bồi thường làm rách đầu cơ', NOW());
