<?php
/**
 * =========================================================================
 * GÓI BOUNDARY: Giao diện Thống Kê & Báo Cáo Doanh Thu
 * File: boundary/ThongKeUI.php
 * Chức năng: Chọn khoảng thời gian, thống kê doanh thu & hoạt động, xuất Excel
 * Nguồn: Báo cáo nhóm (Mục 11)
 * =========================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controller/TaiKhoanController.php';
require_once __DIR__ . '/../controller/ThongKeController.php';
require_once __DIR__ . '/../utils/Formatter.php';
require_once __DIR__ . '/_nav.php';

// Chỉ quản lý mới được quyền xem thống kê doanh thu
TaiKhoanController::requireRole('QUAN_LY');

$controller = new ThongKeController();

$fromDate = $_GET['from_date'] ?? date('Y-m-01');
$toDate = $_GET['to_date'] ?? date('Y-m-d');
$action = $_GET['action'] ?? '';
$activeTab = $_GET['tab'] ?? 'doanh_thu';
if (!in_array($activeTab, ['doanh_thu', 'hoi_vien'], true)) {
    $activeTab = 'doanh_thu';
}

// Xử lý xuất file Excel riêng cho từng mục
if ($action === 'export_doanh_thu' || $action === 'export_excel') {
    $controller->xuatBaoCaoDoanhThuExcel($fromDate, $toDate);
    exit;
} elseif ($action === 'export_hoi_vien') {
    $controller->xuatBaoCaoHoiVienExcel($fromDate, $toDate);
    exit;
}

$thongKe = $controller->layDuLieuThongKe($fromDate, $toDate);

renderNavHeader("Thống Kê Doanh Thu & Hội Viên");
?>

<div class="space-y-6">

    <!-- Top Action Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-extrabold text-slate-800 flex items-center gap-2">
                <i data-lucide="bar-chart-3" class="w-6 h-6 text-sky-600"></i>
                <span>Thống Kê Doanh Thu & Hội Viên</span>
            </h1>
            <p class="text-xs text-slate-500">Báo cáo doanh thu kinh doanh, tình hình hội viên và xuất Excel cho từng mục</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="<?= url('boundary/ThongKeUI.php?action=export_doanh_thu&from_date=' . urlencode($fromDate) . '&to_date=' . urlencode($toDate)) ?>" class="py-2.5 px-3.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl transition shadow-sm flex items-center gap-2">
                <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                <span>Xuất Excel Doanh Thu</span>
            </a>
            <a href="<?= url('boundary/ThongKeUI.php?action=export_hoi_vien&from_date=' . urlencode($fromDate) . '&to_date=' . urlencode($toDate)) ?>" class="py-2.5 px-3.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-xl transition shadow-sm flex items-center gap-2">
                <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                <span>Xuất Excel Hội Viên</span>
            </a>
        </div>
    </div>

    <!-- Date Range Selector Bar -->
    <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm">
        <form action="ThongKeUI.php" method="GET" class="flex flex-wrap items-center justify-between gap-3 text-xs">
            <input type="hidden" name="tab" id="input-active-tab" value="<?= htmlspecialchars($activeTab) ?>">
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2">
                    <span class="text-slate-600 font-semibold">Từ ngày:</span>
                    <input type="date" name="from_date" value="<?= htmlspecialchars($fromDate) ?>" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:outline-none focus:border-sky-500 focus:bg-white">
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-slate-600 font-semibold">Đến ngày:</span>
                    <input type="date" name="to_date" value="<?= htmlspecialchars($toDate) ?>" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:outline-none focus:border-sky-500 focus:bg-white">
                </div>
                <button type="submit" class="py-1.5 px-4 bg-sky-600 hover:bg-sky-700 text-white font-bold rounded-xl transition shadow-sm flex items-center gap-1.5">
                    <i data-lucide="filter" class="w-3.5 h-3.5"></i>
                    <span>Áp Dụng</span>
                </button>
            </div>

            <!-- Nút chọn nhanh khoảng thời gian -->
            <div class="flex items-center gap-1.5 text-[11px]">
                <a href="<?= url('boundary/ThongKeUI.php?tab=' . urlencode($activeTab) . '&from_date=' . date('Y-m-d') . '&to_date=' . date('Y-m-d')) ?>" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium transition">Hôm nay</a>
                <a href="<?= url('boundary/ThongKeUI.php?tab=' . urlencode($activeTab) . '&from_date=' . date('Y-m-01') . '&to_date=' . date('Y-m-d')) ?>" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium transition">Tháng này</a>
                <a href="<?= url('boundary/ThongKeUI.php?tab=' . urlencode($activeTab) . '&from_date=' . date('Y-01-01') . '&to_date=' . date('Y-m-d')) ?>" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium transition">Cả năm</a>
            </div>
        </form>
    </div>

    <!-- Tab Switcher: Thống Kê Doanh Thu vs Thống Kê Hội Viên -->
    <div class="flex items-center gap-2 bg-white border border-slate-200 p-1.5 rounded-2xl w-fit shadow-xs text-xs font-bold">
        <button type="button" onclick="switchStatsTab('doanh_thu')" id="tab-btn-doanh_thu"
                class="px-4 py-2 rounded-xl transition flex items-center gap-2 <?= $activeTab === 'doanh_thu' ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' ?>">
            <i data-lucide="circle-dollar-sign" class="w-4 h-4"></i>
            <span>1. Thống Kê Doanh Thu</span>
        </button>
        <button type="button" onclick="switchStatsTab('hoi_vien')" id="tab-btn-hoi_vien"
                class="px-4 py-2 rounded-xl transition flex items-center gap-2 <?= $activeTab === 'hoi_vien' ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' ?>">
            <i data-lucide="users" class="w-4 h-4"></i>
            <span>2. Thống Kê Hội Viên</span>
        </button>
    </div>

    <!-- ==================== MỤC 1: THỐNG KÊ DOANH THU ==================== -->
    <div id="section-doanh_thu" class="space-y-6 <?= $activeTab === 'doanh_thu' ? '' : 'hidden' ?>">

        <!-- KPI Doanh Thu -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm relative overflow-hidden flex flex-col justify-between">
                <div class="flex items-center justify-between mb-4">
                    <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Tổng Doanh Thu</span>
                    <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center border border-emerald-100">
                        <i data-lucide="circle-dollar-sign" class="w-5 h-5"></i>
                    </div>
                </div>
                <div>
                    <div class="text-2xl sm:text-3xl font-extrabold text-emerald-600 font-mono tracking-tight">
                        <?= Formatter::currency($thongKe['tong_doanh_thu']) ?>
                    </div>
                    <div class="text-[11px] text-slate-400 mt-1">Từ các hóa đơn đã thanh toán thành công</div>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm relative overflow-hidden flex flex-col justify-between">
                <div class="flex items-center justify-between mb-4">
                    <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Hóa Đơn Đã Thu</span>
                    <div class="w-10 h-10 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center border border-sky-100">
                        <i data-lucide="receipt" class="w-5 h-5"></i>
                    </div>
                </div>
                <div>
                    <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 font-mono tracking-tight">
                        <?= number_format($thongKe['tong_hoa_don_thanh_toan']) ?> <span class="text-sm font-normal text-slate-500">hóa đơn</span>
                    </div>
                    <div class="text-[11px] text-slate-400 mt-1">Trong khoảng thời gian đã chọn</div>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm relative overflow-hidden flex flex-col justify-between">
                <div class="flex items-center justify-between mb-4">
                    <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Bình Quân / Hóa Đơn</span>
                    <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center border border-indigo-100">
                        <i data-lucide="trending-up" class="w-5 h-5"></i>
                    </div>
                </div>
                <div>
                    <?php $avgOrder = $thongKe['tong_hoa_don_thanh_toan'] > 0 ? ($thongKe['tong_doanh_thu'] / $thongKe['tong_hoa_don_thanh_toan']) : 0; ?>
                    <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 font-mono tracking-tight">
                        <?= Formatter::currency($avgOrder) ?>
                    </div>
                    <div class="text-[11px] text-slate-400 mt-1">Giá trị trung bình mỗi giao dịch</div>
                </div>
            </div>
        </div>

        <!-- Bảng Doanh Thu Theo Gói & Kênh Thu Tiền -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <i data-lucide="package" class="w-4 h-4 text-sky-600"></i>
                        <span>Cơ Cấu Doanh Thu Theo Gói Tập</span>
                    </h2>
                    <a href="<?= url('boundary/ThongKeUI.php?action=export_doanh_thu&from_date=' . urlencode($fromDate) . '&to_date=' . urlencode($toDate)) ?>" class="text-[11px] font-bold text-emerald-600 hover:text-emerald-700 flex items-center gap-1">
                        <i data-lucide="download" class="w-3.5 h-3.5"></i>
                        <span>Xuất Excel mục Doanh Thu</span>
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px] tracking-wider">
                            <tr>
                                <th class="py-3 px-3">Mã Gói</th>
                                <th class="py-3 px-3">Tên Gói Tập</th>
                                <th class="py-3 px-3 text-center">Thời Hạn</th>
                                <th class="py-3 px-3 text-center">Số Lượt Bán</th>
                                <th class="py-3 px-3 text-right">Tổng Tiền</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($thongKe['doanh_thu_theo_goi'] as $g): ?>
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="py-3 px-3 font-mono font-bold text-sky-600"><?= htmlspecialchars($g['ma_goi']) ?></td>
                                    <td class="py-3 px-3 font-semibold text-slate-800"><?= htmlspecialchars($g['ten_goi']) ?></td>
                                    <td class="py-3 px-3 text-center text-slate-500"><?= $g['thoi_han'] ?> Tháng</td>
                                    <td class="py-3 px-3 text-center font-bold text-slate-700"><?= number_format($g['so_luot_mua']) ?></td>
                                    <td class="py-3 px-3 text-right font-mono font-bold text-emerald-600">
                                        <?= Formatter::currency($g['tong_tien_goi']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="lg:col-span-1 bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-4">
                <h2 class="text-sm font-bold text-slate-800 flex items-center justify-between border-b border-slate-100 pb-3">
                    <span class="flex items-center gap-2">
                        <i data-lucide="wallet" class="w-4 h-4 text-emerald-600"></i>
                        <span>Kênh Thu Tiền</span>
                    </span>
                </h2>

                <div class="space-y-3 pt-2">
                    <?php if (empty($thongKe['doanh_thu_theo_phuong_thuc'])): ?>
                        <p class="text-xs text-slate-400 py-6 text-center">Chưa có giao dịch phát sinh trong kỳ.</p>
                    <?php else: ?>
                        <?php foreach ($thongKe['doanh_thu_theo_phuong_thuc'] as $pt): ?>
                            <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-200 space-y-1">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-bold text-slate-800"><?= Formatter::paymentMethod($pt['phuong_thuc']) ?></span>
                                    <span class="text-[10px] text-slate-500"><?= $pt['so_giao_dich'] ?> GD</span>
                                </div>
                                <div class="text-base font-extrabold text-emerald-600 font-mono">
                                    <?= Formatter::currency($pt['tong_tien']) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Danh sách hóa đơn đã thu trong kỳ -->
        <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-4">
            <h2 class="text-sm font-bold text-slate-800 flex items-center justify-between border-b border-slate-100 pb-3">
                <span class="flex items-center gap-2">
                    <i data-lucide="file-check-2" class="w-4 h-4 text-emerald-600"></i>
                    <span>Danh Sách Hóa Đơn Đã Thanh Toán Trong Kỳ</span>
                </span>
                <span class="text-[11px] text-slate-400"><?= count($thongKe['danh_sach_hoa_don']) ?> hóa đơn</span>
            </h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px] tracking-wider">
                        <tr>
                            <th class="py-3 px-3">Mã HĐ</th>
                            <th class="py-3 px-3">Ngày Tạo</th>
                            <th class="py-3 px-3">Hội Viên</th>
                            <th class="py-3 px-3">Nhân Viên Lập</th>
                            <th class="py-3 px-3">Phương Thức</th>
                            <th class="py-3 px-3 text-right">Tổng Tiền</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($thongKe['danh_sach_hoa_don'])): ?>
                            <tr>
                                <td colspan="6" class="text-center py-6 text-slate-400">Chưa có hóa đơn thanh toán trong kỳ.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($thongKe['danh_sach_hoa_don'] as $hd): ?>
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="py-2.5 px-3 font-mono font-bold text-sky-600"><?= htmlspecialchars($hd['ma_hd']) ?></td>
                                    <td class="py-2.5 px-3 text-slate-600"><?= Formatter::dateTime($hd['ngay_tao']) ?></td>
                                    <td class="py-2.5 px-3 font-semibold text-slate-800"><?= htmlspecialchars($hd['ten_hoi_vien']) ?></td>
                                    <td class="py-2.5 px-3 text-slate-500"><?= htmlspecialchars($hd['ten_nhan_vien']) ?></td>
                                    <td class="py-2.5 px-3 text-slate-600"><?= !empty($hd['phuong_thuc']) ? Formatter::paymentMethod($hd['phuong_thuc']) : '—' ?></td>
                                    <td class="py-2.5 px-3 text-right font-mono font-bold text-emerald-600"><?= Formatter::currency($hd['tong_tien']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- ==================== MỤC 2: THỐNG KÊ HỘI VIÊN ==================== -->
    <div id="section-hoi_vien" class="space-y-6 <?= $activeTab === 'hoi_vien' ? '' : 'hidden' ?>">

        <!-- KPI Hội Viên -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-sm flex flex-col justify-between">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Tổng Hội Viên</span>
                    <div class="w-9 h-9 rounded-2xl bg-slate-100 text-slate-700 flex items-center justify-center">
                        <i data-lucide="users" class="w-4 h-4"></i>
                    </div>
                </div>
                <div class="text-2xl font-extrabold text-slate-900 font-mono">
                    <?= number_format($thongKe['tong_hoi_vien']) ?> <span class="text-xs font-normal text-slate-500">người</span>
                </div>
                <div class="text-[11px] text-slate-400 mt-1">Tổng số học viên toàn hệ thống</div>
            </div>

            <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-sm flex flex-col justify-between">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Hội Viên Mới</span>
                    <div class="w-9 h-9 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center border border-sky-100">
                        <i data-lucide="user-plus" class="w-4 h-4"></i>
                    </div>
                </div>
                <div class="text-2xl font-extrabold text-sky-600 font-mono">
                    <?= number_format($thongKe['tong_hoi_vien_moi']) ?> <span class="text-xs font-normal text-slate-500">người</span>
                </div>
                <div class="text-[11px] text-slate-400 mt-1">Tham gia trong kỳ đã chọn</div>
            </div>

            <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-sm flex flex-col justify-between">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Đang Còn Hạn</span>
                    <div class="w-9 h-9 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center border border-emerald-100">
                        <i data-lucide="shield-check" class="w-4 h-4"></i>
                    </div>
                </div>
                <div class="text-2xl font-extrabold text-emerald-600 font-mono">
                    <?= number_format($thongKe['hoi_vien_con_han']) ?> <span class="text-xs font-normal text-slate-500">người</span>
                </div>
                <div class="text-[11px] text-slate-400 mt-1">Hết hạn / Chưa ĐK: <strong class="text-rose-600"><?= number_format($thongKe['hoi_vien_het_han']) ?></strong></div>
            </div>

            <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-sm flex flex-col justify-between">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Lượt Check-In</span>
                    <div class="w-9 h-9 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center border border-indigo-100">
                        <i data-lucide="scan" class="w-4 h-4"></i>
                    </div>
                </div>
                <div class="text-2xl font-extrabold text-indigo-600 font-mono">
                    <?= number_format($thongKe['tong_check_in']) ?> <span class="text-xs font-normal text-slate-500">lượt</span>
                </div>
                <div class="text-[11px] text-slate-400 mt-1">Lượt tập luyện hợp lệ trong kỳ</div>
            </div>
        </div>

        <!-- Phân bố hội viên theo gói tập & Danh sách hội viên mới -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-1 bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-4">
                <h2 class="text-sm font-bold text-slate-800 flex items-center justify-between border-b border-slate-100 pb-3">
                    <span class="flex items-center gap-2">
                        <i data-lucide="pie-chart" class="w-4 h-4 text-indigo-600"></i>
                        <span>Đăng Ký Theo Gói (Trong Kỳ)</span>
                    </span>
                </h2>
                <div class="space-y-2.5">
                    <?php foreach ($thongKe['hoi_vien_theo_goi'] as $hg): ?>
                        <div class="p-3 bg-slate-50 rounded-2xl border border-slate-200 flex items-center justify-between text-xs">
                            <div>
                                <div class="font-bold text-slate-800"><?= htmlspecialchars($hg['ten_goi']) ?></div>
                                <div class="text-[10px] text-slate-500"><?= $hg['thoi_han'] ?> tháng • <?= (int)$hg['so_phieu_dk'] ?> phiếu ĐK</div>
                            </div>
                            <span class="px-2.5 py-1 rounded-xl bg-indigo-50 text-indigo-700 font-extrabold border border-indigo-200">
                                <?= number_format($hg['so_hoi_vien']) ?> HV
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="lg:col-span-2 bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <i data-lucide="user-check" class="w-4 h-4 text-sky-600"></i>
                        <span>Tình Trạng Hội Viên Hiện Tại (<?= count($thongKe['danh_sach_hoi_vien']) ?> HV)</span>
                    </h2>
                    <a href="<?= url('boundary/ThongKeUI.php?action=export_hoi_vien&from_date=' . urlencode($fromDate) . '&to_date=' . urlencode($toDate)) ?>" class="text-[11px] font-bold text-indigo-600 hover:text-indigo-700 flex items-center gap-1">
                        <i data-lucide="download" class="w-3.5 h-3.5"></i>
                        <span>Xuất Excel mục Hội Viên</span>
                    </a>
                </div>
                <div class="overflow-x-auto max-h-96 overflow-y-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px] tracking-wider sticky top-0">
                            <tr>
                                <th class="py-3 px-3">Mã HV</th>
                                <th class="py-3 px-3">Họ Tên</th>
                                <th class="py-3 px-3">Ngày Tham Gia</th>
                                <th class="py-3 px-3">Gói Tập</th>
                                <th class="py-3 px-3">Trạng Thái</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($thongKe['danh_sach_hoi_vien'] as $hv):
                                $soNgay = (int)($hv['so_ngay_con_lai'] ?? -999);
                                $conHan = ($soNgay >= 0 && ($hv['trang_thai_thanh_toan'] ?? '') === 'DA_THANH_TOAN');
                            ?>
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="py-2.5 px-3 font-mono font-bold text-sky-600"><?= htmlspecialchars($hv['ma_hv']) ?></td>
                                    <td class="py-2.5 px-3 font-semibold text-slate-800">
                                        <?= htmlspecialchars($hv['ho_ten']) ?>
                                        <div class="text-[10px] text-slate-400 font-normal"><?= htmlspecialchars($hv['so_dien_thoai']) ?></div>
                                    </td>
                                    <td class="py-2.5 px-3 text-slate-600"><?= Formatter::date($hv['ngay_tham_gia']) ?></td>
                                    <td class="py-2.5 px-3 text-slate-700"><?= htmlspecialchars($hv['ten_goi'] ?? 'Chưa đăng ký') ?></td>
                                    <td class="py-2.5 px-3">
                                        <?php if ($conHan): ?>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Còn <?= $soNgay ?> ngày</span>
                                        <?php else: ?>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Hết hạn / Chưa ĐK</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

</div>

<script>
function switchStatsTab(tab) {
    const tabs = ['doanh_thu', 'hoi_vien'];
    tabs.forEach(t => {
        const sec = document.getElementById('section-' + t);
        const btn = document.getElementById('tab-btn-' + t);
        if (!sec || !btn) return;
        if (t === tab) {
            sec.classList.remove('hidden');
            btn.classList.add('bg-sky-600', 'text-white', 'shadow-sm');
            btn.classList.remove('text-slate-600', 'hover:bg-slate-100');
        } else {
            sec.classList.add('hidden');
            btn.classList.remove('bg-sky-600', 'text-white', 'shadow-sm');
            btn.classList.add('text-slate-600', 'hover:bg-slate-100');
        }
    });
    const hiddenInput = document.getElementById('input-active-tab');
    if (hiddenInput) hiddenInput.value = tab;
}
</script>

<?php renderNavFooter(); ?>
