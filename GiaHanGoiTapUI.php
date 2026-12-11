<?php
/**
 * =========================================================================
 * GÓI BOUNDARY: Giao diện Đăng Ký & Gia Hạn Gói Tập (Light Theme)
 * File: boundary/GiaHanGoiTapUI.php
 * Chức năng: Giao diện gia hạn hoặc đăng ký gói tập cho hội viên
 * Nguồn: Báo cáo nhóm (Mục 6)
 * =========================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controller/TaiKhoanController.php';
require_once __DIR__ . '/../controller/DangKyGoiTapController.php';
require_once __DIR__ . '/../controller/HoiVienController.php';
require_once __DIR__ . '/../controller/GoiTapController.php';
require_once __DIR__ . '/../utils/Formatter.php';
require_once __DIR__ . '/_nav.php';

// Chỉ nhân viên mới có quyền đăng ký và gia hạn gói tập
TaiKhoanController::requireRole('NHAN_VIEN');

$dangKyController = new DangKyGoiTapController();
$hoiVienController = new HoiVienController();
$goiTapController = new GoiTapController();

$selectedHoiVienId = (int)($_GET['hoi_vien_id'] ?? 0);

// Xử lý khi bấm Xác nhận đăng ký/gia hạn
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $result = $dangKyController->xuLyDangKyHoacGiaHan($_POST);
        // Chuyển hướng sang trang Thanh Toán để thanh toán ngay
        header("Location: " . url('boundary/ThanhToanUI.php?hoa_don_id=' . $result['hoa_don_id']));
        exit;
    } catch (Exception $e) {
        setFlash($e->getMessage(), 'danger');
    }
}

$dsHoiVien = $hoiVienController->layDanhSach();
$dsGoiTap = $goiTapController->layDanhSach(true);
$dsPhieu = $dangKyController->layDanhSachPhieu(15);

renderNavHeader("Đăng Ký & Gia Hạn Gói Tập");
?>

<div class="space-y-6">

    <!-- Header Section -->
    <div>
        <h1 class="text-xl font-extrabold text-slate-900 flex items-center gap-2">
            <i data-lucide="calendar-plus" class="w-6 h-6 text-sky-600"></i>
            <span>Đăng Ký Mới & Gia Hạn Gói Tập</span>
        </h1>
        <p class="text-xs text-slate-500 font-medium">Thiết lập thời hạn tập luyện, tự động gia hạn nối tiếp ngày cũ và xuất hóa đơn thu tiền</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Left Form: Form Đăng Ký / Gia Hạn (Light Theme) -->
        <div class="lg:col-span-1 bg-white border border-slate-200 rounded-3xl p-6 shadow-xs space-y-4 h-fit">
            <h2 class="text-sm font-extrabold text-slate-900 flex items-center gap-2 border-b border-slate-100 pb-3">
                <i data-lucide="edit-3" class="w-4 h-4 text-sky-600"></i>
                <span>Thông Tin Đăng Ký / Gia Hạn</span>
            </h2>

            <form action="GiaHanGoiTapUI.php" method="POST" class="space-y-4 text-xs">
                
                <!-- Chọn Hội Viên -->
                <div>
                    <label class="block text-slate-700 font-bold mb-1.5">Chọn hội viên *</label>
                    <select name="hoi_vien_id" id="select-hoi-vien" required class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition">
                        <option value="">-- Chọn hội viên cần đăng ký --</option>
                        <?php foreach ($dsHoiVien as $hv): ?>
                            <option value="<?= $hv['id'] ?>" <?= $selectedHoiVienId === (int)$hv['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($hv['ma_hv']) ?> - <?= htmlspecialchars($hv['ho_ten']) ?> (<?= htmlspecialchars($hv['so_dien_thoai']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Loại Đăng Ký -->
                <div>
                    <label class="block text-slate-700 font-bold mb-1.5">Loại hình đăng ký</label>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer hover:bg-slate-100 transition">
                            <input type="radio" name="loai_dang_ky" value="DANG_KY_MOI" checked class="text-sky-600 focus:ring-0">
                            <span class="text-slate-800 font-bold text-xs">Đăng ký mới</span>
                        </label>
                        <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer hover:bg-slate-100 transition">
                            <input type="radio" name="loai_dang_ky" value="GIA_HAN" <?= $selectedHoiVienId > 0 ? 'checked' : '' ?> class="text-sky-600 focus:ring-0">
                            <span class="text-slate-800 font-bold text-xs">Gia hạn gói</span>
                        </label>
                    </div>
                    <p class="text-[10px] text-slate-400 mt-1 font-medium">Gia hạn sẽ tự động cộng dồn ngày bắt đầu nối tiếp hạn cũ còn lại.</p>
                </div>

                <!-- Chọn Gói Tập -->
                <div>
                    <label class="block text-slate-700 font-bold mb-1.5">Chọn gói tập *</label>
                    <select name="goi_tap_id" required class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition font-medium">
                        <option value="">-- Chọn gói tập phù hợp --</option>
                        <?php foreach ($dsGoiTap as $gt): ?>
                            <option value="<?= $gt['id'] ?>">
                                <?= htmlspecialchars($gt['ten_goi']) ?> (<?= $gt['thoi_han'] ?> tháng) - <?= Formatter::currency($gt['gia_tien']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Ghi Chú -->
                <div>
                    <label class="block text-slate-700 font-bold mb-1.5">Ghi chú thêm</label>
                    <textarea name="ghi_chu" rows="2" placeholder="Ghi chú khuyến mãi hoặc yêu cầu đặc biệt..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition"></textarea>
                </div>

                <button type="submit" class="w-full py-2.5 px-4 bg-sky-600 hover:bg-sky-500 text-white font-bold text-xs rounded-xl transition shadow-md shadow-sky-600/20 flex items-center justify-center gap-2">
                    <i data-lucide="check-circle" class="w-4 h-4"></i>
                    <span>Tạo Phiếu & Chuyển Sang Thanh Toán</span>
                </button>
            </form>
        </div>

        <!-- Right: Bảng Phiếu Đăng Ký Gần Đây (Light Theme) -->
        <div class="lg:col-span-2 bg-white border border-slate-200 rounded-3xl p-6 shadow-xs space-y-4">
            <h2 class="text-sm font-extrabold text-slate-900 flex items-center justify-between border-b border-slate-100 pb-3">
                <span class="flex items-center gap-2">
                    <i data-lucide="history" class="w-4 h-4 text-sky-600"></i>
                    <span>Lịch Sử Phiếu Đăng Ký / Gia Hạn Mới Nhất</span>
                </span>
                <span class="text-[11px] text-slate-400 font-medium">Ghi nhận tự động</span>
            </h2>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px] tracking-wider">
                        <tr>
                            <th class="py-3 px-3">Mã Phiếu</th>
                            <th class="py-3 px-3">Hội Viên</th>
                            <th class="py-3 px-3">Gói Tập</th>
                            <th class="py-3 px-3">Thời Gian Hiệu Lực</th>
                            <th class="py-3 px-3">Loại</th>
                            <th class="py-3 px-3">Thanh Toán</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($dsPhieu)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-8 text-slate-400">Chưa có phiếu đăng ký nào.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($dsPhieu as $p): ?>
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="py-3 px-3 font-mono text-sky-600 font-bold"><?= htmlspecialchars($p['ma_phieu']) ?></td>
                                    <td class="py-3 px-3">
                                        <div class="font-bold text-slate-800"><?= htmlspecialchars($p['ten_hoi_vien']) ?></div>
                                        <div class="text-[10px] text-slate-400"><?= htmlspecialchars($p['so_dien_thoai']) ?></div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="font-semibold text-slate-800"><?= htmlspecialchars($p['ten_goi']) ?></div>
                                        <div class="text-[10px] text-emerald-600 font-bold"><?= Formatter::currency($p['gia_tien']) ?></div>
                                    </td>
                                    <td class="py-3 px-3 text-slate-600 font-medium">
                                        <div><?= Formatter::date($p['ngay_bat_dau']) ?> &rarr; <?= Formatter::date($p['ngay_ket_thuc']) ?></div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <?php if ($p['loai_dang_ky'] === 'GIA_HAN'): ?>
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">Gia Hạn</span>
                                        <?php else: ?>
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200">Mới</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-3"><?= Formatter::badgePayment($p['trang_thai_thanh_toan']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>

    </div>

</div>

<?php renderNavFooter(); ?>
