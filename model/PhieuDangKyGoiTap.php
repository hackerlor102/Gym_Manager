<?php
/**
 * =========================================================================
 * GÓI MODEL: Lớp thực thể Phiếu Đăng Ký Gói Tập
 * File: model/PhieuDangKyGoiTap.php
 * Vai trò: Quản lý thông tin đăng ký/gia hạn gói, ngày hiệu lực và kiểm tra hạn
 * Phụ thuộc: Data/Database.php
 * =========================================================================
 */

require_once __DIR__ . '/../data/Database.php';

class PhieuDangKyGoiTap {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Tạo phiếu đăng ký / gia hạn mới
     */
    public function taoPhieu($data) {
        return $this->db->insert('phieu_dang_ky_goi_tap', [
            'ma_phieu'              => $data['ma_phieu'],
            'hoi_vien_id'           => $data['hoi_vien_id'],
            'goi_tap_id'            => $data['goi_tap_id'],
            'nhan_vien_id'          => $data['nhan_vien_id'],
            'loai_dang_ky'          => $data['loai_dang_ky'] ?? 'DANG_KY_MOI',
            'ngay_dang_ky'          => $data['ngay_dang_ky'] ?? date('Y-m-d'),
            'ngay_bat_dau'          => $data['ngay_bat_dau'],
            'ngay_ket_thuc'         => $data['ngay_ket_thuc'],
            'trang_thai_thanh_toan' => $data['trang_thai_thanh_toan'] ?? 'CHUA_THANH_TOAN'
        ]);
    }

    /**
     * Lấy chi tiết phiếu đăng ký theo ID
     */
    public function layTheoId($id) {
        $sql = "SELECT p.*, hv.ho_ten as ten_hoi_vien, hv.ma_hv, gt.ten_goi, gt.gia_tien, gt.thoi_han, nv.ho_ten as ten_nhan_vien
                FROM phieu_dang_ky_goi_tap p
                JOIN hoi_vien hv ON p.hoi_vien_id = hv.id
                JOIN goi_tap gt ON p.goi_tap_id = gt.id
                JOIN nhan_vien nv ON p.nhan_vien_id = nv.id
                WHERE p.id = :id LIMIT 1";
        return $this->db->selectOne($sql, [':id' => $id]);
    }

    /**
     * Lấy phiếu đăng ký còn hiệu lực gần nhất của một hội viên
     * Dùng để kiểm tra khi Check-in hoặc khi Gia hạn gói
     */
    public function layPhieuHieuLucCuaHoiVien($hoiVienId) {
        $sql = "SELECT p.*, gt.ten_goi, gt.ma_goi, gt.thoi_han,
                       DATEDIFF(p.ngay_ket_thuc, CURRENT_DATE()) as so_ngay_con_lai
                FROM phieu_dang_ky_goi_tap p
                JOIN goi_tap gt ON p.goi_tap_id = gt.id
                WHERE p.hoi_vien_id = :hvid 
                  AND p.ngay_ket_thuc >= CURRENT_DATE()
                  AND p.trang_thai_thanh_toan = 'DA_THANH_TOAN'
                ORDER BY p.ngay_ket_thuc DESC 
                LIMIT 1";
        return $this->db->selectOne($sql, [':hvid' => $hoiVienId]);
    }

    /**
     * Lấy danh sách phiếu đăng ký mới nhất
     */
    public function layDanhSach($limit = 50) {
        $sql = "SELECT p.*, hv.ho_ten as ten_hoi_vien, hv.ma_hv, hv.so_dien_thoai,
                       gt.ten_goi, gt.gia_tien, nv.ho_ten as ten_nhan_vien
                FROM phieu_dang_ky_goi_tap p
                JOIN hoi_vien hv ON p.hoi_vien_id = hv.id
                JOIN goi_tap gt ON p.goi_tap_id = gt.id
                JOIN nhan_vien nv ON p.nhan_vien_id = nv.id
                ORDER BY p.id DESC LIMIT " . (int)$limit;
        return $this->db->select($sql);
    }

    /**
     * Cập nhật trạng thái thanh toán của phiếu
     */
    public function capNhatTrangThaiThanhToan($id, $trangThai) {
        return $this->db->update('phieu_dang_ky_goi_tap', [
            'trang_thai_thanh_toan' => $trangThai
        ], "id = :id", [':id' => $id]);
    }
}
