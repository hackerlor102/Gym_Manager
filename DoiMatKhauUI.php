<?php
/**
 * =========================================================================
 * GÓI BOUNDARY: Giao diện Đổi Mật Khẩu (Light Theme)
 * File: boundary/DoiMatKhauUI.php
 * Chức năng: Form nhập mật khẩu cũ, mật khẩu mới và xác nhận mật khẩu
 * Nguồn: Báo cáo nhóm (Mục 3)
 * =========================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controller/TaiKhoanController.php';
require_once __DIR__ . '/_nav.php';

TaiKhoanController::requireLogin();
$controller = new TaiKhoanController();
$currentUser = TaiKhoanController::getCurrentUser();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $matKhauCu = $_POST['mat_khau_cu'] ?? '';
    $matKhauMoi = $_POST['mat_khau_moi'] ?? '';
    $xacNhan = $_POST['xac_nhan_mat_khau'] ?? '';

    try {
        $controller->doiMatKhau($currentUser['id'], $matKhauCu, $matKhauMoi, $xacNhan);
        $success = "Đổi mật khẩu thành công! Mật khẩu mới đã có hiệu lực.";
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

renderNavHeader("Đổi Mật Khẩu");
?>

<div class="max-w-xl mx-auto space-y-6">

    <!-- Header Section -->
    <div class="space-y-1">
        <h1 class="text-xl font-extrabold text-slate-900 flex items-center gap-2">
            <i data-lucide="key-round" class="w-6 h-6 text-sky-600"></i>
            <span>Đổi Mật Khẩu Tài Khoản</span>
        </h1>
        <p class="text-xs text-slate-500 font-medium">
            Tài khoản hiện tại: <strong class="text-slate-800">@<?= htmlspecialchars($currentUser['username']) ?></strong> (<?= htmlspecialchars($currentUser['ho_ten']) ?>)
        </p>
    </div>

    <!-- Card Form (Light Theme) -->
    <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm space-y-5">
        
        <?php if (!empty($error)): ?>
            <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs flex items-center gap-2.5 font-medium">
                <i data-lucide="alert-circle" class="w-4 h-4 shrink-0 text-rose-600"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs flex items-center gap-2.5 font-medium">
                <i data-lucide="check-circle" class="w-4 h-4 shrink-0 text-emerald-600"></i>
                <span><?= htmlspecialchars($success) ?></span>
            </div>
        <?php endif; ?>

        <form action="DoiMatKhauUI.php" method="POST" class="space-y-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Mật khẩu hiện tại</label>
                <div class="relative">
                    <i data-lucide="lock" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3"></i>
                    <input type="password" name="mat_khau_cu" id="old-pass" required placeholder="Nhập mật khẩu cũ đang dùng..."
                        class="w-full pl-10 pr-10 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition">
                    <button type="button" onclick="togglePassword('old-pass', 'icon-old-pass')" class="absolute right-3.5 top-3 text-slate-400 hover:text-slate-600">
                        <i data-lucide="eye" class="w-4 h-4" id="icon-old-pass"></i>
                    </button>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Mật khẩu mới</label>
                <div class="relative">
                    <i data-lucide="shield" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3"></i>
                    <input type="password" name="mat_khau_moi" id="new-pass" required placeholder="Mật khẩu mới tối thiểu 6 ký tự..."
                        class="w-full pl-10 pr-10 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition">
                    <button type="button" onclick="togglePassword('new-pass', 'icon-new-pass')" class="absolute right-3.5 top-3 text-slate-400 hover:text-slate-600">
                        <i data-lucide="eye" class="w-4 h-4" id="icon-new-pass"></i>
                    </button>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Xác nhận mật khẩu mới</label>
                <div class="relative">
                    <i data-lucide="check-check" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3"></i>
                    <input type="password" name="xac_nhan_mat_khau" id="confirm-pass" required placeholder="Nhập lại mật khẩu mới..."
                        class="w-full pl-10 pr-10 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition">
                    <button type="button" onclick="togglePassword('confirm-pass', 'icon-confirm-pass')" class="absolute right-3.5 top-3 text-slate-400 hover:text-slate-600">
                        <i data-lucide="eye" class="w-4 h-4" id="icon-confirm-pass"></i>
                    </button>
                </div>
            </div>

            <div class="pt-2 flex items-center justify-end gap-3">
                <button type="submit" class="py-2.5 px-6 bg-sky-600 hover:bg-sky-500 text-white font-bold text-xs rounded-xl transition shadow-md shadow-sky-600/20 flex items-center gap-2">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>Cập Nhật Mật Khẩu</span>
                </button>
            </div>
        </form>

    </div>

</div>

<?php renderNavFooter(); ?>
