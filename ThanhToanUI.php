<?php
/**
 * =========================================================================
 * GÓI BOUNDARY: Giao diện Thanh Toán Hóa Đơn
 * File: boundary/ThanhToanUI.php
 * Chức năng: Chọn hóa đơn, chọn phương thức thanh toán, xác nhận thanh toán
 * Nguồn: Báo cáo nhóm (Mục 10)
 * =========================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controller/TaiKhoanController.php';
require_once __DIR__ . '/../controller/ThanhToanController.php';
require_once __DIR__ . '/../controller/HoaDonController.php';
require_once __DIR__ . '/../utils/Formatter.php';
require_once __DIR__ . '/_nav.php';

// Chỉ nhân viên mới có quyền thực hiện thanh toán hóa đơn
TaiKhoanController::requireRole('NHAN_VIEN');

$ttController = new ThanhToanController();
$hdController = new HoaDonController();

$selectedHdId = (int)($_GET['hoa_don_id'] ?? 0);

// Xử lý xác nhận thanh toán
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $result = $ttController->xacNhanThanhToan($_POST);
        header("Location: " . url('boundary/HoaDonUI.php?view_id=' . $result['hoa_don_id']));
        exit;
    } catch (Exception $e) {
        setFlash($e->getMessage(), 'danger');
    }
}

$dsChuaThanhToan = $ttController->layDanhSachChuaThanhToan();

// Nếu có chọn hóa đơn cụ thể, lấy thông tin chi tiết
$currentSelectedHd = null;
if ($selectedHdId > 0) {
    try {
        $currentSelectedHd = $hdController->layChiTiet($selectedHdId);
    } catch (Exception $e) {
        // bỏ qua nếu không tìm thấy
    }
}

renderNavHeader("Xác Nhận Thanh Toán");
?>

<div class="space-y-6">

    <!-- Header Section -->
    <div>
        <h1 class="text-xl font-extrabold text-slate-800 flex items-center gap-2">
            <i data-lucide="credit-card" class="w-6 h-6 text-sky-600"></i>
            <span>Quầy Thu Ngân & Xác Nhận Thanh Toán</span>
        </h1>
        <p class="text-xs text-slate-500">Chọn hóa đơn chưa thanh toán, chọn hình thức thanh toán và lưu lịch sử giao dịch</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Left: Form chọn phương thức & xác nhận thanh toán -->
        <div class="lg:col-span-1 bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-4 h-fit">
            <h2 class="text-sm font-bold text-slate-800 flex items-center gap-2 border-b border-slate-100 pb-3">
                <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600"></i>
                <span>Thực Hiện Thanh Toán</span>
            </h2>

            <form action="ThanhToanUI.php" method="POST" class="space-y-4 text-xs">
                
                <!-- Chọn Hóa Đơn Chưa Thanh Toán -->
                <div>
                    <label class="block text-slate-700 font-semibold mb-1.5">Hóa đơn cần thanh toán *</label>
                    <select name="hoa_don_id" id="select-hd" required onchange="window.location.href='ThanhToanUI.php?hoa_don_id=' + this.value" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:outline-none focus:border-sky-500 focus:bg-white">
                        <option value="">-- Chọn hóa đơn chờ thanh toán --</option>
                        <?php foreach ($dsChuaThanhToan as $hd): ?>
                            <option value="<?= $hd['id'] ?>" <?= $selectedHdId === (int)$hd['id'] ? 'selected' : '' ?>>
                                #<?= htmlspecialchars($hd['ma_hd']) ?> - <?= htmlspecialchars($hd['ten_hoi_vien']) ?> (<?= Formatter::currency($hd['tong_tien']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Hiển thị tóm tắt số tiền -->
                <?php if ($currentSelectedHd): ?>
                    <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-2xl space-y-2">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-slate-500">Hội viên:</span>
                            <span class="font-bold text-slate-800"><?= htmlspecialchars($currentSelectedHd['ten_hoi_vien']) ?></span>
                        </div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-slate-500">Số tiền cần thu:</span>
                            <span class="text-base font-extrabold text-emerald-700"><?= Formatter::currency($currentSelectedHd['tong_tien']) ?></span>
                        </div>
                        <div class="text-[10px] text-slate-500 border-t border-emerald-200 pt-1.5">
                            Nội dung: <?= htmlspecialchars($currentSelectedHd['ghi_chu'] ?? 'Thanh toán phí dịch vụ gym') ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Phương Thức Thanh Toán -->
                <div>
                    <label class="block text-slate-700 font-semibold mb-1.5">Phương thức thanh toán *</label>
                    <div class="space-y-2">
                        <label class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 bg-slate-50/70 cursor-pointer hover:border-slate-300 hover:bg-slate-100/70 transition">
                            <input type="radio" name="phuong_thuc" value="TIEN_MAT" checked class="text-sky-600 focus:ring-0">
                            <div>
                                <div class="text-slate-800 font-bold text-xs flex items-center gap-1.5">
                                    <i data-lucide="banknote" class="w-3.5 h-3.5 text-emerald-600"></i>
                                    <span>Tiền mặt tại quầy</span>
                                </div>
                                <div class="text-[10px] text-slate-500">Khách gửi tiền mặt trực tiếp cho thu ngân</div>
                            </div>
                        </label>

                        <label class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 bg-slate-50/70 cursor-pointer hover:border-slate-300 hover:bg-slate-100/70 transition">
                            <input type="radio" name="phuong_thuc" value="CHUYEN_KHOAN" class="text-sky-600 focus:ring-0">
                            <div>
                                <div class="text-slate-800 font-bold text-xs flex items-center gap-1.5">
                                    <i data-lucide="qr-code" class="w-3.5 h-3.5 text-sky-600"></i>
                                    <span>Chuyển khoản QR ngân hàng</span>
                                </div>
                                <div class="text-[10px] text-slate-500">Quét mã QR Vietcombank / MBBank 24/7</div>
                            </div>
                        </label>

                        <label class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 bg-slate-50/70 cursor-pointer hover:border-slate-300 hover:bg-slate-100/70 transition">
                            <input type="radio" name="phuong_thuc" value="THE" class="text-sky-600 focus:ring-0">
                            <div>
                                <div class="text-slate-800 font-bold text-xs flex items-center gap-1.5">
                                    <i data-lucide="credit-card" class="w-3.5 h-3.5 text-indigo-600"></i>
                                    <span>Quẹt thẻ máy POS</span>
                                </div>
                                <div class="text-[10px] text-slate-500">Thẻ ATM nội địa, Visa, Mastercard</div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Ghi Chú Giao Dịch -->
                <div>
                    <label class="block text-slate-700 font-semibold mb-1.5">Ghi chú giao dịch</label>
                    <textarea name="ghi_chu" rows="2" placeholder="Ghi chú thêm về giao dịch..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:outline-none focus:border-sky-500 focus:bg-white"></textarea>
                </div>

                <button type="submit" <?= empty($dsChuaThanhToan) ? 'disabled' : '' ?> class="w-full py-2.5 px-4 bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-200 disabled:text-slate-400 text-white font-bold text-xs rounded-xl transition shadow-sm flex items-center justify-center gap-2">
                    <i data-lucide="check-check" class="w-4 h-4"></i>
                    <span>Xác Nhận Đã Thu Tiền</span>
                </button>
            </form>
        </div>

        <!-- Right: Danh Sách Hóa Đơn Đang Chờ Thu Tiền -->
        <div class="lg:col-span-2 bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-4">
            <h2 class="text-sm font-bold text-slate-800 flex items-center justify-between border-b border-slate-100 pb-3">
                <span class="flex items-center gap-2">
                    <i data-lucide="clock" class="w-4 h-4 text-amber-600"></i>
                    <span>Hóa Đơn Đang Chờ Thu Tiền (Chưa Thanh Toán)</span>
                </span>
                <span class="text-xs font-bold text-amber-700 bg-amber-50 px-2.5 py-0.5 rounded-full border border-amber-200">
                    <?= count($dsChuaThanhToan) ?> Hóa Đơn
                </span>
            </h2>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px] tracking-wider">
                        <tr>
                            <th class="py-3 px-3">Mã HĐ</th>
                            <th class="py-3 px-3">Hội Viên</th>
                            <th class="py-3 px-3">Nhân Viên Lập</th>
                            <th class="py-3 px-3 text-right">Số Tiền</th>
                            <th class="py-3 px-3">Ngày Lập</th>
                            <th class="py-3 px-3 text-right">Thao Tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($dsChuaThanhToan)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-10 text-slate-400">
                                    <div class="flex flex-col items-center gap-1">
                                        <i data-lucide="check-circle-2" class="w-8 h-8 text-emerald-500 mb-1"></i>
                                        <span>Tuyệt vời! Hiện không còn hóa đơn nào chưa thanh toán.</span>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($dsChuaThanhToan as $item): ?>
                                <tr class="hover:bg-slate-50/80 transition <?= $selectedHdId === (int)$item['id'] ? 'bg-sky-50/70 border-l-2 border-sky-500' : '' ?>">
                                    <td class="py-3 px-3 font-mono font-bold text-sky-600"><?= htmlspecialchars($item['ma_hd']) ?></td>
                                    <td class="py-3 px-3 font-bold text-slate-800">
                                        <?= htmlspecialchars($item['ten_hoi_vien']) ?>
                                        <div class="text-[10px] text-slate-400 font-normal"><?= htmlspecialchars($item['so_dien_thoai']) ?></div>
                                    </td>
                                    <td class="py-3 px-3 text-slate-600"><?= htmlspecialchars($item['ten_nhan_vien']) ?></td>
                                    <td class="py-3 px-3 text-right font-mono font-bold text-emerald-600">
                                        <?= Formatter::currency($item['tong_tien']) ?>
                                    </td>
                                    <td class="py-3 px-3 text-slate-500"><?= Formatter::dateTime($item['ngay_tao']) ?></td>
                                    <td class="py-3 px-3 text-right">
                                        <a href="<?= url('boundary/ThanhToanUI.php?hoa_don_id=' . $item['id']) ?>" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] inline-flex items-center gap-1 transition shadow-sm">
                                            <span>Chọn Thu Tiền</span>
                                            <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                                        </a>
                                    </td>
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
