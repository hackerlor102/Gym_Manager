<?php
/**
 * =========================================================================
 * GÓI CONTROLLER: Lớp điều khiển Hội Viên
 * File: controller/HoiVienController.php
 * Vai trò: Tiếp nhận yêu cầu xem, thêm, sửa, tìm kiếm hội viên và lịch sử
 * Phụ thuộc: Model/HoiVien.php, Utils/Validator.php
 * =========================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../model/HoiVien.php';
require_once __DIR__ . '/../utils/Validator.php';

class HoiVienController {
    private $hoiVienModel;

    public function __construct() {
        $this->hoiVienModel = new HoiVien();
    }

    /**
     * Lấy danh sách hội viên (hỗ trợ lọc và tìm kiếm)
     */
    public function layDanhSach($keyword = '', $trangThai = '') {
        $keyword = Validator::clean($keyword);
        $trangThai = Validator::clean($trangThai);
        return $this->hoiVienModel->layDanhSach($keyword, $trangThai);
    }

    /**
     * Lấy chi tiết một hội viên
     */
    public function layChiTiet($id) {
        $id = (int)$id;
        $hv = $this->hoiVienModel->layTheoId($id);
        if (!$hv) {
            throw new Exception("Không tìm thấy hội viên yêu cầu!");
        }
        return $hv;
    }

    /**
     * Thêm mới hội viên
     */
    public function themHoiVien($data) {
        $hoTen = Validator::clean($data['ho_ten'] ?? '');
        $soDienThoai = Validator::clean($data['so_dien_thoai'] ?? '');
        $email = Validator::clean($data['email'] ?? '');
        $gioiTinh = Validator::clean($data['gioi_tinh'] ?? 'Nam');
        $ngaySinh = Validator::clean($data['ngay_sinh'] ?? '');
        $diaChi = Validator::clean($data['dia_chi'] ?? '');

        if (!Validator::required($hoTen)) {
            throw new Exception("Họ tên hội viên không được để trống!");
        }

        if (!Validator::required($soDienThoai)) {
            throw new Exception("Số điện thoại không được để trống!");
        }

        if (!Validator::isPhone($soDienThoai)) {
            throw new Exception("Số điện thoại không đúng định dạng (cần 10 chữ số)! Số nhập: " . $soDienThoai);
        }

        if (!empty($email) && !Validator::isEmail($email)) {
            throw new Exception("Email không đúng định dạng!");
        }

        // Tự động sinh mã hội viên nếu chưa có
        $maHV = 'HV' . date('ymd') . rand(100, 999);

        $id = $this->hoiVienModel->themMoi([
            'ma_hv'         => $maHV,
            'ho_ten'        => $hoTen,
            'ngay_sinh'     => !empty($ngaySinh) ? $ngaySinh : null,
            'gioi_tinh'     => $gioiTinh,
            'so_dien_thoai' => $soDienThoai,
            'email'         => !empty($email) ? $email : null,
            'dia_chi'       => !empty($diaChi) ? $diaChi : null,
            'ngay_tham_gia' => date('Y-m-d'),
            'trang_thai'    => 'HOAT_DONG'
        ]);

        setFlash("Thêm mới hội viên thành công! Mã: {$maHV}", "success");
        return $id;
    }

    /**
     * Cập nhật thông tin hội viên
     */
    public function capNhatHoiVien($id, $data) {
        $id = (int)$id;
        $hoTen = Validator::clean($data['ho_ten'] ?? '');
        $soDienThoai = Validator::clean($data['so_dien_thoai'] ?? '');
        $email = Validator::clean($data['email'] ?? '');
        $gioiTinh = Validator::clean($data['gioi_tinh'] ?? 'Nam');
        $ngaySinh = Validator::clean($data['ngay_sinh'] ?? '');
        $diaChi = Validator::clean($data['dia_chi'] ?? '');
        $trangThai = Validator::clean($data['trang_thai'] ?? 'HOAT_DONG');

        if (!Validator::required($hoTen)) {
            throw new Exception("Họ tên không được để trống!");
        }

        if (!Validator::isPhone($soDienThoai)) {
            throw new Exception("Số điện thoại không đúng định dạng!");
        }

        if (!empty($email) && !Validator::isEmail($email)) {
            throw new Exception("Email không đúng định dạng!");
        }

        $this->hoiVienModel->capNhat($id, [
            'ho_ten'        => $hoTen,
            'ngay_sinh'     => !empty($ngaySinh) ? $ngaySinh : null,
            'gioi_tinh'     => $gioiTinh,
            'so_dien_thoai' => $soDienThoai,
            'email'         => !empty($email) ? $email : null,
            'dia_chi'       => !empty($diaChi) ? $diaChi : null,
            'trang_thai'    => $trangThai
        ]);

        setFlash("Cập nhật thông tin hội viên thành công!", "success");
        return true;
    }

    /**
     * Tra cứu nhanh hội viên theo mã hoặc SĐT
     */
    public function traCuu($query) {
        $query = Validator::clean($query);
        return $this->hoiVienModel->traCuu($query);
    }

    /**
     * Xem lịch sử giao dịch của hội viên
     */
    public function layLichSuGiaoDich($id) {
        $id = (int)$id;
        return $this->hoiVienModel->layLichSuGiaoDich($id);
    }
}
