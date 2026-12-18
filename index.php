<?php
/**
 * =========================================================================
 * ĐIỀU PHỐI ĐIỂM VÀO HỆ THỐNG (ENTRY POINT)
 * File: index.php
 * Chức năng: Kiểm tra trạng thái đăng nhập và điều hướng về đúng trang Boundary
 * =========================================================================
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/controller/TaiKhoanController.php';

// 1. Nếu chưa đăng nhập -> Chuyển hướng tới giao diện Đăng Nhập (DangNhapUI)
if (empty($_SESSION['user_id'])) {
    header("Location: " . url('boundary/DangNhapUI.php'));
    exit;
}

// 2. Nếu đã đăng nhập -> Chuyển về đúng trang mặc định theo phân quyền
$role = $_SESSION['user_role'] ?? 'NHAN_VIEN';

if ($role === 'QUAN_LY') {
    header("Location: " . url('boundary/ThongKeUI.php'));
} else {
    header("Location: " . url('boundary/CheckInUI.php'));
}
exit;
