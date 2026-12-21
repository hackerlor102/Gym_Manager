<?php
/**
 * =========================================================================
 * GÓI CONTROLLER: Lớp điều khiển Đăng Ký & Gia Hạn Gói Tập
 * File: controller/DangKyGoiTapController.php
 * Vai trò: Xử lý quy trình đăng ký gói mới, gia hạn gói, tính hạn dùng và tạo hóa đơn
 * Phụ thuộc: Model/PhieuDangKyGoiTap, Model/HoiVien, Model/GoiTap, Model/HoaDon, Model/ChiTietHoaDon
 * =========================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../model/PhieuDangKyGoiTap.php';
require_once __DIR__ . '/../model/HoiVien.php';
require_once __DIR__ . '/../model/GoiTap.php';
require_once __DIR__ . '/../model/HoaDon.php';
require_once __DIR__ . '/../model/ChiTietHoaDon.php';
require_once __DIR__ . '/../utils/Validator.php';

class DangKyGoiTapController {
    private $phieuModel;
    private $hoiVienModel;
    private $goiTapModel;
    private $hoaDonModel;
    private $chiTietHdModel;

    public function __construct() {
        $this->phieuModel = new PhieuDangKyGoiTap();
        $this->hoiVienModel = new HoiVien();
        $this->goiTapModel = new GoiTap();
        $this->hoaDonModel = new HoaDon();
        $this->chiTietHdModel = new ChiTietHoaDon();
    }

    /**
     * Xử lý đăng ký mới hoặc gia hạn gói tập cho hội viên
     * @param array $data Thông tin gửi từ GiaHanGoiTapUI
     * @return array Kết quả gồm phieu_id, hoa_don_id, ma_hd
     */
    public function xuLyDangKyHoacGiaHan($data) {
        $hoiVienId = (int)($data['hoi_vien_id'] ?? 0);
        $goiTapId  = (int)($data['goi_tap_id'] ?? 0);
        $nhanVienId = (int)($data['nhan_vien_id'] ?? ($_SESSION['nhan_vien_id'] ?? 2));
        $loaiDangKy = Validator::clean($data['loai_dang_ky'] ?? 'DANG_KY_MOI');
        $ghiChu = Validator::clean($data['ghi_chu'] ?? '');

        if ($hoiVienId <= 0 || $goiTapId <= 0) {
            throw new Exception("Vui lòng chọn đầy đủ thông tin hội viên và gói tập!");
        }

        $hv = $this->hoiVienModel->layTheoId($hoiVienId);
        if (!$hv) {
            throw new Exception("Hội viên không tồn tại!");
        }

        $gt = $this->goiTapModel->layTheoId($goiTapId);
        if (!$gt || $gt['trang_thai'] !== 'HOAT_DONG') {
            throw new Exception("Gói tập không hợp lệ hoặc đã ngừng kinh doanh!");
        }

        $thoiHanThang = (int)$gt['thoi_han'];
        $giaTien = (float)$gt['gia_tien'];

        // Tính ngày bắt đầu và kết thúc
        $today = date('Y-m-d');
        $ngayBatDau = $today;

        // Nếu là gia hạn, kiểm tra xem gói cũ còn hạn không để cộng nối tiếp
        $phieuCu = $this->phieuModel->layPhieuHieuLucCuaHoiVien($hoiVienId);
        if ($loaiDangKy === 'GIA_HAN' && $phieuCu) {
            if ($phieuCu['ngay_ket_thuc'] >= $today) {
                // Ngày bắt đầu = Ngày hết hạn cũ + 1 ngày
                $ngayBatDau = date('Y-m-d', strtotime($phieuCu['ngay_ket_thuc'] . ' +1 day'));
            }
        }

        // Tính ngày kết thúc
        $ngayKetThuc = date('Y-m-d', strtotime("{$ngayBatDau} +{$thoiHanThang} month"));

        // 1. Tạo phiếu đăng ký gói tập
        $maPhieu = 'PDK-' . date('ymd') . '-' . rand(100, 999);
        $phieuId = $this->phieuModel->taoPhieu([
            'ma_phieu'              => $maPhieu,
            'hoi_vien_id'           => $hoiVienId,
            'goi_tap_id'            => $goiTapId,
            'nhan_vien_id'          => $nhanVienId,
            'loai_dang_ky'          => $loaiDangKy,
            'ngay_dang_ky'          => $today,
            'ngay_bat_dau'          => $ngayBatDau,
            'ngay_ket_thuc'         => $ngayKetThuc,
            'trang_thai_thanh_toan' => 'CHUA_THANH_TOAN'
        ]);

        // 2. Tự động lập Hóa đơn chưa thanh toán tương ứng
        $maHD = 'HD' . date('ymd') . rand(100, 999);
        $hoaDonId = $this->hoaDonModel->taoMoi([
            'ma_hd'            => $maHD,
            'phieu_dang_ky_id' => $phieuId,
            'hoi_vien_id'      => $hoiVienId,
            'nhan_vien_id'     => $nhanVienId,
            'ngay_tao'         => date('Y-m-d H:i:s'),
            'tong_tien'        => $giaTien,
            'trang_thai'       => 'CHUA_THANH_TOAN',
            'ghi_chu'          => ($loaiDangKy === 'GIA_HAN' ? 'Gia hạn gói tập: ' : 'Đăng ký gói tập mới: ') . $gt['ten_goi'] . ($ghiChu ? " - $ghiChu" : '')
        ]);

        // 3. Thêm dòng Chi Tiết Hóa Đơn
        $this->chiTietHdModel->themMoi([
            'hoa_don_id' => $hoaDonId,
            'loai_muc'   => 'GOI_TAP',
            'goi_tap_id' => $goiTapId,
            'dich_vu_id' => null,
            'ten_muc'    => $gt['ten_goi'] . ' (' . $gt['thoi_han'] . ' tháng)',
            'so_luong'   => 1,
            'don_gia'    => $giaTien,
            'thanh_tien' => $giaTien
        ]);

        setFlash("Tạo phiếu " . ($loaiDangKy === 'GIA_HAN' ? 'gia hạn' : 'đăng ký') . " thành công! Mã HĐ: {$maHD}", "success");

        return [
            'phieu_id'   => $phieuId,
            'hoa_don_id' => $hoaDonId,
            'ma_hd'      => $maHD
        ];
    }

    /**
     * Lấy danh sách phiếu đăng ký gần đây
     */
    public function layDanhSachPhieu($limit = 50) {
        return $this->phieuModel->layDanhSach($limit);
    }
}
