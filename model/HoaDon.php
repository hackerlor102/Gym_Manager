<?php
/**
 * =========================================================================
 * GÓI MODEL: Lớp thực thể Hóa Đơn
 * File: model/HoaDon.php
 * Vai trò: Quản lý thông tin hóa đơn thanh toán tiền gói tập và dịch vụ
 * Phụ thuộc: Data/Database.php
 * =========================================================================
 */

require_once __DIR__ . '/../data/Database.php';

class HoaDon {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Tạo hóa đơn mới
     */
    public function taoMoi($data) {
        return $this->db->insert('hoa_don', [
            'ma_hd'            => $data['ma_hd'],
            'phieu_dang_ky_id' => $data['phieu_dang_ky_id'] ?? null,
            'hoi_vien_id'      => $data['hoi_vien_id'],
            'nhan_vien_id'     => $data['nhan_vien_id'],
            'ngay_tao'         => $data['ngay_tao'] ?? date('Y-m-d H:i:s'),
            'tong_tien'        => $data['tong_tien'] ?? 0,
            'trang_thai'       => $data['trang_thai'] ?? 'CHUA_THANH_TOAN',
            'ghi_chu'          => $data['ghi_chu'] ?? null
        ]);
    }

    /**
     * Lấy danh sách hóa đơn kèm thông tin liên quan
     */
    public function layDanhSach($fromDate = '', $toDate = '', $trangThai = '', $keyword = '') {
        $params = [];
        $where = "1=1";

        if (!empty($fromDate)) {
            $where .= " AND DATE(hd.ngay_tao) >= :from";
            $params[':from'] = $fromDate;
        }

        if (!empty($toDate)) {
            $where .= " AND DATE(hd.ngay_tao) <= :to";
            $params[':to'] = $toDate;
        }

        if (!empty($trangThai)) {
            $where .= " AND hd.trang_thai = :st";
            $params[':st'] = $trangThai;
        }

        if (!empty($keyword)) {
            $where .= " AND (hd.ma_hd LIKE :kw1 OR hv.ho_ten LIKE :kw2 OR hv.ma_hv LIKE :kw3 OR hv.so_dien_thoai LIKE :kw4)";
            $kw = "%{$keyword}%";
            $params[':kw1'] = $kw;
            $params[':kw2'] = $kw;
            $params[':kw3'] = $kw;
            $params[':kw4'] = $kw;
        }

        $sql = "SELECT hd.*, hv.ho_ten as ten_hoi_vien, hv.ma_hv, hv.so_dien_thoai,
                       nv.ho_ten as ten_nhan_vien, gd.phuong_thuc, gd.ngay_thanh_toan
                FROM hoa_don hd
                JOIN hoi_vien hv ON hd.hoi_vien_id = hv.id
                JOIN nhan_vien nv ON hd.nhan_vien_id = nv.id
                LEFT JOIN giao_dich_thanh_toan gd ON gd.hoa_don_id = hd.id
                WHERE {$where}
                ORDER BY hd.id DESC";

        return $this->db->select($sql, $params);
    }

    /**
     * Lấy chi tiết một hóa đơn theo ID
     */
    public function layTheoId($id) {
        $sql = "SELECT hd.*, hv.ho_ten as ten_hoi_vien, hv.ma_hv, hv.so_dien_thoai, hv.email as email_hv, hv.dia_chi as dia_chi_hv,
                       nv.ho_ten as ten_nhan_vien, nv.ma_nv,
                       gd.phuong_thuc, gd.ngay_thanh_toan, gd.ma_gd
                FROM hoa_don hd
                JOIN hoi_vien hv ON hd.hoi_vien_id = hv.id
                JOIN nhan_vien nv ON hd.nhan_vien_id = nv.id
                LEFT JOIN giao_dich_thanh_toan gd ON gd.hoa_don_id = hd.id
                WHERE hd.id = :id LIMIT 1";
        return $this->db->selectOne($sql, [':id' => $id]);
    }

    /**
     * Lấy danh sách hóa đơn chưa thanh toán (để chọn khi vào trang Thanh toán)
     */
    public function layDanhSachChuaThanhToan() {
        $sql = "SELECT hd.*, hv.ho_ten as ten_hoi_vien, hv.ma_hv, hv.so_dien_thoai, nv.ho_ten as ten_nhan_vien
                FROM hoa_don hd
                JOIN hoi_vien hv ON hd.hoi_vien_id = hv.id
                JOIN nhan_vien nv ON hd.nhan_vien_id = nv.id
                WHERE hd.trang_thai = 'CHUA_THANH_TOAN'
                ORDER BY hd.id DESC";
        return $this->db->select($sql);
    }

    /**
     * Cập nhật trạng thái hóa đơn
     */
    public function capNhatTrangThai($id, $trangThai) {
        return $this->db->update('hoa_don', [
            'trang_thai' => $trangThai
        ], "id = :id", [':id' => $id]);
    }

    /**
     * Cập nhật tổng tiền hóa đơn
     */
    public function capNhatTongTien($id, $tongTien) {
        return $this->db->update('hoa_don', [
            'tong_tien' => $tongTien
        ], "id = :id", [':id' => $id]);
    }
}
