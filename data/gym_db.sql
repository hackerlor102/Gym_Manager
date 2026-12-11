-- ========================================================
-- CƠ SỞ DỮ LIỆU: gym_db (Website quản lý phòng gym - Nhóm 3)
-- Hệ quản trị CSDL: MySQL / MariaDB (XAMPP)
-- ========================================================

CREATE DATABASE IF NOT EXISTS `gym_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `gym_db`;

-- 1. BẢNG TÀI KHOẢN (TaiKhoan)
DROP TABLE IF EXISTS `giao_dich_thanh_toan`;
DROP TABLE IF EXISTS `chi_tiet_hoa_don`;
DROP TABLE IF EXISTS `hoa_don`;
DROP TABLE IF EXISTS `lich_su_check_in`;
DROP TABLE IF EXISTS `phieu_dang_ky_goi_tap`;
DROP TABLE IF EXISTS `dich_vu`;
DROP TABLE IF EXISTS `goi_tap`;
DROP TABLE IF EXISTS `hoi_vien`;
DROP TABLE IF EXISTS `nhan_vien`;
DROP TABLE IF EXISTS `tai_khoan`;

CREATE TABLE `tai_khoan` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ten_dang_nhap` VARCHAR(50) UNIQUE NOT NULL,
    `mat_khau` VARCHAR(255) NOT NULL,
    `vai_tro` ENUM('QUAN_LY', 'NHAN_VIEN') NOT NULL DEFAULT 'NHAN_VIEN',
    `trang_thai` ENUM('HOAT_DONG', 'NGUNG_HOAT_DONG') NOT NULL DEFAULT 'HOAT_DONG',
    `ngay_tao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. BẢNG NHÂN VIÊN (NhanVien)
CREATE TABLE `nhan_vien` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ma_nv` VARCHAR(50) UNIQUE NOT NULL,
    `ho_ten` VARCHAR(100) NOT NULL,
    `ngay_sinh` DATE NULL,
    `gioi_tinh` ENUM('Nam', 'Nữ', 'Khác') DEFAULT 'Nam',
    `email` VARCHAR(100) NULL,
    `so_dien_thoai` VARCHAR(20) NOT NULL,
    `dia_chi` VARCHAR(255) NULL,
    `chuc_vu` VARCHAR(100) DEFAULT 'Nhân viên lễ tân',
    `tai_khoan_id` INT UNIQUE NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`tai_khoan_id`) REFERENCES `tai_khoan`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. BẢNG HỘI VIÊN (HoiVien)
CREATE TABLE `hoi_vien` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ma_hv` VARCHAR(50) UNIQUE NOT NULL,
    `ho_ten` VARCHAR(100) NOT NULL,
    `ngay_sinh` DATE NULL,
    `gioi_tinh` ENUM('Nam', 'Nữ', 'Khác') DEFAULT 'Nam',
    `so_dien_thoai` VARCHAR(20) NOT NULL,
    `email` VARCHAR(100) NULL,
    `dia_chi` VARCHAR(255) NULL,
    `ngay_tham_gia` DATE NOT NULL,
    `trang_thai` ENUM('HOAT_DONG', 'HET_HAN', 'TAM_KHOA') DEFAULT 'HOAT_DONG',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. BẢNG GÓI TẬP (GoiTap)
CREATE TABLE `goi_tap` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ma_goi` VARCHAR(50) UNIQUE NOT NULL,
    `ten_goi` VARCHAR(150) NOT NULL,
    `gia_tien` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `thoi_han` INT NOT NULL DEFAULT 1 COMMENT 'Thời hạn tính theo tháng',
    `mo_ta` TEXT NULL,
    `trang_thai` ENUM('HOAT_DONG', 'NGUNG_HOAT_DONG') DEFAULT 'HOAT_DONG',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. BẢNG DỊCH VỤ NGOÀI GÓI (DichVu)
