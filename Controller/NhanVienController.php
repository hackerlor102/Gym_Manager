<?php
/**
 * =========================================================================
 * GÓI CONTROLLER: Lớp điều khiển Nhân Viên
 * File: controller/NhanVienController.php
 * Vai trò: Quản lý thông tin nhân viên và tài khoản nhân viên (dành cho Quản lý)
 * Phụ thuộc: Model/NhanVien.php, Model/TaiKhoan.php, Utils/Validator.php
 * =========================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../model/NhanVien.php';
require_once __DIR__ . '/../model/TaiKhoan.php';
require_once __DIR__ . '/../utils/Validator.php';

class NhanVienController {
    private $nhanVienModel;
    private $taiKhoanModel;

    public function __construct() {
        $this->nhanVienModel = new NhanVien();
        $this->taiKhoanModel = new TaiKhoan();
    }

    /**
     * Lấy danh sách nhân viên
     */
    public function layDanhSach($keyword = '') {
        $keyword = Validator::clean($keyword);
        return $this->nhanVienModel->layDanhSach($keyword);
    }

    /**
     * Lấy thông tin chi tiết nhân viên
     */
    public function layChiTiet($id) {
        $id = (int)$id;
        $nv = $this->nhanVienModel->layTheoId($id);
        if (!$nv) {
            throw new Exception("Không tìm thấy nhân viên yêu cầu!");
        }
        return $nv;
    }

    /**
     * Thêm mới nhân viên và tự động cấp tài khoản đăng nhập
     */
    public function themNhanVien($data) {
        $hoTen = Validator::clean($data['ho_ten'] ?? '');
        $soDienThoai = Validator::clean($data['so_dien_thoai'] ?? '');
        $email = Validator::clean($data['email'] ?? '');
        $chucVu = Validator::clean($data['chuc_vu'] ?? 'Nhân viên lễ tân');
        $gioiTinh = Validator::clean($data['gioi_tinh'] ?? 'Nam');
        $ngaySinh = Validator::clean($data['ngay_sinh'] ?? '');
        $diaChi = Validator::clean($data['dia_chi'] ?? '');
        $tenDangNhap = strtolower(Validator::clean($data['ten_dang_nhap'] ?? ''));
        $matKhau = trim((string)($data['mat_khau'] ?? '123456'));
        $vaiTro = Validator::clean($data['vai_tro'] ?? 'NHAN_VIEN');

        if (!Validator::required($hoTen)) {
            throw new Exception("Họ tên nhân viên không được để trống!");
        }

        if (!Validator::isPhone($soDienThoai)) {
            throw new Exception("Số điện thoại không hợp lệ!");
        }

        if (!Validator::required($tenDangNhap)) {
            throw new Exception("Tên đăng nhập không được để trống!");
        }

        // Tạo tài khoản trước
        $taiKhoanId = $this->taiKhoanModel->themMoi($tenDangNhap, $matKhau, $vaiTro, 'HOAT_DONG');

        // Tạo mã nhân viên
        $maNV = 'NV' . date('ym') . rand(10, 99);

        // Lưu thông tin nhân viên
        $nhanVienId = $this->nhanVienModel->themMoi([
            'ma_nv'         => $maNV,
            'ho_ten'        => $hoTen,
            'ngay_sinh'     => !empty($ngaySinh) ? $ngaySinh : null,
            'gioi_tinh'     => $gioiTinh,
            'email'         => !empty($email) ? $email : null,
            'so_dien_thoai' => $soDienThoai,
            'dia_chi'       => !empty($diaChi) ? $diaChi : null,
            'chuc_vu'       => $chucVu,
            'tai_khoan_id'  => $taiKhoanId
        ]);

        setFlash("Thêm mới nhân viên và cấp tài khoản thành công! Mã NV: {$maNV}", "success");
        return $nhanVienId;
    }

    /**
     * Cập nhật thông tin nhân viên
     */
    public function capNhatNhanVien($id, $data) {
        $id = (int)$id;
        $hoTen = Validator::clean($data['ho_ten'] ?? '');
        $soDienThoai = Validator::clean($data['so_dien_thoai'] ?? '');
        $email = Validator::clean($data['email'] ?? '');
        $chucVu = Validator::clean($data['chuc_vu'] ?? '');
        $gioiTinh = Validator::clean($data['gioi_tinh'] ?? 'Nam');
        $ngaySinh = Validator::clean($data['ngay_sinh'] ?? '');
        $diaChi = Validator::clean($data['dia_chi'] ?? '');

        if (!Validator::required($hoTen)) {
            throw new Exception("Họ tên không được để trống!");
        }

        if (!Validator::isPhone($soDienThoai)) {
            throw new Exception("Số điện thoại không hợp lệ!");
        }

        $this->nhanVienModel->capNhat($id, [
            'ho_ten'        => $hoTen,
            'ngay_sinh'     => !empty($ngaySinh) ? $ngaySinh : null,
            'gioi_tinh'     => $gioiTinh,
            'email'         => !empty($email) ? $email : null,
            'so_dien_thoai' => $soDienThoai,
            'dia_chi'       => !empty($diaChi) ? $diaChi : null,
            'chuc_vu'       => $chucVu
        ]);

        setFlash("Cập nhật thông tin nhân viên thành công!", "success");
        return true;
    }

    /**
     * Thay đổi trạng thái tài khoản nhân viên (Ngừng hoạt động / Mở khóa)
     */
    public function doiTrangThai($id, $trangThaiMoi) {
        $id = (int)$id;
        if ($trangThaiMoi === 'HOAT_DONG') {
            $this->nhanVienModel->kichHoat($id);
            setFlash("Đã mở lại hoạt động cho nhân viên!", "success");
        } else {
            $this->nhanVienModel->ngungHoatDong($id);
            setFlash("Đã khóa tạm ngưng tài khoản nhân viên!", "warning");
        }
        return true;
    }

    /**
     * Cấp quyền Quản lý hoặc Nhân viên cho tài khoản bất kỳ
     */
    public function doiVaiTro($taiKhoanId, $vaiTroMoi) {
        $taiKhoanId = (int)$taiKhoanId;
        $this->taiKhoanModel->doiVaiTro($taiKhoanId, $vaiTroMoi);
        $roleName = ($vaiTroMoi === 'QUAN_LY') ? 'QUẢN LÝ' : 'NHÂN VIÊN';
        setFlash("Đã cập nhật phân quyền thành công! Tài khoản hiện có quyền: {$roleName}.", "success");
        return true;
    }
}
