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

// Xử lý xuất file Excel nếu người dùng bấm nút Xuất Báo Cáo
if ($action === 'export_excel') {
    $controller->xuatBaoCaoExcel($fromDate, $toDate);
    exit;
}

$thongKe = $controller->layDuLieuThongKe($fromDate, $toDate);

renderNavHeader("Thống Kê Doanh Thu & Hoạt Động");
?>

<div class="space-y-6">

    <!-- Top Action Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-extrabold text-slate-800 flex items-center gap-2">
                <i data-lucide="bar-chart-3" class="w-6 h-6 text-sky-600"></i>
                <span>Thống Kê Doanh Thu & Hoạt Động Phòng Gym</span>
            </h1>
            <p class="text-xs text-slate-500">Báo cáo kinh doanh, số lượng hội viên mới và tần suất tập luyện</p>
        </div>

        <a href="<?= url('boundary/ThongKeUI.php?action=export_excel&from_date=' . urlencode($fromDate) . '&to_date=' . urlencode($toDate)) ?>" class="py-2.5 px-4 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl transition shadow-sm flex items-center gap-2 shrink-0">
            <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
            <span>Xuất Báo Cáo Excel</span>
        </a>
    </div>

    <!-- Date Range Selector Bar -->
    <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm">
        <form action="ThongKeUI.php" method="GET" class="flex flex-wrap items-center justify-between gap-3 text-xs">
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
                <a href="<?= url('boundary/ThongKeUI.php?from_date=' . date('Y-m-d') . '&to_date=' . date('Y-m-d')) ?>" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium transition">Hôm nay</a>
                <a href="<?= url('boundary/ThongKeUI.php?from_date=' . date('Y-m-01') . '&to_date=' . date('Y-m-d')) ?>" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium transition">Tháng này</a>
                <a href="<?= url('boundary/ThongKeUI.php?from_date=' . date('Y-01-01') . '&to_date=' . date('Y-m-d')) ?>" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium transition">Cả năm</a>
            </div>
        </form>
    </div>

    <!-- 3 Big KPI Stat Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        
        <!-- Doanh Thu -->
        <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm relative overflow-hidden flex flex-col justify-between">
            <div class="absolute -right-4 -bottom-4 w-28 h-28 bg-emerald-500/10 rounded-full blur-2xl pointer-events-none"></div>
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

        <!-- Hội Viên Mới -->
        <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm relative overflow-hidden flex flex-col justify-between">
            <div class="absolute -right-4 -bottom-4 w-28 h-28 bg-sky-500/10 rounded-full blur-2xl pointer-events-none"></div>
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Hội Viên Mới</span>
                <div class="w-10 h-10 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center border border-sky-100">
                    <i data-lucide="user-plus" class="w-5 h-5"></i>
                </div>
            </div>
            <div>
                <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 font-mono tracking-tight">
                    <?= number_format($thongKe['tong_hoi_vien_moi']) ?> <span class="text-sm font-normal text-slate-500">người</span>
                </div>
                <div class="text-[11px] text-slate-400 mt-1">Đăng ký tham gia trong kỳ thống kê</div>
            </div>
        </div>

        <!-- Check-in Tập Luyện -->
        <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm relative overflow-hidden flex flex-col justify-between">
            <div class="absolute -right-4 -bottom-4 w-28 h-28 bg-indigo-500/10 rounded-full blur-2xl pointer-events-none"></div>
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Lượt Check-In</span>
                <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center border border-indigo-100">
                    <i data-lucide="scan" class="w-5 h-5"></i>
                </div>
            </div>
            <div>
                <div class="text-2xl sm:text-3xl font-extrabold text-slate-900 font-mono tracking-tight">
                    <?= number_format($thongKe['tong_check_in']) ?> <span class="text-sm font-normal text-slate-500">lượt</span>
                </div>
                <div class="text-[11px] text-slate-400 mt-1">Lượt tập luyện hợp lệ tại cửa ra vào</div>
            </div>
        </div>

    </div>

    <!-- Bảng 1: Doanh Thu Theo Gói Tập -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Doanh thu theo gói tập -->
        <div class="lg:col-span-2 bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-4">
            <h2 class="text-sm font-bold text-slate-800 flex items-center justify-between border-b border-slate-100 pb-3">
                <span class="flex items-center gap-2">
                    <i data-lucide="package" class="w-4 h-4 text-sky-600"></i>
                    <span>Cơ Cấu Doanh Thu Theo Gói Tập</span>
                </span>
                <span class="text-[10px] text-slate-400">Xếp hạng theo doanh số</span>
            </h2>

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

        <!-- Doanh thu theo phương thức thanh toán -->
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

</div>

<?php renderNavFooter(); ?>