CREATE TABLE `dich_vu` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ma_dv` VARCHAR(50) UNIQUE NOT NULL,
    `ten_dich_vu` VARCHAR(150) NOT NULL,
    `don_gia` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `mo_ta` TEXT NULL,
    `trang_thai` ENUM('HOAT_DONG', 'NGUNG_HOAT_DONG') DEFAULT 'HOAT_DONG',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. BẢNG PHIẾU ĐĂNG KÝ GÓI TẬP (PhieuDangKyGoiTap)
CREATE TABLE `phieu_dang_ky_goi_tap` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ma_phieu` VARCHAR(50) UNIQUE NOT NULL,
    `hoi_vien_id` INT NOT NULL,
    `goi_tap_id` INT NOT NULL,
    `nhan_vien_id` INT NOT NULL,
    `loai_dang_ky` ENUM('DANG_KY_MOI', 'GIA_HAN') DEFAULT 'DANG_KY_MOI',
    `ngay_dang_ky` DATE NOT NULL,
    `ngay_bat_dau` DATE NOT NULL,
    `ngay_ket_thuc` DATE NOT NULL,
    `trang_thai_thanh_toan` ENUM('CHUA_THANH_TOAN', 'DA_THANH_TOAN') DEFAULT 'CHUA_THANH_TOAN',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`hoi_vien_id`) REFERENCES `hoi_vien`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`goi_tap_id`) REFERENCES `goi_tap`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`nhan_vien_id`) REFERENCES `nhan_vien`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. BẢNG LỊCH SỬ CHECK-IN (LichSuCheckIn)
CREATE TABLE `lich_su_check_in` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `hoi_vien_id` INT NOT NULL,
    `nhan_vien_id` INT NOT NULL,
    `thoi_gian_vao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `thoi_gian_ra` DATETIME NULL,
    `hop_le` TINYINT(1) DEFAULT 1,
    `ghi_chu` VARCHAR(255) NULL,
    FOREIGN KEY (`hoi_vien_id`) REFERENCES `hoi_vien`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`nhan_vien_id`) REFERENCES `nhan_vien`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. BẢNG HÓA ĐƠN (HoaDon)
CREATE TABLE `hoa_don` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ma_hd` VARCHAR(50) UNIQUE NOT NULL,
    `phieu_dang_ky_id` INT NULL,
    `hoi_vien_id` INT NOT NULL,
    `nhan_vien_id` INT NOT NULL,
    `ngay_tao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `tong_tien` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `trang_thai` ENUM('CHUA_THANH_TOAN', 'DA_THANH_TOAN') DEFAULT 'CHUA_THANH_TOAN',
    `ghi_chu` TEXT NULL,
    FOREIGN KEY (`phieu_dang_ky_id`) REFERENCES `phieu_dang_ky_goi_tap`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`hoi_vien_id`) REFERENCES `hoi_vien`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`nhan_vien_id`) REFERENCES `nhan_vien`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. BẢNG CHI TIẾT HÓA ĐƠN (ChiTietHoaDon)
CREATE TABLE `chi_tiet_hoa_don` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `hoa_don_id` INT NOT NULL,
    `loai_muc` ENUM('GOI_TAP', 'DICH_VU') DEFAULT 'GOI_TAP',
    `goi_tap_id` INT NULL,
    `dich_vu_id` INT NULL,
    `ten_muc` VARCHAR(150) NOT NULL,
    `so_luong` INT NOT NULL DEFAULT 1,
    `don_gia` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `thanh_tien` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    FOREIGN KEY (`hoa_don_id`) REFERENCES `hoa_don`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`goi_tap_id`) REFERENCES `goi_tap`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`dich_vu_id`) REFERENCES `dich_vu`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. BẢNG GIAO DỊCH THANH TOÁN (GiaoDichThanhToan)
CREATE TABLE `giao_dich_thanh_toan` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ma_gd` VARCHAR(50) UNIQUE NOT NULL,
    `hoa_don_id` INT NOT NULL,
    `ngay_thanh_toan` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `so_tien` DECIMAL(15, 2) NOT NULL,
    `phuong_thuc` ENUM('TIEN_MAT', 'CHUYEN_KHOAN', 'THE') DEFAULT 'TIEN_MAT',
    `ghi_chu` TEXT NULL,
    FOREIGN KEY (`hoa_don_id`) REFERENCES `hoa_don`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================================
