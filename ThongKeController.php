<?php
/**
 * =========================================================================
 * GÓI CONTROLLER: Lớp điều khiển Thống Kê & Báo Cáo
 * File: controller/ThongKeController.php
 * Vai trò: Thống kê doanh thu, hoạt động hội viên và xuất báo cáo Excel
 * Phụ thuộc: Model/HoaDon, Model/LichSuCheckIn, Model/GiaoDichThanhToan, Utils/ExcelExporter
 * =========================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../data/Database.php';
require_once __DIR__ . '/../model/HoaDon.php';
require_once __DIR__ . '/../model/HoiVien.php';
require_once __DIR__ . '/../model/LichSuCheckIn.php';
require_once __DIR__ . '/../model/GiaoDichThanhToan.php';
require_once __DIR__ . '/../utils/Validator.php';
require_once __DIR__ . '/../utils/ExcelExporter.php';

class ThongKeController {
    private $db;
    private $hoaDonModel;
    private $hoiVienModel;
    private $checkInModel;
    private $giaoDichModel;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->hoaDonModel = new HoaDon();
        $this->hoiVienModel = new HoiVien();
        $this->checkInModel = new LichSuCheckIn();
        $this->giaoDichModel = new GiaoDichThanhToan();
    }

    /**
     * Lấy toàn bộ số liệu thống kê doanh thu & hội viên trong khoảng thời gian
     */
    public function layDuLieuThongKe($fromDate = '', $toDate = '') {
        if (empty($fromDate)) {
            $fromDate = date('Y-m-01'); // Mặc định đầu tháng hiện tại
        }
        if (empty($toDate)) {
            $toDate = date('Y-m-d');    // Mặc định đến hôm nay
        }

        // 1. Tổng doanh thu (hóa đơn đã thanh toán)
        $sqlRevenue = "SELECT COALESCE(SUM(tong_tien), 0) FROM hoa_don 
                       WHERE DATE(ngay_tao) BETWEEN :from AND :to AND trang_thai = 'DA_THANH_TOAN'";
        $tongDoanhThu = (float)$this->db->query($sqlRevenue, [':from' => $fromDate, ':to' => $toDate])->fetchColumn();

        // Tổng số hóa đơn đã thanh toán
        $sqlCountPaid = "SELECT COUNT(*) FROM hoa_don 
                         WHERE DATE(ngay_tao) BETWEEN :from AND :to AND trang_thai = 'DA_THANH_TOAN'";
        $tongHoaDonThanhToan = (int)$this->db->query($sqlCountPaid, [':from' => $fromDate, ':to' => $toDate])->fetchColumn();

        // 2. Thống kê hội viên
        $tongHoiVien = (int)$this->db->query("SELECT COUNT(*) FROM hoi_vien")->fetchColumn();

        $sqlNewMembers = "SELECT COUNT(*) FROM hoi_vien WHERE DATE(ngay_tham_gia) BETWEEN :from AND :to";
        $tongHoiVienMoi = (int)$this->db->query($sqlNewMembers, [':from' => $fromDate, ':to' => $toDate])->fetchColumn();

        $danhSachHoiVien = $this->hoiVienModel->layDanhSach();
        $hoiVienConHan = 0;
        $hoiVienHetHan = 0;
        $danhSachHoiVienMoi = [];

        foreach ($danhSachHoiVien as $hv) {
            $soNgay = (int)($hv['so_ngay_con_lai'] ?? -999);
            $conHan = ($soNgay >= 0 && ($hv['trang_thai_thanh_toan'] ?? '') === 'DA_THANH_TOAN');
            if ($conHan) {
                $hoiVienConHan++;
            } else {
                $hoiVienHetHan++;
            }
            if (!empty($hv['ngay_tham_gia']) && $hv['ngay_tham_gia'] >= $fromDate && $hv['ngay_tham_gia'] <= $toDate) {
                $danhSachHoiVienMoi[] = $hv;
            }
        }

        // 3. Tổng số lượt check-in trong kỳ
        $tongCheckIn = $this->checkInModel->demLuotCheckIn($fromDate, $toDate);

        // 4. Doanh thu theo gói tập
        $sqlByPackage = "SELECT gt.id, gt.ma_goi, gt.ten_goi, gt.thoi_han, gt.gia_tien,
                                COUNT(ct.id) as so_luot_mua,
                                COALESCE(SUM(ct.thanh_tien), 0) as tong_tien_goi
                         FROM goi_tap gt
                         LEFT JOIN chi_tiet_hoa_don ct ON ct.goi_tap_id = gt.id
                         LEFT JOIN hoa_don hd ON hd.id = ct.hoa_don_id AND hd.trang_thai = 'DA_THANH_TOAN' AND DATE(hd.ngay_tao) BETWEEN :from AND :to
                         GROUP BY gt.id
                         ORDER BY tong_tien_goi DESC";
        $doanhThuTheoGoi = $this->db->select($sqlByPackage, [':from' => $fromDate, ':to' => $toDate]);

        // 5. Thống kê theo phương thức thanh toán
        $doanhThuTheoPhuongThuc = $this->giaoDichModel->thongKeTheoPhuongThuc($fromDate, $toDate);

        // 6. Danh sách hóa đơn đã thanh toán trong kỳ
        $danhSachHoaDon = $this->hoaDonModel->layDanhSach($fromDate, $toDate, 'DA_THANH_TOAN');

        // 7. Cơ cấu hội viên đăng ký theo gói trong kỳ
        $sqlMemberByPkg = "SELECT gt.ma_goi, gt.ten_goi, gt.thoi_han,
                                  COUNT(DISTINCT pdk.hoi_vien_id) as so_hoi_vien,
                                  COUNT(pdk.id) as so_phieu_dk
                           FROM goi_tap gt
                           LEFT JOIN phieu_dang_ky_goi_tap pdk ON pdk.goi_tap_id = gt.id AND DATE(pdk.ngay_dang_ky) BETWEEN :from AND :to
                           GROUP BY gt.id
                           ORDER BY so_hoi_vien DESC";
        $hoiVienTheoGoi = $this->db->select($sqlMemberByPkg, [':from' => $fromDate, ':to' => $toDate]);

        return [
            'from_date'                  => $fromDate,
            'to_date'                    => $toDate,
            'tong_doanh_thu'             => $tongDoanhThu,
            'tong_hoa_don_thanh_toan'    => $tongHoaDonThanhToan,
            'tong_hoi_vien'              => $tongHoiVien,
            'tong_hoi_vien_moi'          => $tongHoiVienMoi,
            'hoi_vien_con_han'           => $hoiVienConHan,
            'hoi_vien_het_han'           => $hoiVienHetHan,
            'tong_check_in'              => $tongCheckIn,
            'doanh_thu_theo_goi'         => $doanhThuTheoGoi,
            'doanh_thu_theo_phuong_thuc' => $doanhThuTheoPhuongThuc,
            'danh_sach_hoa_don'          => $danhSachHoaDon,
            'hoi_vien_theo_goi'          => $hoiVienTheoGoi,
            'danh_sach_hoi_vien_moi'     => $danhSachHoiVienMoi,
            'danh_sach_hoi_vien'         => $danhSachHoiVien
        ];
    }

    /**
     * Xuất báo cáo Excel mục Thống Kê Doanh Thu
     */
    public function xuatBaoCaoDoanhThuExcel($fromDate = '', $toDate = '') {
        $data = $this->layDuLieuThongKe($fromDate, $toDate);
        $fileName = 'Bao_Cao_Doanh_Thu_' . date('Ymd_His') . '.xls';
        ExcelExporter::exportBaoCaoDoanhThu($data, $fileName);
    }

    /**
     * Xuất báo cáo Excel mục Thống Kê Hội Viên
     */
    public function xuatBaoCaoHoiVienExcel($fromDate = '', $toDate = '') {
        $data = $this->layDuLieuThongKe($fromDate, $toDate);
        $fileName = 'Bao_Cao_Hoi_Vien_' . date('Ymd_His') . '.xls';
        ExcelExporter::exportBaoCaoHoiVien($data, $fileName);
    }

    /**
     * Xuất báo cáo Excel tổng hợp (giữ tương thích ngược)
     */
    public function xuatBaoCaoExcel($fromDate = '', $toDate = '') {
        $this->xuatBaoCaoDoanhThuExcel($fromDate, $toDate);
    }
}
