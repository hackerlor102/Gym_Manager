<?php
/**
 * =========================================================================
 * GÓI CONTROLLER: Lớp điều khiển Hóa Đơn
 * File: controller/HoaDonController.php
 * Vai trò: Tiếp nhận yêu cầu xem, chi tiết, lập hóa đơn dịch vụ và chuẩn bị dữ liệu in
 * Phụ thuộc: Model/HoaDon, Model/ChiTietHoaDon, Model/HoiVien, Model/DichVu
 * =========================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../model/HoaDon.php';
require_once __DIR__ . '/../model/ChiTietHoaDon.php';
require_once __DIR__ . '/../model/HoiVien.php';
require_once __DIR__ . '/../model/DichVu.php';
require_once __DIR__ . '/../utils/Validator.php';
require_once __DIR__ . '/../utils/Formatter.php';

class HoaDonController {
    private $hoaDonModel;
    private $chiTietModel;
    private $hoiVienModel;
    private $dichVuModel;

    public function __construct() {
        $this->hoaDonModel = new HoaDon();
        $this->chiTietModel = new ChiTietHoaDon();
        $this->hoiVienModel = new HoiVien();
        $this->dichVuModel = new DichVu();
    }

    /**
     * Lấy danh sách hóa đơn theo bộ lọc
     */
    public function layDanhSach($fromDate = '', $toDate = '', $trangThai = '', $keyword = '') {
        $fromDate = Validator::clean($fromDate);
        $toDate = Validator::clean($toDate);
        $trangThai = Validator::clean($trangThai);
        $keyword = Validator::clean($keyword);

        return $this->hoaDonModel->layDanhSach($fromDate, $toDate, $trangThai, $keyword);
    }

    /**
     * Lấy chi tiết đầy đủ của một hóa đơn (kèm danh sách chi tiết các mặt hàng)
     */
    public function layChiTiet($id) {
        $id = (int)$id;
        $hd = $this->hoaDonModel->layTheoId($id);
        if (!$hd) {
            throw new Exception("Không tìm thấy thông tin hóa đơn #{$id}!");
        }

        $items = $this->chiTietModel->layTheoHoaDonId($id);
        $hd['chi_tiet'] = $items;
        return $hd;
    }

    /**
     * Lập hóa đơn mua dịch vụ bổ trợ ngoài gói tập
     */
    public function lapHoaDonDichVu($data) {
        $hoiVienId = (int)($data['hoi_vien_id'] ?? 0);
        $dichVuId  = (int)($data['dich_vu_id'] ?? 0);
        $soLuong   = max(1, (int)($data['so_luong'] ?? 1));
        $nhanVienId = (int)($data['nhan_vien_id'] ?? ($_SESSION['nhan_vien_id'] ?? 2));
        $ghiChu    = Validator::clean($data['ghi_chu'] ?? '');

        if ($hoiVienId <= 0 || $dichVuId <= 0) {
            throw new Exception("Vui lòng chọn hội viên và dịch vụ cần thanh toán!");
        }

        $dv = $this->dichVuModel->layTheoId($dichVuId);
        if (!$dv) {
            throw new Exception("Dịch vụ không tồn tại!");
        }

        $donGia = (float)$dv['don_gia'];
        $thanhTien = $donGia * $soLuong;

        $maHD = 'HD' . date('ymd') . rand(100, 999);
        $hoaDonId = $this->hoaDonModel->taoMoi([
            'ma_hd'            => $maHD,
            'phieu_dang_ky_id' => null,
            'hoi_vien_id'      => $hoiVienId,
            'nhan_vien_id'     => $nhanVienId,
            'ngay_tao'         => date('Y-m-d H:i:s'),
            'tong_tien'        => $thanhTien,
            'trang_thai'       => 'CHUA_THANH_TOAN',
            'ghi_chu'          => "Mua dịch vụ: {$dv['ten_dich_vu']} (SL: {$soLuong})" . ($ghiChu ? " - $ghiChu" : '')
        ]);

        $this->chiTietModel->themMoi([
            'hoa_don_id' => $hoaDonId,
            'loai_muc'   => 'DICH_VU',
            'goi_tap_id' => null,
            'dich_vu_id' => $dichVuId,
            'ten_muc'    => $dv['ten_dich_vu'],
            'so_luong'   => $soLuong,
            'don_gia'    => $donGia,
            'thanh_tien' => $thanhTien
        ]);

        setFlash("Lập hóa đơn dịch vụ thành công! Mã HĐ: {$maHD}", "success");
        return $hoaDonId;
    }

    /**
     * Lấy danh sách các hóa đơn chưa thanh toán
     */
    public function layDanhSachChuaThanhToan() {
        return $this->hoaDonModel->layDanhSachChuaThanhToan();
    }
}