-- DỮ LIỆU MẪU BAN ĐẦU (Tất cả mật khẩu mặc định là 123456)
-- ========================================================

-- 1. Thêm Tài khoản
INSERT INTO `tai_khoan` (`id`, `ten_dang_nhap`, `mat_khau`, `vai_tro`, `trang_thai`) VALUES
(1, 'admin', '123456', 'QUAN_LY', 'HOAT_DONG'),
(2, 'lananh', '123456', 'NHAN_VIEN', 'HOAT_DONG'),
(3, 'quocbao', '123456', 'NHAN_VIEN', 'HOAT_DONG');

-- 2. Thêm Nhân viên
INSERT INTO `nhan_vien` (`id`, `ma_nv`, `ho_ten`, `ngay_sinh`, `gioi_tinh`, `email`, `so_dien_thoai`, `dia_chi`, `chuc_vu`, `tai_khoan_id`) VALUES
(1, 'NV001', 'Trần Đức Quản Lý', '1988-04-15', 'Nam', 'admin@gymfit.vn', '0901234567', '123 Ba Tháng Hai, Quận 10, TP.HCM', 'Giám đốc phòng tập', 1),
(2, 'NV002', 'Nguyễn Thị Lan Anh', '1998-09-20', 'Nữ', 'lananh@gymfit.vn', '0912345678', '45 Lê Hồng Phong, Quận 5, TP.HCM', 'Nhân viên lễ tân', 2),
(3, 'NV003', 'Trần Quốc Bảo', '2000-01-10', 'Nam', 'quocbao@gymfit.vn', '0923456789', '78 Nguyễn Trãi, Quận 1, TP.HCM', 'Nhân viên lễ tân & CSKH', 3);

-- 3. Thêm Hội viên
INSERT INTO `hoi_vien` (`id`, `ma_hv`, `ho_ten`, `ngay_sinh`, `gioi_tinh`, `so_dien_thoai`, `email`, `dia_chi`, `ngay_tham_gia`, `trang_thai`) VALUES
(1, 'HV001', 'Phạm Đức Anh', '1995-05-12', 'Nam', '0987654321', 'ducanh@gmail.com', '12 Nam Kỳ Khởi Nghĩa, Q.1, TP.HCM', '2024-01-10', 'HOAT_DONG'),
(2, 'HV002', 'Vũ Hải Yến', '1999-11-28', 'Nữ', '0978123456', 'haiyen.vu@gmail.com', '56 Cách Mạng Tháng 8, Q.3, TP.HCM', '2024-02-15', 'HOAT_DONG'),
(3, 'HV003', 'Đỗ Tuấn Kiệt', '1992-08-04', 'Nam', '0965333444', 'tuankiet@yahoo.com', '89 Võ Văn Ngân, TP.Thủ Đức', '2024-03-01', 'HOAT_DONG'),
(4, 'HV004', 'Ngô Thu Thảo', '1997-03-19', 'Nữ', '0943999888', 'thuthao.ngo@gmail.com', '102 Hoàng Văn Thụ, Q.Phú Nhuận', '2023-10-15', 'HET_HAN'),
(5, 'HV005', 'Trương Gia Huy', '2001-07-22', 'Nam', '0918777666', 'giahuy@outlook.com', '34 Điện Biên Phủ, Q.Bình Thạnh', '2024-04-05', 'HOAT_DONG');

