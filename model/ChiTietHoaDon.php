<?php
/**
 * =========================================================================
 * GÓI MODEL: Lớp thực thể Chi Tiết Hóa Đơn
 * File: model/ChiTietHoaDon.php
 * Vai trò: Quản lý từng dòng mặt hàng (gói tập, dịch vụ) trong một hóa đơn
 * Phụ thuộc: Data/Database.php
 * =========================================================================
 */

require_once __DIR__ . '/../data/Database.php';

class ChiTietHoaDon {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Thêm một dòng chi tiết vào hóa đơn
     */
    public function themMoi($data) {
        $soLuong = (int)($data['so_luong'] ?? 1);
        $donGia = (float)($data['don_gia'] ?? 0);
        $thanhTien = $soLuong * $donGia;

        return $this->db->insert('chi_tiet_hoa_don', [
            'hoa_don_id' => $data['hoa_don_id'],
            'loai_muc'   => $data['loai_muc'] ?? 'GOI_TAP',
            'goi_tap_id' => $data['goi_tap_id'] ?? null,
            'dich_vu_id' => $data['dich_vu_id'] ?? null,
            'ten_muc'    => $data['ten_muc'],
            'so_luong'   => $soLuong,
            'don_gia'    => $donGia,
            'thanh_tien' => $thanhTien
        ]);
    }

    /**
     * Lấy tất cả các dòng chi tiết của một hóa đơn
     */
    public function layTheoHoaDonId($hoaDonId) {
        $sql = "SELECT ct.*, gt.thoi_han
                FROM chi_tiet_hoa_don ct
                LEFT JOIN goi_tap gt ON ct.goi_tap_id = gt.id
                WHERE ct.hoa_don_id = :hdid
                ORDER BY ct.id ASC";
        return $this->db->select($sql, [':hdid' => $hoaDonId]);
    }
}
