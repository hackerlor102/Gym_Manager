<?php
/**
 * =========================================================================
 * GÓI CONTROLLER: Lớp điều khiển Tài Khoản & Xác Thực
 * File: controller/TaiKhoanController.php
 * Vai trò: Xác thực đăng nhập, đăng xuất, đổi mật khẩu, kiểm tra quyền
 * Phụ thuộc: Model/TaiKhoan.php, Utils/Validator.php
 * =========================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../model/TaiKhoan.php';
require_once __DIR__ . '/../utils/Validator.php';

class TaiKhoanController {
    private $taiKhoanModel;

    public function __construct() {
        $this->taiKhoanModel = new TaiKhoan();
    }

    /**
     * Xử lý đăng nhập hệ thống
     */
    public function dangNhap($username, $password) {
        $username = Validator::clean($username);
        $password = trim((string)$password);

        if (!Validator::required($username) || !Validator::required($password)) {
            throw new Exception("Vui lòng điền đầy đủ tên đăng nhập và mật khẩu!");
        }

        $user = $this->taiKhoanModel->xacThuc($username, $password);

        // Lưu thông tin vào Session
        $_SESSION['user_id']       = $user['id'];
        $_SESSION['user_role']     = $user['vai_tro'];     // 'QUAN_LY' hoặc 'NHAN_VIEN'
        $_SESSION['user_name']     = $user['ho_ten'] ?? $user['ten_dang_nhap'];
        $_SESSION['username']      = $user['ten_dang_nhap'];
        $_SESSION['nhan_vien_id']  = $user['nhan_vien_id'] ?? null;
        $_SESSION['ma_nv']         = $user['ma_nv'] ?? '';

        setFlash("Đăng nhập thành công! Xin chào " . $_SESSION['user_name'], "success");
        return $user;
    }

    /**
     * Xử lý đăng xuất
     */
    public function dangXuat() {
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
    }

    /**
     * Xử lý đổi mật khẩu
     */
    public function doiMatKhau($taiKhoanId, $matKhauCu, $matKhauMoi, $xacNhanMatKhau) {
        if (!Validator::required($matKhauCu) || !Validator::required($matKhauMoi)) {
            throw new Exception("Vui lòng nhập đầy đủ các trường mật khẩu!");
        }

        if (!Validator::isMatch($matKhauMoi, $xacNhanMatKhau)) {
            throw new Exception("Mật khẩu mới và mật khẩu xác nhận không trùng khớp!");
        }

        if (!Validator::minLength($matKhauMoi, 6)) {
            throw new Exception("Mật khẩu mới phải có ít nhất 6 ký tự!");
        }

        $this->taiKhoanModel->doiMatKhau($taiKhoanId, $matKhauCu, $matKhauMoi);
        setFlash("Đổi mật khẩu thành công!", "success");
        return true;
    }

    /**
     * Middleware: Kiểm tra đã đăng nhập chưa
     */
    public static function requireLogin() {
        if (empty($_SESSION['user_id'])) {
            header("Location: " . url('boundary/DangNhapUI.php'));
            exit;
        }
    }

    /**
     * Middleware: Yêu cầu vai trò cụ thể (ví dụ: chỉ QUAN_LY)
     */
    public static function requireRole($allowedRoles = []) {
        self::requireLogin();
        $currentRole = $_SESSION['user_role'] ?? '';
        $allowed = (array)$allowedRoles;

        if (!in_array($currentRole, $allowed)) {
            setFlash("Bạn không có quyền truy cập vào chức năng này!", "danger");
            if ($currentRole === 'NHAN_VIEN') {
                header("Location: " . url('boundary/CheckInUI.php'));
            } else {
                header("Location: " . url('boundary/ThongKeUI.php'));
            }
            exit;
        }
    }

    /**
     * Lấy thông tin người dùng đang đăng nhập
     */
    public static function getCurrentUser() {
        if (empty($_SESSION['user_id'])) return null;
        return [
            'id'           => $_SESSION['user_id'],
            'vai_tro'      => $_SESSION['user_role'] ?? 'NHAN_VIEN',
            'ho_ten'       => $_SESSION['user_name'] ?? 'Người dùng',
            'username'     => $_SESSION['username'] ?? '',
            'nhan_vien_id' => $_SESSION['nhan_vien_id'] ?? null,
            'ma_nv'        => $_SESSION['ma_nv'] ?? ''
        ];
    }
}
