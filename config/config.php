<?php
/**
 * =========================================================================
 * GÓI CONFIG: Cấu hình hệ thống và thông số kết nối CSDL
 * File: config/config.php
 * Vai trò: Chứa thông số kết nối tách riêng khỏi code nghiệp vụ
 * =========================================================================
 */

// Bắt đầu session nếu chưa khởi tạo
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Thiết lập múi giờ Việt Nam
date_default_timezone_set('Asia/Ho_Chi_Minh');

// 1. Cấu hình Cơ sở dữ liệu MySQL (XAMPP)
define('DB_HOST', '127.0.0.1');      // hoặc localhost
define('DB_PORT', '3306');           // Cổng mặc định của MySQL
define('DB_NAME', 'gym_db');         // Tên CSDL chuẩn theo thiết kế nhóm
define('DB_USER', 'root');           // Tài khoản mặc định XAMPP
define('DB_PASS', '');               // Mật khẩu mặc định XAMPP để trống
define('DB_CHARSET', 'utf8mb4');

// 2. Cấu hình Ứng dụng & Đường dẫn
define('APP_NAME', 'GYMFIT PRO - Quản Lý Phòng Gym');
define('APP_VERSION', '2.0 (Kiến trúc Boundary-Controller-Model)');

// Tự động nhận diện Base URL
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$rootDir = preg_replace('#/(boundary|controller|model|data|utils|config)$#', '', $scriptDir);
define('BASE_URL', rtrim($protocol . $host . $rootDir, '/') . '/');

/**
 * Helper: Tạo URL tuyệt đối trong dự án
 */
function url($path = '') {
    return BASE_URL . ltrim($path, '/');
}

/**
 * Helper: Tạo đường dẫn tài nguyên tĩnh trong public/
 */
function asset($path = '') {
    return BASE_URL . 'public/' . ltrim($path, '/');
}

/**
 * Helper: Ghi nhận thông báo tạm thời (Flash message)
 */
function setFlash($message, $type = 'success') {
    $_SESSION['FLASH_MSG'] = [
        'message' => $message,
        'type'    => $type // 'success', 'danger', 'warning', 'info'
    ];
}

/**
 * Helper: Lấy thông báo tạm thời ra hiển thị và tự xóa
 */
function getFlash() {
    if (!empty($_SESSION['FLASH_MSG'])) {
        $msg = $_SESSION['FLASH_MSG'];
        unset($_SESSION['FLASH_MSG']);
        return $msg;
    }
    return null;
}
