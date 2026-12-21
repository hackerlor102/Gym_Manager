<?php
/**
 * =========================================================================
 * GÓI MODEL: Lớp thực thể Lịch Sử Check-In
 * File: model/LichSuCheckIn.php
 * Vai trò: Ghi nhận và quản lý mỗi lượt vào/ra phòng tập của hội viên
 * Phụ thuộc: Data/Database.php
 * =========================================================================
 */

require_once __DIR__ . '/../data/Database.php';

class LichSuCheckIn {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Ghi nhận lượt vào phòng tập (Check-in)
     */
    public function ghiNhanVao($hoiVienId, $nhanVienId, $hopLe = 1, $ghiChu = '') {
        return $this->db->insert('lich_su_check_in', [
            'hoi_vien_id'   => $hoiVienId,
            'nhan_vien_id'  => $nhanVienId,
            'thoi_gian_vao' => date('Y-m-d H:i:s'),
            'thoi_gian_ra'  => null,
            'hop_le'        => $hopLe ? 1 : 0,
            'ghi_chu'       => $ghiChu
        ]);
    }

    /**
     * Ghi nhận lượt ra khỏi phòng tập (Check-out)
     */
    public function ghiNhanRa($checkInId) {
        return $this->db->update('lich_su_check_in', [
            'thoi_gian_ra' => date('Y-m-d H:i:s')
        ], "id = :id AND thoi_gian_ra IS NULL", [':id' => $checkInId]);
    }

    /**
     * Kiểm tra xem hội viên có đang ở trong phòng tập không (đã check-in chưa check-out)
     */
    public function kiemTraDangTrongPhong($hoiVienId) {
        $sql = "SELECT * FROM lich_su_check_in 
                WHERE hoi_vien_id = :id AND thoi_gian_ra IS NULL AND DATE(thoi_gian_vao) = CURRENT_DATE()
                ORDER BY id DESC LIMIT 1";
        return $this->db->selectOne($sql, [':id' => $hoiVienId]);
    }

    /**
     * Lấy danh sách lượt check-in hôm nay
     */
    public function layLichSuHomNay() {
        $sql = "SELECT ci.*, hv.ho_ten as ten_hoi_vien, hv.ma_hv, hv.so_dien_thoai,
                       nv.ho_ten as ten_nhan_vien
                FROM lich_su_check_in ci
                JOIN hoi_vien hv ON ci.hoi_vien_id = hv.id
                JOIN nhan_vien nv ON ci.nhan_vien_id = nv.id
                WHERE DATE(ci.thoi_gian_vao) = CURRENT_DATE()
                ORDER BY ci.thoi_gian_vao DESC";
        return $this->db->select($sql);
    }

    /**
     * Lấy lịch sử check-in của một hội viên cụ thể
     */
    public function layLichSuTheoHoiVien($hoiVienId, $limit = 20) {
        $sql = "SELECT ci.*, nv.ho_ten as ten_nhan_vien
                FROM lich_su_check_in ci
                JOIN nhan_vien nv ON ci.nhan_vien_id = nv.id
                WHERE ci.hoi_vien_id = :hvid
                ORDER BY ci.thoi_gian_vao DESC
                LIMIT " . (int)$limit;
        return $this->db->select($sql, [':hvid' => $hoiVienId]);
    }

    /**
     * Đếm tổng số lượt check-in trong khoảng thời gian
     */
    public function demLuotCheckIn($fromDate, $toDate) {
        $sql = "SELECT COUNT(*) FROM lich_su_check_in 
                WHERE DATE(thoi_gian_vao) BETWEEN :from AND :to AND hop_le = 1";
        return (int)$this->db->query($sql, [':from' => $fromDate, ':to' => $toDate])->fetchColumn();
    }
}
