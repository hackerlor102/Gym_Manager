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

// Chỉ quản lý mới có quyền truy cập quản lý gói tập
TaiKhoanController::requireRole('QUAN_LY');

$controller = new GoiTapController();
$action = $_POST['action'] ?? '';

// Xử lý thêm mới, cập nhật hoặc xóa gói tập
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'them') {
        try {
            $controller->themGoiTap($_POST);
            header("Location: " . url('boundary/GoiTapUI.php'));
            exit;
        } catch (Exception $e) {
            setFlash($e->getMessage(), 'danger');
        }
    } elseif ($action === 'cap_nhat') {
        try {
            $id = (int)($_POST['id'] ?? 0);
            $controller->capNhatGoiTap($id, $_POST);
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

        <button type="button" onclick="toggleModal('modal-them-goi')" class="py-2 px-4 bg-sky-600 hover:bg-sky-500 text-white font-bold text-xs rounded-xl transition shadow-md shadow-sky-600/20 flex items-center gap-2 shrink-0">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Thêm Gói Mới</span>
        </button>
    </div>

    <!-- Cards Grid (Light Theme) -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        <?php foreach ($dsGoiTap as $gt): ?>
            <?php $hasReg = ((int)($gt['so_luot_dang_ky'] ?? 0) > 0); ?>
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

                <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-between gap-2">
                    <button type="button"
                            onclick='openEditPackageModal(<?= json_encode([
                                "id" => (int)$gt["id"],
                                "ma_goi" => $gt["ma_goi"],
                                "ten_goi" => $gt["ten_goi"],
                                "thoi_han" => (int)$gt["thoi_han"],
                                "gia_tien" => (float)$gt["gia_tien"],
                                "mo_ta" => $gt["mo_ta"] ?? "",
                                "trang_thai" => $gt["trang_thai"]
                            ], JSON_UNESCAPED_UNICODE) ?>)'
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 transition font-bold text-[11px]">
                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                        <span>Cập nhật</span>
                    </button>

                    <?php if (!$hasReg || $gt['trang_thai'] === 'HOAT_DONG'): ?>
                        <form action="GoiTapUI.php" method="POST" onsubmit="return confirm('<?= $hasReg ? "Gói tập đã có hội viên đăng ký. Chuyển sang ngừng hoạt động?" : "Bạn có chắc muốn xóa vĩnh viễn gói tập này?" ?>')">
                            <input type="hidden" name="action" value="xoa">
                            <input type="hidden" name="id" value="<?= $gt['id'] ?>">
                            <button type="submit" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 transition font-bold text-[11px]">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                <span><?= $hasReg ? 'Ngừng hoạt động' : 'Xóa gói' ?></span>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

</div>

<!-- Modal Thêm Gói Tập (Light Theme) -->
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

<!-- Modal Cập Nhật Gói Tập (Light Theme) -->
<div id="modal-sua-goi" class="fixed inset-0 z-50 hidden items-center justify-center p-4 modal-backdrop">
    <div class="bg-white border border-slate-200 rounded-3xl max-w-md w-full p-6 sm:p-8 shadow-2xl space-y-4">
        
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-extrabold text-sm text-slate-900 flex items-center gap-2">
                <i data-lucide="pencil" class="w-4 h-4 text-sky-600"></i>
                <span>Cập Nhật Gói Tập (<span id="edit-pkg-code" class="font-mono text-sky-600"></span>)</span>
            </h3>
            <button type="button" onclick="toggleModal('modal-sua-goi')" class="text-slate-400 hover:text-slate-600">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form action="GoiTapUI.php" method="POST" class="space-y-3.5 text-xs">
            <input type="hidden" name="action" value="cap_nhat">
            <input type="hidden" name="id" id="edit-pkg-id">

            <div>
                <label class="block text-slate-700 font-bold mb-1">Tên gói tập *</label>
                <input type="text" name="ten_goi" id="edit-pkg-name" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-slate-700 font-bold mb-1">Thời hạn (Tháng) *</label>
                    <input type="number" name="thoi_han" id="edit-pkg-duration" min="1" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition">
                </div>
                <div>
                    <label class="block text-slate-700 font-bold mb-1">Giá tiền (VNĐ) *</label>
                    <input type="number" name="gia_tien" id="edit-pkg-price" min="0" step="50000" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition">
                </div>
            </div>

            <div>
                <label class="block text-slate-700 font-bold mb-1">Trạng thái kinh doanh</label>
                <select name="trang_thai" id="edit-pkg-status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition">
                    <option value="HOAT_DONG">Đang hoạt động</option>
                    <option value="NGUNG_HOAT_DONG">Ngừng hoạt động</option>
                </select>
            </div>

            <div>
                <label class="block text-slate-700 font-bold mb-1">Mô tả quyền lợi</label>
                <textarea name="mo_ta" id="edit-pkg-desc" rows="3" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition"></textarea>
            </div>

            <div class="pt-4 flex justify-end gap-2 border-t border-slate-100">
                <button type="button" onclick="toggleModal('modal-sua-goi')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl transition">Hủy</button>
                <button type="submit" class="px-4 py-2 bg-sky-600 hover:bg-sky-500 text-white font-bold rounded-xl shadow-md shadow-sky-600/20 transition">Lưu Thay Đổi</button>
            </div>
        </form>

    </div>
</div>

<script>
function openEditPackageModal(pkg) {
    document.getElementById('edit-pkg-id').value = pkg.id;
    document.getElementById('edit-pkg-code').textContent = pkg.ma_goi;
    document.getElementById('edit-pkg-name').value = pkg.ten_goi;
    document.getElementById('edit-pkg-duration').value = pkg.thoi_han;
    document.getElementById('edit-pkg-price').value = pkg.gia_tien;
    document.getElementById('edit-pkg-desc').value = pkg.mo_ta || '';
    document.getElementById('edit-pkg-status').value = pkg.trang_thai || 'HOAT_DONG';
    toggleModal('modal-sua-goi');
}
</script>

<?php renderNavFooter(); ?>
