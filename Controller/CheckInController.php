<?php
/**
 * =========================================================================
 * GÓI CONTROLLER: Lớp điều khiển Check-In & Check-Out
 * File: controller/CheckInController.php
 * Vai trò: Kiểm tra điều kiện gói tập, xác nhận lượt vào và lượt ra của hội viên
 * Phụ thuộc: Model/LichSuCheckIn, Model/HoiVien, Model/PhieuDangKyGoiTap
 * =========================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../model/LichSuCheckIn.php';
require_once __DIR__ . '/../model/HoiVien.php';
require_once __DIR__ . '/../model/PhieuDangKyGoiTap.php';
require_once __DIR__ . '/../utils/Validator.php';

class CheckInController {
    private $checkInModel;
    private $hoiVienModel;
    private $phieuModel;

    public function __construct() {
        $this->checkInModel = new LichSuCheckIn();
        $this->hoiVienModel = new HoiVien();
        $this->phieuModel = new PhieuDangKyGoiTap();
    }

    /**
     * Xác nhận lượt vào (Check-In)
     * @param string $query Mã hội viên hoặc Số điện thoại
     * @param int $nhanVienId ID nhân viên trực quầy
     * @return array Kết quả kiểm tra và thông tin check-in
     */
    public function xacNhanCheckIn($query, $nhanVienId = null) {
        $query = Validator::clean($query);
        if (empty($query)) {
            throw new Exception("Vui lòng nhập mã thẻ, số điện thoại hoặc tên của hội viên!");
        }

        // Đảm bảo ID nhân viên hợp lệ để thỏa mãn ràng buộc khóa ngoại MySQL
        $db = Database::getInstance();
        if (empty($nhanVienId)) {
            $firstNv = $db->selectOne("SELECT id FROM nhan_vien LIMIT 1");
            $nhanVienId = $firstNv['id'] ?? 1;
        } else {
            $checkNv = $db->selectOne("SELECT id FROM nhan_vien WHERE id = :id", [':id' => $nhanVienId]);
            if (!$checkNv) {
                $firstNv = $db->selectOne("SELECT id FROM nhan_vien LIMIT 1");
                $nhanVienId = $firstNv['id'] ?? 1;
            }
        }

        $hv = $this->hoiVienModel->traCuu($query);
        if (!$hv) {
            throw new Exception("Không tìm thấy hội viên nào khớp với từ khóa: '{$query}'!");
        }

        // Kiểm tra xem hội viên này có đang trong phòng tập không
        $thongBaoLuuY = '';
        $dangOPhong = $this->checkInModel->kiemTraDangTrongPhong($hv['id']);
        if ($dangOPhong) {
            // Tự động đóng lượt check-in cũ chưa check-out để tiếp nhận lượt vào mới
            $this->checkInModel->ghiNhanRa($dangOPhong['id']);
            $thongBaoLuuY = " (Đã tự động check-out lượt vào lúc " . date('H:i', strtotime($dangOPhong['thoi_gian_vao'])) . ")";
        }

        // Kiểm tra tính hợp lệ của gói tập
        $phieuHopLe = $this->phieuModel->layPhieuHieuLucCuaHoiVien($hv['id']);
        $isHopLe = false;
        $ghiChu = '';

        if ($phieuHopLe) {
            $isHopLe = true;
            $soNgayConLai = (int)$phieuHopLe['so_ngay_con_lai'];
            $ghiChu = "Check-in thành công. Gói: {$phieuHopLe['ten_goi']} (còn {$soNgayConLai} ngày)" . $thongBaoLuuY;
        } else {
            $isHopLe = false;
            $ghiChu = "CẢNH BÁO: Hội viên không có gói tập còn hạn hoặc chưa thanh toán!" . $thongBaoLuuY;
        }

        // Ghi nhận lượt check-in vào CSDL
        $this->checkInModel->ghiNhanVao($hv['id'], $nhanVienId, $isHopLe, $ghiChu);

        if (!$isHopLe) {
            setFlash("Ghi nhận lượt vào: Hội viên {$hv['ho_ten']} đã hết hạn gói! Vui lòng hướng dẫn gia hạn.{$thongBaoLuuY}", "warning");
        } else {
            setFlash("Check-in thành công cho hội viên {$hv['ho_ten']}! Gói: {$phieuHopLe['ten_goi']} (còn {$phieuHopLe['so_ngay_con_lai']} ngày).{$thongBaoLuuY}", "success");
        }

        return [
            'hoi_vien' => $hv,
            'hop_le'   => $isHopLe,
            'ghi_chu'  => $ghiChu
        ];
    }

    /**
     * Tìm kiếm gợi ý nhanh hội viên khi gõ phím
     */
    public function timKiemGoiY($keyword) {
        return $this->hoiVienModel->timKiemGoiY($keyword, 10);
    }

    /**
     * Xác nhận lượt ra (Check-Out)
     */
    public function xacNhanCheckOut($checkInId) {
        $checkInId = (int)$checkInId;
        $res = $this->checkInModel->ghiNhanRa($checkInId);
        if ($res) {
            setFlash("Đã ghi nhận giờ check-out ra khỏi phòng tập!", "info");
        }
        return $res;
    }

    /**
     * Lấy danh sách lượt check-in hôm nay
     */
    public function layLichSuHomNay() {
        return $this->checkInModel->layLichSuHomNay();
    }
}
