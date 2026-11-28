<?php
/**
 * =========================================================================
 * GÓI BOUNDARY: Giao diện Quản Lý Gói Tập (Light Theme)
 * File: boundary/GoiTapUI.php
 * Chức năng: Xem, thêm, sửa, xóa gói tập
 * Nguồn: Báo cáo nhóm (Mục 7)
 * =========================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controller/TaiKhoanController.php';
require_once __DIR__ . '/../controller/GoiTapController.php';
require_once __DIR__ . '/../utils/Formatter.php';
require_once __DIR__ . '/_nav.php';

TaiKhoanController::requireLogin();

$controller = new GoiTapController();
$action = $_POST['action'] ?? '';
$isManager = (($_SESSION['user_role'] ?? '') === 'QUAN_LY');

// Xử lý thêm mới hoặc cập nhật gói tập
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isManager) {
        setFlash("Chỉ quản lý mới có quyền điều chỉnh danh mục gói tập!", "danger");
    } else {
        if ($action === 'them') {
            try {
                $controller->themGoiTap($_POST);
                header("Location: " . url('boundary/GoiTapUI.php'));
                exit;
            } catch (Exception $e) {
                setFlash($e->getMessage(), 'danger');
            }
        } elseif ($action === 'xoa') {
            try {
                $id = (int)($_POST['id'] ?? 0);
                $controller->xoaGoiTap($id);
                header("Location: " . url('boundary/GoiTapUI.php'));
                exit;
            } catch (Exception $e) {
                setFlash($e->getMessage(), 'danger');
            }
        }
    }
}

$dsGoiTap = $controller->layDanhSach(false);

renderNavHeader("Quản Lý Gói Tập");
?>

<div class="space-y-6">

    <!-- Top Action Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 flex items-center gap-2">
                <i data-lucide="tag" class="w-6 h-6 text-sky-600"></i>
                <span>Danh Mục Gói Tập & Dịch Vụ</span>
            </h1>
            <p class="text-xs text-slate-500 font-medium">Quản lý các gói tập gym, thời hạn, bảng giá và số lượt hội viên đăng ký</p>
        </div>

        <?php if ($isManager): ?>
            <button type="button" onclick="toggleModal('modal-them-goi')" class="py-2 px-4 bg-sky-600 hover:bg-sky-500 text-white font-bold text-xs rounded-xl transition shadow-md shadow-sky-600/20 flex items-center gap-2 shrink-0">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Thêm Gói Mới</span>
            </button>
        <?php endif; ?>
    </div>

    <!-- Cards Grid (Light Theme) -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        <?php foreach ($dsGoiTap as $gt): ?>
            <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-xs flex flex-col justify-between hover:border-slate-300 hover:shadow-md transition">
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="font-mono text-xs font-bold text-sky-700 px-2.5 py-1 rounded-lg bg-sky-50 border border-sky-200">
                            <?= htmlspecialchars($gt['ma_goi']) ?>
                        </span>
                        <div><?= Formatter::badgeStatus($gt['trang_thai']) ?></div>
                    </div>

                    <div>
                        <h3 class="font-extrabold text-base text-slate-900"><?= htmlspecialchars($gt['ten_goi']) ?></h3>
                        <p class="text-xs text-slate-500 mt-1 line-clamp-2 leading-relaxed"><?= htmlspecialchars($gt['mo_ta'] ?? 'Chưa có mô tả chi tiết.') ?></p>
                    </div>

                    <div class="p-3 bg-slate-50 rounded-2xl border border-slate-100 space-y-1">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-slate-500">Thời hạn sử dụng:</span>
                            <span class="font-bold text-slate-800"><?= $gt['thoi_han'] ?> Tháng</span>
                        </div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-slate-500">Số lượt đăng ký:</span>
                            <span class="font-bold text-slate-800"><?= number_format($gt['so_luot_dang_ky'] ?? 0) ?> lượt</span>
                        </div>
                        <div class="flex items-center justify-between text-xs pt-1.5 border-t border-slate-200">
                            <span class="text-slate-500">Đơn giá:</span>
                            <span class="text-sm font-extrabold text-emerald-600"><?= Formatter::currency($gt['gia_tien']) ?></span>
                        </div>
                    </div>
                </div>

                <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-between">
                    <a href="<?= url('boundary/GiaHanGoiTapUI.php') ?>" class="text-xs text-sky-600 font-bold hover:underline flex items-center gap-1">
                        <span>Đăng ký cho hội viên</span>
                        <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                    </a>

                    <?php if ($isManager && $gt['trang_thai'] === 'HOAT_DONG'): ?>
                        <form action="GoiTapUI.php" method="POST" onsubmit="return confirm('Bạn có chắc muốn ngừng kinh doanh gói tập này?')">
                            <input type="hidden" name="action" value="xoa">
                            <input type="hidden" name="id" value="<?= $gt['id'] ?>">
                            <button type="submit" class="text-[11px] text-rose-600 hover:text-rose-700 font-semibold">Ngừng hoạt động</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

</div>

<!-- Modal Thêm Gói Tập (Light Theme) -->
<?php if ($isManager): ?>
<div id="modal-them-goi" class="fixed inset-0 z-50 hidden items-center justify-center p-4 modal-backdrop">
    <div class="bg-white border border-slate-200 rounded-3xl max-w-md w-full p-6 sm:p-8 shadow-2xl space-y-4">
        
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-extrabold text-sm text-slate-900 flex items-center gap-2">
                <i data-lucide="tag" class="w-4 h-4 text-sky-600"></i>
                <span>Tạo Mới Gói Tập Gym</span>
            </h3>
            <button type="button" onclick="toggleModal('modal-them-goi')" class="text-slate-400 hover:text-slate-600">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form action="GoiTapUI.php" method="POST" class="space-y-3.5 text-xs">
            <input type="hidden" name="action" value="them">

            <div>
                <label class="block text-slate-700 font-bold mb-1">Tên gói tập *</label>
                <input type="text" name="ten_goi" required placeholder="Gói Sinh Viên 3 Tháng" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-slate-700 font-bold mb-1">Thời hạn (Tháng) *</label>
                    <input type="number" name="thoi_han" min="1" value="1" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition">
                </div>
                <div>
                    <label class="block text-slate-700 font-bold mb-1">Giá tiền (VNĐ) *</label>
                    <input type="number" name="gia_tien" min="0" step="50000" value="500000" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition">
                </div>
            </div>

            <div>
                <label class="block text-slate-700 font-bold mb-1">Mô tả quyền lợi</label>
                <textarea name="mo_ta" rows="3" placeholder="Các quyền lợi đi kèm gói..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition"></textarea>
            </div>

            <div class="pt-4 flex justify-end gap-2 border-t border-slate-100">
                <button type="button" onclick="toggleModal('modal-them-goi')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl transition">Hủy</button>
                <button type="submit" class="px-4 py-2 bg-sky-600 hover:bg-sky-500 text-white font-bold rounded-xl shadow-md shadow-sky-600/20 transition">Lưu Gói Tập</button>
            </div>
        </form>

    </div>
</div>
<?php endif; ?>

<?php renderNavFooter(); ?>
