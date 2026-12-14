<?php
/**
 * =========================================================================
 * GÓI UTILS: Tiện ích xuất file Excel báo cáo
 * File: utils/ExcelExporter.php
 * Vai trò: Tạo file Excel cho chức năng xuất báo cáo của ThongKeController
 * =========================================================================
 */

require_once __DIR__ . '/Formatter.php';

class ExcelExporter {
    /**
     * Xuất báo cáo doanh thu và hoạt động ra file Excel (.xls)
     * @param array $data Dữ liệu thống kê từ ThongKeController
     * @param string $filename Tên file khi tải về
     */
    public static function exportBaoCaoDoanhThu($data, $filename = 'Bao_Cao_Doanh_Thu_Gym.xls') {
        // Xóa output buffer để tránh dính header HTML trước đó
        if (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . urlencode($filename) . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');

        // Xuất BOM UTF-8 để Microsoft Excel hiển thị đúng tiếng Việt có dấu
        echo "\xEF\xBB\xBF";

        $fromDate = $data['from_date'] ?? date('Y-m-01');
        $toDate = $data['to_date'] ?? date('Y-m-d');
        $tongDoanhThu = $data['tong_doanh_thu'] ?? 0;
        $tongHoiVienMoi = $data['tong_hoi_vien_moi'] ?? 0;
        $tongLuotCheckIn = $data['tong_check_in'] ?? 0;
        $doanhThuTheoGoi = $data['doanh_thu_theo_goi'] ?? [];
        $danhSachHoaDon = $data['danh_sach_hoa_don'] ?? [];

        ?>
        <!DOCTYPE html>
        <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
        <head>
            <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
            <style>
                body { font-family: Arial, sans-serif; }
                .title { font-size: 16pt; font-weight: bold; color: #1e3a8a; text-align: center; }
                .sub-title { font-size: 11pt; font-style: italic; text-align: center; color: #475569; }
                .section-header { font-size: 12pt; font-weight: bold; background-color: #e2e8f0; color: #0f172a; }
                th { background-color: #0284c7; color: #ffffff; font-weight: bold; border: 1px solid #cbd5e1; padding: 6px; }
                td { border: 1px solid #cbd5e1; padding: 6px; }
                .text-center { text-align: center; }
                .text-right { text-align: right; }
                .kpi-box { font-weight: bold; font-size: 12pt; background-color: #f8fafc; }
            </style>
        </head>
        <body>
            <table border="0">
                <tr><td colspan="6" class="title">BÁO CÁO DOANH THU & HOẠT ĐỘNG PHÒNG GYM</td></tr>
                <tr><td colspan="6" class="sub-title">Khoảng thời gian: Từ <?= Formatter::date($fromDate) ?> đến <?= Formatter::date($toDate) ?></td></tr>
                <tr><td colspan="6"></td></tr>

                <!-- Bảng tổng quan KPI -->
                <tr><td colspan="6" class="section-header">1. TỔNG QUAN CHỈ SỐ KINH DOANH</td></tr>
                <tr>
                    <td colspan="2" class="kpi-box">Tổng Doanh Thu:</td>
                    <td colspan="4" class="kpi-box" style="color: #16a34a; font-size: 14pt;"><?= Formatter::currency($tongDoanhThu) ?></td>
                </tr>
                <tr>
                    <td colspan="2" class="kpi-box">Hội Viên Mới Đăng Ký:</td>
                    <td colspan="4" class="kpi-box"><?= number_format($tongHoiVienMoi) ?> hội viên</td>
                </tr>
                <tr>
                    <td colspan="2" class="kpi-box">Tổng Lượt Check-in Tập Luyện:</td>
                    <td colspan="4" class="kpi-box"><?= number_format($tongLuotCheckIn) ?> lượt</td>
                </tr>
                <tr><td colspan="6"></td></tr>

                <!-- Doanh thu theo gói tập -->
                <tr><td colspan="6" class="section-header">2. DOANH THU THEO GÓI TẬP</td></tr>
                <tr>
                    <th>STT</th>
                    <th>Mã Gói</th>
                    <th>Tên Gói Tập</th>
                    <th>Thời Hạn</th>
                    <th>Số Lượng Bán</th>
                    <th>Thành Tiền (VNĐ)</th>
                </tr>
                <?php 
                $stt = 1;
                foreach ($doanhThuTheoGoi as $g): 
                ?>
                <tr>
                    <td class="text-center"><?= $stt++ ?></td>
                    <td class="text-center"><?= htmlspecialchars($g['ma_goi'] ?? '') ?></td>
                    <td><?= htmlspecialchars($g['ten_goi'] ?? '') ?></td>
                    <td class="text-center"><?= htmlspecialchars($g['thoi_han'] ?? 1) ?> tháng</td>
                    <td class="text-center"><?= number_format($g['so_luot_mua'] ?? 0) ?></td>
                    <td class="text-right"><?= Formatter::currency($g['tong_tien_goi'] ?? 0) ?></td>
                </tr>
                <?php endforeach; ?>
                <tr><td colspan="6"></td></tr>

                <!-- Danh sách hóa đơn chi tiết -->
                <tr><td colspan="6" class="section-header">3. DANH SÁCH HÓA ĐƠN TRONG KỲ</td></tr>
                <tr>
                    <th>Mã HĐ</th>
                    <th>Ngày Lập</th>
                    <th>Hội Viên</th>
                    <th>Nhân Viên Lập</th>
                    <th>Số Tiền (VNĐ)</th>
                    <th>Trạng Thái</th>
                </tr>
                <?php foreach ($danhSachHoaDon as $hd): ?>
                <tr>
                    <td class="text-center"><?= htmlspecialchars($hd['ma_hd'] ?? '') ?></td>
                    <td class="text-center"><?= Formatter::dateTime($hd['ngay_tao'] ?? '') ?></td>
                    <td><?= htmlspecialchars($hd['ten_hoi_vien'] ?? '') ?></td>
                    <td><?= htmlspecialchars($hd['ten_nhan_vien'] ?? '') ?></td>
                    <td class="text-right"><?= Formatter::currency($hd['tong_tien'] ?? 0) ?></td>
                    <td class="text-center"><?= ($hd['trang_thai'] === 'DA_THANH_TOAN') ? 'Đã thanh toán' : 'Chưa thanh toán' ?></td>
                </tr>
                <?php endforeach; ?>

                <tr><td colspan="6"></td></tr>
                <tr>
                    <td colspan="4" style="text-align: right; font-style: italic;">Ngày xuất báo cáo: <?= date('d/m/Y H:i:s') ?></td>
                    <td colspan="2" style="text-align: center; font-weight: bold;">Người Lập Báo Cáo<br><br><br>(Ký & Ghi rõ họ tên)</td>
                </tr>
            </table>
        </body>
        </html>
        <?php
        exit;
    }
}