-- 4. Thêm Gói tập
INSERT INTO `goi_tap` (`id`, `ma_goi`, `ten_goi`, `gia_tien`, `thoi_han`, `mo_ta`, `trang_thai`) VALUES
(1, 'GT01', 'Gói Trải Nghiệm 1 Tháng', 450000.00, 1, 'Tập luyện toàn thời gian, tủ đồ locker tiêu chuẩn, phòng tắm nước nóng.', 'HOAT_DONG'),
(2, 'GT02', 'Gói Tiêu Chuẩn 3 Tháng', 1200000.00, 3, 'Tiết kiệm 15%, tặng 1 buổi đo chỉ số InBody và tư vấn bài tập miễn phí.', 'HOAT_DONG'),
(3, 'GT03', 'Gói Nâng Cao 6 Tháng', 2100000.00, 6, 'Toàn quyền Gym & Cardio, miễn phí xông hơi thảo dược, tặng 2 buổi PT 1-1.', 'HOAT_DONG'),
(4, 'GT04', 'Gói VIP Toàn Diện 1 Năm', 3600000.00, 12, 'Full dịch vụ Gym, Yoga, Xông hơi, khăn tập riêng, tặng 5 buổi PT và bảo lưu 30 ngày.', 'HOAT_DONG'),
(5, 'GT05', 'Gói PT Kèm Riêng 1-1 (2 Tháng)', 6000000.00, 2, '24 buổi tập chuyên sâu kèm HLV cá nhân, thiết kế giáo án và chế độ dinh dưỡng riêng.', 'HOAT_DONG');

-- 5. Thêm Dịch vụ ngoài gói
INSERT INTO `dich_vu` (`id`, `ma_dv`, `ten_dich_vu`, `don_gia`, `mo_ta`, `trang_thai`) VALUES
(1, 'DV01', 'Nước điện giải Pocari Sweat (500ml)', 25000.00, 'Nước bù khoáng chất cấp tốc trong khi tập luyện.', 'HOAT_DONG'),
(2, 'DV02', 'Thuê khăn tắm cotton cao cấp', 15000.00, 'Khăn bông mềm mại vô trùng dùng trong ngày.', 'HOAT_DONG'),
(3, 'DV03', 'Thuê tủ locker VIP cố định (1 Tháng)', 200000.00, 'Tủ khóa thông minh riêng tư để đồ cá nhân dài hạn.', 'HOAT_DONG'),
(4, 'DV04', 'Đo & Phân tích chỉ số InBody 3D', 50000.00, 'Đo tỷ lệ mỡ, cơ, nước, BMR và tư vấn lộ trình luyện tập.', 'HOAT_DONG');

-- 6. Phiếu đăng ký gói tập
INSERT INTO `phieu_dang_ky_goi_tap` (`id`, `ma_phieu`, `hoi_vien_id`, `goi_tap_id`, `nhan_vien_id`, `loai_dang_ky`, `ngay_dang_ky`, `ngay_bat_dau`, `ngay_ket_thuc`, `trang_thai_thanh_toan`) VALUES
(1, 'PDK-2401-001', 1, 4, 2, 'DANG_KY_MOI', '2024-01-10', '2024-01-10', DATE_ADD(CURRENT_DATE(), INTERVAL 180 DAY), 'DA_THANH_TOAN'),
(2, 'PDK-2402-002', 2, 3, 2, 'DANG_KY_MOI', '2024-02-15', '2024-02-15', DATE_ADD(CURRENT_DATE(), INTERVAL 45 DAY), 'DA_THANH_TOAN'),
(3, 'PDK-2403-003', 3, 2, 3, 'DANG_KY_MOI', '2024-03-01', '2024-03-01', DATE_ADD(CURRENT_DATE(), INTERVAL 20 DAY), 'DA_THANH_TOAN'),
(4, 'PDK-2310-004', 4, 1, 2, 'DANG_KY_MOI', '2023-10-15', '2023-10-15', DATE_SUB(CURRENT_DATE(), INTERVAL 15 DAY), 'DA_THANH_TOAN'),
(5, 'PDK-2404-005', 5, 1, 3, 'DANG_KY_MOI', CURRENT_DATE(), CURRENT_DATE(), DATE_ADD(CURRENT_DATE(), INTERVAL 30 DAY), 'CHUA_THANH_TOAN');

