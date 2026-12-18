<?php
/**
 * =========================================================================
 * GÓI MODEL: Lớp thực thể Gói Tập
 * File: model/GoiTap.php
 * Vai trò: Quản lý danh mục gói tập (tên gói, giá, thời hạn, mô tả, trạng thái)
 * Phụ thuộc: Data/Database.php
 * =========================================================================
 */

require_once __DIR__ . '/../data/Database.php';

class GoiTap {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Lấy danh sách tất cả gói tập
     */
    public function layDanhSach($onlyActive = false) {
        $sql = "SELECT gt.*, COUNT(pdk.id) as so_luot_dang_ky
                FROM goi_tap gt
                LEFT JOIN phieu_dang_ky_goi_tap pdk ON pdk.goi_tap_id = gt.id";
        
        if ($onlyActive) {
            $sql .= " WHERE gt.trang_thai = 'HOAT_DONG'";
        }
        
        $sql .= " GROUP BY gt.id ORDER BY gt.gia_tien ASC";
        return $this->db->select($sql);
    }

    /**
     * Lấy chi tiết gói tập theo ID
     */
    public function layTheoId($id) {
        $sql = "SELECT * FROM goi_tap WHERE id = :id LIMIT 1";
        return $this->db->selectOne($sql, [':id' => $id]);
    }

    /**
     * Thêm mới gói tập
     */
    public function themMoi($data) {
        $check = $this->db->selectOne("SELECT id FROM goi_tap WHERE ma_goi = :ma", [':ma' => $data['ma_goi']]);
        if ($check) {
            throw new Exception("Mã gói tập '{$data['ma_goi']}' đã tồn tại!");
        }

        return $this->db->insert('goi_tap', [
            'ma_goi'     => $data['ma_goi'],
            'ten_goi'    => $data['ten_goi'],
            'gia_tien'   => $data['gia_tien'],
            'thoi_han'   => $data['thoi_han'],
            'mo_ta'      => $data['mo_ta'] ?? null,
            'trang_thai' => $data['trang_thai'] ?? 'HOAT_DONG'
        ]);
    }

    /**
     * Cập nhật thông tin gói tập
     */
    public function capNhat($id, $data) {
        return $this->db->update('goi_tap', [
            'ten_goi'    => $data['ten_goi'],
            'gia_tien'   => $data['gia_tien'],
            'thoi_han'   => $data['thoi_han'],
            'mo_ta'      => $data['mo_ta'] ?? null,
            'trang_thai' => $data['trang_thai'] ?? 'HOAT_DONG'
        ], "id = :id", [':id' => $id]);
    }

    /**
     * Xóa gói tập (xóa vĩnh viễn nếu chưa có hội viên đăng ký, ngược lại chuyển sang NGUNG_HOAT_DONG)
     * @return string 'hard' nếu đã xóa hẳn khỏi CSDL, 'soft' nếu chuyển sang ngừng hoạt động
     */
    public function xoa($id) {
        $countRow = $this->db->selectOne(
            "SELECT COUNT(*) as total FROM phieu_dang_ky_goi_tap WHERE goi_tap_id = :id",
            [':id' => $id]
        );
        $soLuot = (int)($countRow['total'] ?? 0);

        if ($soLuot === 0) {
            $this->db->delete('goi_tap', "id = :id", [':id' => $id]);
            return 'hard';
        }

        $this->db->update('goi_tap', [
            'trang_thai' => 'NGUNG_HOAT_DONG'
        ], "id = :id", [':id' => $id]);
        return 'soft';
    }
}
