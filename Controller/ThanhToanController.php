<?php
/**
 * =========================================================================
 * GÓI CONTROLLER: Lớp điều khiển Thanh Toán
 * File: controller/ThanhToanController.php
 * Vai trò: Xác nhận thanh toán hóa đơn, lưu giao dịch và kích hoạt gói tập
 * Phụ thuộc: Model/GiaoDichThanhToan, Model/HoaDon, Model/PhieuDangKyGoiTap, Model/HoiVien
 * =========================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../model/GiaoDichThanhToan.php';
require_once __DIR__ . '/../model/HoaDon.php';
require_once __DIR__ . '/../model/PhieuDangKyGoiTap.php';
require_once __DIR__ . '/../model/HoiVien.php';
require_once __DIR__ . '/../utils/Validator.php';

class ThanhToanController {
    private $giaoDichModel;
    private $hoaDonModel;
    private $phieuModel;
    private $hoiVienModel;

    public function __construct() {
        $this->giaoDichModel = new GiaoDichThanhToan();
        $this->hoaDonModel = new HoaDon();
        $this->phieuModel = new PhieuDangKyGoiTap();
        $this->hoiVienModel = new HoiVien();
    }

    /**
     * Xác nhận thanh toán hóa đơn và lưu giao dịch
     */
    public function xacNhanThanhToan($data) {
        $hoaDonId = (int)($data['hoa_don_id'] ?? 0);
        $phuongThuc = Validator::clean($data['phuong_thuc'] ?? 'TIEN_MAT');
        $ghiChu = Validator::clean($data['ghi_chu'] ?? '');

        if ($hoaDonId <= 0) {
            throw new Exception("Vui lòng chọn hóa đơn cần thanh toán!");
        }

        $hd = $this->hoaDonModel->layTheoId($hoaDonId);
        if (!$hd) {
            throw new Exception("Hóa đơn không tồn tại!");
        }

        if ($hd['trang_thai'] === 'DA_THANH_TOAN') {
            throw new Exception("Hóa đơn #{$hd['ma_hd']} đã được thanh toán trước đó!");
        }

        $soTien = (float)$hd['tong_tien'];
        $maGD = 'GD-' . date('ymd') . rand(100, 999);

        // 1. Ghi nhận giao dịch thanh toán
        $this->giaoDichModel->ghiNhanThanhToan([
            'ma_gd'           => $maGD,
            'hoa_don_id'      => $hoaDonId,
            'ngay_thanh_toan' => date('Y-m-d H:i:s'),
            'so_tien'         => $soTien,
            'phuong_thuc'     => $phuongThuc,
            'ghi_chu'         => $ghiChu
        ]);

        // 2. Chuyển trạng thái hóa đơn sang DA_THANH_TOAN
        $this->hoaDonModel->capNhatTrangThai($hoaDonId, 'DA_THANH_TOAN');

        // 3. Nếu hóa đơn này gắn liền với Phiếu đăng ký gói tập -> kích hoạt gói
        if (!empty($hd['phieu_dang_ky_id'])) {
            $this->phieuModel->capNhatTrangThaiThanhToan($hd['phieu_dang_ky_id'], 'DA_THANH_TOAN');
            // Cập nhật trạng thái hội viên sang hoạt động
            $this->hoiVienModel->capNhat($hd['hoi_vien_id'], [
                'ho_ten'        => $hd['ten_hoi_vien'],
                'so_dien_thoai' => $hd['so_dien_thoai'],
                'trang_thai'    => 'HOAT_DONG'
            ]);
        }

        setFlash("Xác nhận thanh toán thành công cho hóa đơn #{$hd['ma_hd']}! Mã GD: {$maGD}", "success");

        return [
            'ma_gd'      => $maGD,
            'hoa_don_id' => $hoaDonId,
            'so_tien'    => $soTien
        ];
    }

    /**
     * Lấy danh sách hóa đơn chưa thanh toán
     */
    public function layDanhSachChuaThanhToan() {
        return $this->hoaDonModel->layDanhSachChuaThanhToan();
    }
}
