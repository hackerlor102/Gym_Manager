<?php
/**
 * =========================================================================
 * GÓI MODEL: Lớp thực thể Dịch Vụ
 * File: model/DichVu.php
 * Vai trò: Quản lý các dịch vụ phát sinh ngoài gói tập (nước, khăn, locker...)
 * Phụ thuộc: Data/Database.php
 * =========================================================================
 */

require_once __DIR__ . '/../data/Database.php';

class DichVu {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Lấy danh sách dịch vụ
     */
    public function layDanhSach($onlyActive = false) {
        $sql = "SELECT * FROM dich_vu";
        if ($onlyActive) {
            $sql .= " WHERE trang_thai = 'HOAT_DONG'";
        }
        $sql .= " ORDER BY don_gia ASC";
        return $this->db->select($sql);
    }

    /**
     * Lấy chi tiết dịch vụ theo ID
     */
    public function layTheoId($id) {
        $sql = "SELECT * FROM dich_vu WHERE id = :id LIMIT 1";
        return $this->db->selectOne($sql, [':id' => $id]);
    }

    /**
     * Thêm mới dịch vụ
     */
    public function themMoi($data) {
        return $this->db->insert('dich_vu', [
            'ma_dv'       => $data['ma_dv'],
            'ten_dich_vu' => $data['ten_dich_vu'],
            'don_gia'     => $data['don_gia'],
            'mo_ta'       => $data['mo_ta'] ?? null,
            'trang_thai'  => $data['trang_thai'] ?? 'HOAT_DONG'
        ]);
    }

    /**
     * Cập nhật dịch vụ
     */
    public function capNhat($id, $data) {
        return $this->db->update('dich_vu', [
            'ten_dich_vu' => $data['ten_dich_vu'],
            'don_gia'     => $data['don_gia'],
            'mo_ta'       => $data['mo_ta'] ?? null,
            'trang_thai'  => $data['trang_thai'] ?? 'HOAT_DONG'
        ], "id = :id", [':id' => $id]);
    }
}
