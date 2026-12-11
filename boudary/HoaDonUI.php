<?php
/**
 * =========================================================================
 * GÓI BOUNDARY: Giao diện Quản Lý Hóa Đơn
 * File: boundary/HoaDonUI.php
 * Chức năng: Xem danh sách hóa đơn, lập hóa đơn, xem chi tiết và in hóa đơn
 * Nguồn: Báo cáo nhóm (Mục 9)
 * =========================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controller/TaiKhoanController.php';
require_once __DIR__ . '/../controller/HoaDonController.php';
require_once __DIR__ . '/../controller/HoiVienController.php';
require_once __DIR__ . '/../model/DichVu.php';
require_once __DIR__ . '/../utils/Formatter.php';
require_once __DIR__ . '/_nav.php';

// Chỉ nhân viên mới có quyền quản lý hóa đơn và in hóa đơn
TaiKhoanController::requireRole('NHAN_VIEN');

$hdController = new HoaDonController();
$hvController = new HoiVienController();
$dichVuModel = new DichVu();

$fromDate = $_GET['from_date'] ?? '';
$toDate = $_GET['to_date'] ?? '';
$trangThai = $_GET['trang_thai'] ?? '';
$keyword = $_GET['keyword'] ?? '';
$viewId = (int)($_GET['view_id'] ?? 0);
$action = $_POST['action'] ?? '';

// Xử lý lập hóa đơn dịch vụ mới
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'lap_hoa_don_dv') {
    try {
        $newHdId = $hdController->lapHoaDonDichVu($_POST);
        header("Location: " . url('boundary/HoaDonUI.php?view_id=' . $newHdId));
        exit;
    } catch (Exception $e) {
        setFlash($e->getMessage(), 'danger');
    }
}

$dsHoaDon = $hdController->layDanhSach($fromDate, $toDate, $trangThai, $keyword);
$dsHoiVien = $hvController->layDanhSach();
$dsDichVu = $dichVuModel->layDanhSach(true);

// Nếu có yêu cầu xem chi tiết 1 hóa đơn
$chiTietHd = null;
if ($viewId > 0) {
    try {
        $chiTietHd = $hdController->layChiTiet($viewId);
    } catch (Exception $e) {
        setFlash($e->getMessage(), 'danger');
    }
}

renderNavHeader("Quản Lý Hóa Đơn");
?>

<div class="space-y-6">

    <!-- Top Action Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-extrabold text-slate-800 flex items-center gap-2">
                <i data-lucide="receipt" class="w-6 h-6 text-sky-600"></i>
                <span>Quản Lý Hóa Đơn & Doanh Thu</span>
            </h1>
            <p class="text-xs text-slate-500">Xem danh sách hóa đơn thu phí gói tập, dịch vụ bổ trợ và in hóa đơn</p>
        </div>

        <button type="button" onclick="toggleModal('modal-lap-hd')" class="py-2.5 px-4 bg-sky-600 hover:bg-sky-700 text-white font-bold text-xs rounded-xl transition shadow-sm flex items-center gap-2 shrink-0">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Lập Hóa Đơn Dịch Vụ</span>
        </button>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm">
        <form action="HoaDonUI.php" method="GET" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3 text-xs">
            <div>
                <label class="block text-slate-600 font-semibold mb-1">Từ ngày</label>
                <input type="date" name="from_date" value="<?= htmlspecialchars($fromDate) ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:outline-none focus:border-sky-500 focus:bg-white">
            </div>
            <div>
                <label class="block text-slate-600 font-semibold mb-1">Đến ngày</label>
                <input type="date" name="to_date" value="<?= htmlspecialchars($toDate) ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:outline-none focus:border-sky-500 focus:bg-white">
            </div>
            <div>
                <label class="block text-slate-600 font-semibold mb-1">Trạng thái</label>
                <select name="trang_thai" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:outline-none focus:border-sky-500 focus:bg-white">
                    <option value="">Tất cả</option>
                    <option value="DA_THANH_TOAN" <?= $trangThai === 'DA_THANH_TOAN' ? 'selected' : '' ?>>Đã thanh toán</option>
                    <option value="CHUA_THANH_TOAN" <?= $trangThai === 'CHUA_THANH_TOAN' ? 'selected' : '' ?>>Chưa thanh toán</option>
                </select>
            </div>
            <div>
                <label class="block text-slate-600 font-semibold mb-1">Tìm kiếm</label>
                <input type="text" name="keyword" value="<?= htmlspecialchars($keyword) ?>" placeholder="Mã HĐ, tên hội viên..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:outline-none focus:border-sky-500 focus:bg-white">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full py-2 px-4 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-xl transition flex items-center justify-center gap-1.5 shadow-sm">
                    <i data-lucide="filter" class="w-4 h-4"></i>
                    <span>Lọc Danh Sách</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Data Table -->
    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px] tracking-wider">
                    <tr>
                        <th class="py-3 px-4">Mã Hóa Đơn</th>
                        <th class="py-3 px-4">Ngày Tạo</th>
                        <th class="py-3 px-4">Hội Viên</th>
                        <th class="py-3 px-4">Nhân Viên Lập</th>
                        <th class="py-3 px-4 text-right">Tổng Tiền</th>
                        <th class="py-3 px-4">Phương Thức</th>
                        <th class="py-3 px-4">Trạng Thái</th>
                        <th class="py-3 px-4 text-right">Thao Tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($dsHoaDon)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-8 text-slate-400">Không có hóa đơn nào phù hợp.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($dsHoaDon as $hd): ?>
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-4 font-mono font-bold text-sky-600"><?= htmlspecialchars($hd['ma_hd']) ?></td>
                                <td class="py-3.5 px-4 text-slate-600"><?= Formatter::dateTime($hd['ngay_tao']) ?></td>
                                <td class="py-3.5 px-4 font-bold text-slate-800">
                                    <?= htmlspecialchars($hd['ten_hoi_vien']) ?>
                                    <div class="text-[10px] text-slate-400 font-normal"><?= htmlspecialchars($hd['ma_hv']) ?> • <?= htmlspecialchars($hd['so_dien_thoai']) ?></div>
                                </td>
                                <td class="py-3.5 px-4 text-slate-600"><?= htmlspecialchars($hd['ten_nhan_vien']) ?></td>
                                <td class="py-3.5 px-4 text-right font-mono font-bold text-emerald-600">
                                    <?= Formatter::currency($hd['tong_tien']) ?>
                                </td>
                                <td class="py-3.5 px-4 text-slate-600">
                                    <?= !empty($hd['phuong_thuc']) ? Formatter::paymentMethod($hd['phuong_thuc']) : '—' ?>
                                </td>
                                <td class="py-3.5 px-4"><?= Formatter::badgePayment($hd['trang_thai']) ?></td>
                                <td class="py-3.5 px-4 text-right space-x-1.5">
                                    <a href="<?= url('boundary/HoaDonUI.php?view_id=' . $hd['id']) ?>" class="p-1.5 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-600 inline-block transition" title="Xem chi tiết & in hóa đơn">
                                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                    </a>
                                    <?php if ($hd['trang_thai'] === 'CHUA_THANH_TOAN'): ?>
                                        <a href="<?= url('boundary/ThanhToanUI.php?hoa_don_id=' . $hd['id']) ?>" class="p-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-600 inline-block transition" title="Thanh toán ngay">
                                            <i data-lucide="credit-card" class="w-3.5 h-3.5"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Modal Xem Chi Tiết & In Hóa Đơn -->
<?php if ($chiTietHd): ?>
<div id="modal-view-invoice" class="fixed inset-0 z-50 flex items-center justify-center p-4 modal-backdrop">
    <div class="bg-white border border-slate-200 rounded-3xl max-w-xl w-full p-6 sm:p-8 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
        
        <div class="flex items-center justify-between border-b border-slate-100 pb-3 no-print">
            <h3 class="font-bold text-sm text-slate-900 flex items-center gap-2">
                <i data-lucide="receipt" class="w-4 h-4 text-sky-600"></i>
                <span>Chi Tiết Hóa Đơn #<?= htmlspecialchars($chiTietHd['ma_hd']) ?></span>
            </h3>
            <div class="flex items-center gap-2">
                <button type="button" onclick="printInvoice()" class="px-3 py-1 bg-sky-600 hover:bg-sky-700 text-white rounded-lg text-xs font-bold flex items-center gap-1.5 shadow-sm">
                    <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                    <span>In Hóa Đơn</span>
                </button>
                <a href="<?= url('boundary/HoaDonUI.php') ?>" class="text-slate-400 hover:text-slate-700">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </a>
            </div>
        </div>

        <!-- Khung In Hóa Đơn (Chuẩn Print View) -->
        <div id="invoice-print-area" class="bg-white text-slate-900 p-6 rounded-2xl border border-slate-200 shadow-inner space-y-4 text-xs font-sans">
            <!-- Header Invoice -->
            <div class="border-b pb-3 flex justify-between items-start">
                <div>
                    <h2 class="text-base font-extrabold text-sky-800">GYMFIT PRO FITNESS CENTER</h2>
                    <p class="text-[10px] text-slate-500">Địa chỉ: 123 Đường Ba Tháng Hai, Phường 11, Quận 10, TP.HCM</p>
                    <p class="text-[10px] text-slate-500">Hotline: 1900 6868 • Email: hotro@gymfit.vn</p>
                </div>
                <div class="text-right">
                    <h3 class="text-sm font-bold text-slate-900">HÓA ĐƠN THU TIỀN</h3>
                    <p class="font-mono text-xs font-bold text-sky-700">#<?= htmlspecialchars($chiTietHd['ma_hd']) ?></p>
                    <p class="text-[10px] text-slate-500"><?= Formatter::dateTime($chiTietHd['ngay_tao']) ?></p>
                </div>
            </div>

            <!-- Customer & Staff Info -->
            <div class="grid grid-cols-2 gap-2 text-[11px] bg-slate-50 p-2.5 rounded-lg border border-slate-200">
                <div>
                    <span class="text-slate-500">Khách hàng:</span> <strong class="text-slate-900"><?= htmlspecialchars($chiTietHd['ten_hoi_vien']) ?></strong><br>
                    <span class="text-slate-500">Số điện thoại:</span> <?= htmlspecialchars($chiTietHd['so_dien_thoai']) ?><br>
                    <span class="text-slate-500">Mã hội viên:</span> <?= htmlspecialchars($chiTietHd['ma_hv']) ?>
                </div>
                <div class="text-right">
                    <span class="text-slate-500">Nhân viên lập:</span> <strong class="text-slate-900"><?= htmlspecialchars($chiTietHd['ten_nhan_vien']) ?></strong><br>
                    <span class="text-slate-500">Trạng thái:</span> <strong class="<?= $chiTietHd['trang_thai'] === 'DA_THANH_TOAN' ? 'text-emerald-700' : 'text-rose-700' ?>"><?= $chiTietHd['trang_thai'] === 'DA_THANH_TOAN' ? 'ĐÃ THANH TOÁN' : 'CHƯA THANH TOÁN' ?></strong><br>
                    <span class="text-slate-500">Phương thức:</span> <?= !empty($chiTietHd['phuong_thuc']) ? Formatter::paymentMethod($chiTietHd['phuong_thuc']) : 'Chưa có' ?>
                </div>
            </div>

            <!-- Items Table -->
            <table class="w-full text-left text-xs border border-slate-200">
                <thead class="bg-slate-100 border-b border-slate-200">
                    <tr>
                        <th class="py-2 px-3">Mặt Hàng / Dịch Vụ</th>
                        <th class="py-2 px-3 text-center">SL</th>
                        <th class="py-2 px-3 text-right">Đơn Giá</th>
                        <th class="py-2 px-3 text-right">Thành Tiền</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($chiTietHd['chi_tiet'] as $item): ?>
                        <tr>
                            <td class="py-2 px-3 font-medium"><?= htmlspecialchars($item['ten_muc']) ?></td>
                            <td class="py-2 px-3 text-center"><?= $item['so_luong'] ?></td>
                            <td class="py-2 px-3 text-right"><?= Formatter::currency($item['don_gia']) ?></td>
                            <td class="py-2 px-3 text-right font-bold"><?= Formatter::currency($item['thanh_tien']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="border-t border-slate-200 bg-slate-50 font-bold">
                    <tr>
                        <td colspan="3" class="py-2 px-3 text-right text-sm">TỔNG CỘNG:</td>
                        <td class="py-2 px-3 text-right text-sm text-sky-800"><?= Formatter::currency($chiTietHd['tong_tien']) ?></td>
                    </tr>
                </tfoot>
            </table>

            <div class="text-center pt-2 text-[10px] text-slate-500 italic">
                Cảm ơn quý hội viên đã tin tưởng và đồng hành cùng GYMFIT PRO!
            </div>
        </div>

    </div>
</div>
<?php endif; ?>

<!-- Modal Lập Hóa Đơn Dịch Vụ Mới -->
<div id="modal-lap-hd" class="fixed inset-0 z-50 hidden items-center justify-center p-4 modal-backdrop">
    <div class="bg-white border border-slate-200 rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4">
        
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-bold text-sm text-slate-900 flex items-center gap-2">
                <i data-lucide="plus-circle" class="w-4 h-4 text-sky-600"></i>
                <span>Lập Hóa Đơn Dịch Vụ Ngoài Gói</span>
            </h3>
            <button type="button" onclick="toggleModal('modal-lap-hd')" class="text-slate-400 hover:text-slate-700">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form action="HoaDonUI.php" method="POST" class="space-y-3 text-xs">
            <input type="hidden" name="action" value="lap_hoa_don_dv">

            <div>
                <label class="block text-slate-700 font-semibold mb-1">Hội viên thanh toán *</label>
                <select name="hoi_vien_id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:outline-none focus:border-sky-500 focus:bg-white">
                    <option value="">-- Chọn hội viên --</option>
                    <?php foreach ($dsHoiVien as $hv): ?>
                        <option value="<?= $hv['id'] ?>"><?= htmlspecialchars($hv['ma_hv']) ?> - <?= htmlspecialchars($hv['ho_ten']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-slate-700 font-semibold mb-1">Chọn dịch vụ *</label>
                <select name="dich_vu_id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:outline-none focus:border-sky-500 focus:bg-white">
                    <option value="">-- Chọn dịch vụ --</option>
                    <?php foreach ($dsDichVu as $dv): ?>
                        <option value="<?= $dv['id'] ?>"><?= htmlspecialchars($dv['ten_dich_vu']) ?> (<?= Formatter::currency($dv['don_gia']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-slate-700 font-semibold mb-1">Số lượng</label>
                <input type="number" name="so_luong" min="1" value="1" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:outline-none focus:border-sky-500 focus:bg-white">
            </div>

            <div>
                <label class="block text-slate-700 font-semibold mb-1">Ghi chú thêm</label>
                <textarea name="ghi_chu" rows="2" placeholder="Ghi chú chi tiết..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:outline-none focus:border-sky-500 focus:bg-white"></textarea>
            </div>

            <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                <button type="button" onclick="toggleModal('modal-lap-hd')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl">Hủy</button>
                <button type="submit" class="px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white font-bold rounded-xl shadow-sm">Lập Hóa Đơn</button>
            </div>
        </form>

    </div>
</div>

<?php renderNavFooter(); ?>
