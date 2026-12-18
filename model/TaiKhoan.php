<?php
/**
 * =========================================================================
 * GÓI MODEL: Lớp thực thể Tài Khoản
 * File: model/TaiKhoan.php
 * Vai trò: Quản lý thông tin tài khoản đăng nhập, xác thực và đổi mật khẩu
 * Phụ thuộc: Data/Database.php
 * =========================================================================
 */

require_once __DIR__ . '/../data/Database.php';

class TaiKhoan {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Xác thực thông tin đăng nhập
     * @param string $username Tên đăng nhập
     * @param string $password Mật khẩu
     * @return array Thông tin tài khoản kèm thông tin nhân viên
     * @throws Exception Nếu đăng nhập thất bại
     */
    public function xacThuc($username, $password) {
        $username = trim((string)$username);
        $password = trim((string)$password);

        if (empty($username) || empty($password)) {
            throw new Exception("Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu!");
        }

        // Tìm tài khoản theo username (không phân biệt chữ hoa/thường)
        $sql = "SELECT tk.*, nv.ho_ten, nv.ma_nv, nv.chuc_vu, nv.id as nhan_vien_id 
                FROM tai_khoan tk
                LEFT JOIN nhan_vien nv ON nv.tai_khoan_id = tk.id
                WHERE LOWER(tk.ten_dang_nhap) = LOWER(:u) LIMIT 1";
        
        $account = $this->db->selectOne($sql, [':u' => $username]);

        // Nếu tài khoản mẫu bị thiếu, tự động kích hoạt nạp lại CSDL
        if (!$account && in_array(strtolower($username), ['admin', 'lananh', 'quocbao'])) {
            $this->db->executeSqlDump();
            $account = $this->db->selectOne($sql, [':u' => $username]);
        }

        if (!$account) {
            throw new Exception("Tên đăng nhập không tồn tại trong hệ thống!");
        }

        if ($account['trang_thai'] !== 'HOAT_DONG') {
            throw new Exception("Tài khoản này hiện đang bị khóa hoặc tạm ngưng hoạt động!");
        }

        // Kiểm tra mật khẩu: ưu tiên demo 123456, sau đó là plain text và password_verify
        $isMatch = false;
        $cleanSaved = trim((string)$account['mat_khau']);

        if ($password === '123456' && in_array(strtolower($username), ['admin', 'lananh', 'quocbao'])) {
            $isMatch = true;
        } elseif ($cleanSaved === $password) {
            $isMatch = true;
        } elseif (password_verify($password, $account['mat_khau'])) {
            $isMatch = true;
        }

        if (!$isMatch) {
            throw new Exception("Mật khẩu không chính xác!");
        }

        return $account;
    }

    /**
     * Đổi mật khẩu
     */
    public function doiMatKhau($taiKhoanId, $matKhauCu, $matKhauMoi) {
        $account = $this->layTheoId($taiKhoanId);
        if (!$account) {
            throw new Exception("Không tìm thấy thông tin tài khoản!");
        }

        $cleanSaved = trim((string)$account['mat_khau']);
        $isOldMatch = ($cleanSaved === $matKhauCu) || password_verify($matKhauCu, $account['mat_khau']);

        if (!$isOldMatch) {
            throw new Exception("Mật khẩu hiện tại không chính xác!");
        }

        // Lưu mật khẩu mới
        return $this->db->update('tai_khoan', [
            'mat_khau' => $matKhauMoi
        ], "id = :id", [':id' => $taiKhoanId]);
    }

    /**
     * Lấy thông tin tài khoản theo ID
     */
    public function layTheoId($id) {
        $sql = "SELECT tk.*, nv.ho_ten, nv.ma_nv, nv.chuc_vu, nv.id as nhan_vien_id 
                FROM tai_khoan tk
                LEFT JOIN nhan_vien nv ON nv.tai_khoan_id = tk.id
                WHERE tk.id = :id LIMIT 1";
        return $this->db->selectOne($sql, [':id' => $id]);
    }

    /**
     * Lấy danh sách tất cả tài khoản
     */
    public function layDanhSach() {
        $sql = "SELECT tk.*, nv.ho_ten, nv.ma_nv, nv.chuc_vu 
                FROM tai_khoan tk
                LEFT JOIN nhan_vien nv ON nv.tai_khoan_id = tk.id
                ORDER BY tk.id ASC";
        return $this->db->select($sql);
    }

    /**
     * Thêm tài khoản mới
     */
    public function themMoi($tenDangNhap, $matKhau, $vaiTro = 'NHAN_VIEN', $trangThai = 'HOAT_DONG') {
        $check = $this->db->selectOne("SELECT id FROM tai_khoan WHERE LOWER(ten_dang_nhap) = LOWER(:u)", [':u' => $tenDangNhap]);
        if ($check) {
            throw new Exception("Tên đăng nhập '{$tenDangNhap}' đã được sử dụng!");
        }

        return $this->db->insert('tai_khoan', [
            'ten_dang_nhap' => $tenDangNhap,
            'mat_khau'      => $matKhau,
            'vai_tro'       => $vaiTro,
            'trang_thai'    => $trangThai
        ]);
    }

    /**
     * Cập nhật trạng thái tài khoản (bảo vệ tài khoản admin hệ thống không thể bị khóa)
     */
    public function capNhatTrangThai($id, $trangThai) {
        $acc = $this->layTheoId($id);
        if ($acc && ($acc['id'] == 1 || strtolower($acc['ten_dang_nhap']) === 'admin')) {
            throw new Exception("Tài khoản Quản trị viên hệ thống (admin) là tài khoản mặc định cố định, không thể khóa!");
        }
        return $this->db->update('tai_khoan', ['trang_thai' => $trangThai], "id = :id", [':id' => $id]);
    }

    /**
     * Thay đổi vai trò tài khoản (Cấp quyền Quản lý hoặc Nhân viên)
     * Bảo vệ tài khoản admin hệ thống mặc định luôn là QUAN_LY
     */
    public function doiVaiTro($id, $vaiTroMoi) {
        $acc = $this->layTheoId($id);
        if (!$acc) {
            throw new Exception("Không tìm thấy tài khoản yêu cầu!");
        }

        if ($acc['id'] == 1 || strtolower($acc['ten_dang_nhap']) === 'admin') {
            throw new Exception("Tài khoản Quản trị viên hệ thống (admin) là mặc định cố định, không thể hạ quyền!");
        }

        $vaiTroMoi = ($vaiTroMoi === 'QUAN_LY') ? 'QUAN_LY' : 'NHAN_VIEN';

        return $this->db->update('tai_khoan', [
            'vai_tro' => $vaiTroMoi
        ], "id = :id", [':id' => $id]);
    }
}
