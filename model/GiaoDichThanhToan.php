<?php
/**
 * =========================================================================
 * GÓI MODEL: Lớp thực thể Giao Dịch Thanh Toán
 * File: model/GiaoDichThanhToan.php
 * Vai trò: Ghi nhận và quản lý mỗi lượt thanh toán của hóa đơn
 * Phụ thuộc: Data/Database.php
 * =========================================================================
 */

require_once __DIR__ . '/../data/Database.php';

class GiaoDichThanhToan {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Ghi nhận một giao dịch thanh toán thành công
     */
    public function ghiNhanThanhToan($data) {
        return $this->db->insert('giao_dich_thanh_toan', [
            'ma_gd'           => $data['ma_gd'],
            'hoa_don_id'      => $data['hoa_don_id'],
            'ngay_thanh_toan' => $data['ngay_thanh_toan'] ?? date('Y-m-d H:i:s'),
            'so_tien'         => $data['so_tien'],
            'phuong_thuc'     => $data['phuong_thuc'] ?? 'TIEN_MAT',
            'ghi_chu'         => $data['ghi_chu'] ?? null
        ]);
    }

    /**
     * Lấy thông tin thanh toán theo mã hóa đơn
     */
    public function layTheoHoaDonId($hoaDonId) {
        $sql = "SELECT * FROM giao_dich_thanh_toan WHERE hoa_don_id = :id ORDER BY id DESC LIMIT 1";
        return $this->db->selectOne($sql, [':id' => $hoaDonId]);
    }

    /**
     * Thống kê tổng tiền thanh toán theo phương thức trong khoảng thời gian
     */
    public function thongKeTheoPhuongThuc($fromDate, $toDate) {
        $sql = "SELECT phuong_thuc, SUM(so_tien) as tong_tien, COUNT(id) as so_giao_dich
                FROM giao_dich_thanh_toan
                WHERE DATE(ngay_thanh_toan) BETWEEN :from AND :to
                GROUP BY phuong_thuc";
        return $this->db->select($sql, [':from' => $fromDate, ':to' => $toDate]);
    }
}
