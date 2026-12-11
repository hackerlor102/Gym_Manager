<?php
/**
 * =========================================================================
 * GÓI CONTROLLER: Lớp điều khiển Gói Tập
 * File: controller/GoiTapController.php
 * Vai trò: Tiếp nhận và xử lý các thao tác quản lý gói tập (CRUD)
 * Phụ thuộc: Model/GoiTap.php, Utils/Validator.php
 * =========================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../model/GoiTap.php';
require_once __DIR__ . '/../utils/Validator.php';

class GoiTapController {
    private $goiTapModel;

    public function __construct() {
        $this->goiTapModel = new GoiTap();
    }

    /**
     * Lấy danh sách gói tập
     */
    public function layDanhSach($onlyActive = false) {
        return $this->goiTapModel->layDanhSach($onlyActive);
    }

    /**
     * Lấy chi tiết gói tập
     */
    public function layChiTiet($id) {
        $id = (int)$id;
        $gt = $this->goiTapModel->layTheoId($id);
        if (!$gt) {
            throw new Exception("Không tìm thấy thông tin gói tập!");
        }
        return $gt;
    }

    /**
     * Thêm mới gói tập
     */
    public function themGoiTap($data) {
        $tenGoi = Validator::clean($data['ten_goi'] ?? '');
        $giaTien = (float)($data['gia_tien'] ?? 0);
        $thoiHan = (int)($data['thoi_han'] ?? 1);
        $moTa = Validator::clean($data['mo_ta'] ?? '');

        if (!Validator::required($tenGoi)) {
            throw new Exception("Tên gói tập không được để trống!");
        }

        if ($giaTien < 0) {
            throw new Exception("Giá tiền gói tập không hợp lệ!");
        }

        if ($thoiHan <= 0) {
            throw new Exception("Thời hạn gói tập phải từ 1 tháng trở lên!");
        }

        $maGoi = 'GT' . str_pad((string)rand(10, 99), 2, '0', STR_PAD_LEFT);

        $id = $this->goiTapModel->themMoi([
            'ma_goi'     => $maGoi,
            'ten_goi'    => $tenGoi,
            'gia_tien'   => $giaTien,
            'thoi_han'   => $thoiHan,
            'mo_ta'      => $moTa,
            'trang_thai' => 'HOAT_DONG'
        ]);

        setFlash("Thêm gói tập mới thành công! Mã: {$maGoi}", "success");
        return $id;
    }

    /**
     * Cập nhật thông tin gói tập
     */
    public function capNhatGoiTap($id, $data) {
        $id = (int)$id;
        $tenGoi = Validator::clean($data['ten_goi'] ?? '');
        $giaTien = (float)($data['gia_tien'] ?? 0);
        $thoiHan = (int)($data['thoi_han'] ?? 1);
        $moTa = Validator::clean($data['mo_ta'] ?? '');
        $trangThai = Validator::clean($data['trang_thai'] ?? 'HOAT_DONG');

        if (!Validator::required($tenGoi)) {
            throw new Exception("Tên gói tập không được để trống!");
        }

        if ($giaTien < 0 || $thoiHan <= 0) {
            throw new Exception("Giá tiền hoặc thời hạn gói tập không hợp lệ!");
        }

        $this->goiTapModel->capNhat($id, [
            'ten_goi'    => $tenGoi,
            'gia_tien'   => $giaTien,
            'thoi_han'   => $thoiHan,
            'mo_ta'      => $moTa,
            'trang_thai' => $trangThai
        ]);

        setFlash("Cập nhật gói tập thành công!", "success");
        return true;
    }

    /**
     * Xóa hoặc ngừng kinh doanh gói tập
     */
    public function xoaGoiTap($id) {
        $id = (int)$id;
        $mode = $this->goiTapModel->xoa($id);
        if ($mode === 'hard') {
            setFlash("Đã xóa gói tập khỏi hệ thống!", "success");
        } else {
            setFlash("Gói tập đã có lượt đăng ký nên hệ thống chuyển sang trạng thái Ngừng hoạt động để bảo toàn lịch sử!", "info");
        }
        return true;
    }
}