-- 7. Lịch sử check-in
INSERT INTO `lich_su_check_in` (`id`, `hoi_vien_id`, `nhan_vien_id`, `thoi_gian_vao`, `thoi_gian_ra`, `hop_le`, `ghi_chu`) VALUES
(1, 1, 2, DATE_SUB(NOW(), INTERVAL 3 HOUR), DATE_SUB(NOW(), INTERVAL 1 HOUR), 1, 'Gói VIP 1 Năm - Check-in bình thường'),
(2, 2, 2, DATE_SUB(NOW(), INTERVAL 2 HOUR), NULL, 1, 'Gói 6 Tháng - Đang trong phòng tập'),
(3, 3, 3, DATE_SUB(NOW(), INTERVAL 45 MINUTE), NULL, 1, 'Gói 3 Tháng - Đang trong phòng tập'),
(4, 4, 2, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 23 HOUR), 0, 'Cảnh báo: Gói tập đã quá hạn sử dụng!');

-- 8. Hóa đơn
INSERT INTO `hoa_don` (`id`, `ma_hd`, `phieu_dang_ky_id`, `hoi_vien_id`, `nhan_vien_id`, `ngay_tao`, `tong_tien`, `trang_thai`, `ghi_chu`) VALUES
(1, 'HD2401-001', 1, 1, 2, '2024-01-10 09:30:00', 3600000.00, 'DA_THANH_TOAN', 'Đăng ký gói VIP 1 năm'),
(2, 'HD2402-002', 2, 2, 2, '2024-02-15 14:15:00', 2100000.00, 'DA_THANH_TOAN', 'Đăng ký gói nâng cao 6 tháng'),
(3, 'HD2403-003', 3, 3, 3, '2024-03-01 10:00:00', 1225000.00, 'DA_THANH_TOAN', 'Gói tiêu chuẩn 3 tháng + 1 Pocari'),
(4, 'HD2404-004', 5, 5, 3, CURRENT_TIMESTAMP, 450000.00, 'CHUA_THANH_TOAN', 'Đăng ký gói trải nghiệm 1 tháng');

-- 9. Chi tiết hóa đơn
INSERT INTO `chi_tiet_hoa_don` (`id`, `hoa_don_id`, `loai_muc`, `goi_tap_id`, `dich_vu_id`, `ten_muc`, `so_luong`, `don_gia`, `thanh_tien`) VALUES
(1, 1, 'GOI_TAP', 4, NULL, 'Gói VIP Toàn Diện 1 Năm', 1, 3600000.00, 3600000.00),
(2, 2, 'GOI_TAP', 3, NULL, 'Gói Nâng Cao 6 Tháng', 1, 2100000.00, 2100000.00),
(3, 3, 'GOI_TAP', 2, NULL, 'Gói Tiêu Chuẩn 3 Tháng', 1, 1200000.00, 1200000.00),
(4, 3, 'DICH_VU', NULL, 1, 'Nước điện giải Pocari Sweat (500ml)', 1, 25000.00, 25000.00),
(5, 4, 'GOI_TAP', 1, NULL, 'Gói Trải Nghiệm 1 Tháng', 1, 450000.00, 450000.00);

-- 10. Giao dịch thanh toán
INSERT INTO `giao_dich_thanh_toan` (`id`, `ma_gd`, `hoa_don_id`, `ngay_thanh_toan`, `so_tien`, `phuong_thuc`, `ghi_chu`) VALUES
(1, 'GD-001', 1, '2024-01-10 09:35:00', 3600000.00, 'CHUYEN_KHOAN', 'Chuyển khoản QR ngân hàng Vietcombank'),
(2, 'GD-002', 2, '2024-02-15 14:20:00', 2100000.00, 'THE', 'Quẹt thẻ máy POS Techcombank'),
(3, 'GD-003', 3, '2024-03-01 10:05:00', 1225000.00, 'TIEN_MAT', 'Thu tiền mặt tại quầy lễ tân');
