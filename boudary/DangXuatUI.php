<?php
/**
 * =========================================================================
 * GÓI BOUNDARY: Giao diện Đăng Xuất
 * File: boundary/DangXuatUI.php
 * Chức năng: Đăng xuất, kết thúc phiên làm việc, chuyển về DangNhapUI
 * Nguồn: Báo cáo nhóm (Mục 2)
 * =========================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controller/TaiKhoanController.php';

$controller = new TaiKhoanController();
$controller->dangXuat();

setFlash("Bạn đã đăng xuất khỏi hệ thống an toàn!", "info");
header("Location: " . url('boundary/DangNhapUI.php'));
exit;
