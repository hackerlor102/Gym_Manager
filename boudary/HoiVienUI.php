<?php
/**
 * =========================================================================
 * GÓI BOUNDARY: Giao diện Quản Lý Hội Viên (Light Theme)
 * File: boundary/HoiVienUI.php
 * Chức năng: Thêm, cập nhật, tra cứu hội viên; xem danh sách, tình trạng gói
 * Nguồn: Báo cáo nhóm (Mục 5)
 * =========================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controller/TaiKhoanController.php';
require_once __DIR__ . '/../controller/HoiVienController.php';
require_once __DIR__ . '/../utils/Formatter.php';
require_once __DIR__ . '/_nav.php';

TaiKhoanController::requireRole(['QUAN_LY', 'NHAN_VIEN']);

$isManager = (($_SESSION['user_role'] ?? '') === 'QUAN_LY');
$isStaff = (($_SESSION['user_role'] ?? '') === 'NHAN_VIEN');

$controller = new HoiVienController();
$keyword = $_GET['keyword'] ?? '';
$trangThai = $_GET['trang_thai'] ?? '';
$viewId = (int)($_GET['view_id'] ?? 0);
$action = $_POST['action'] ?? '';

// Xử lý thêm mới hoặc cập nhật hội viên (Chỉ dành cho Nhân viên)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isStaff) {
        setFlash("Chỉ Nhân viên mới có quyền thêm hoặc cập nhật thông tin hội viên!", "danger");
    } elseif ($action === 'them') {
        try {
            $controller->themHoiVien($_POST);
            header("Location: " . url('boundary/HoiVienUI.php'));
            exit;
        } catch (Exception $e) {
            setFlash($e->getMessage(), 'danger');
        }
    } elseif ($action === 'cap_nhat') {
        try {
            $id = (int)($_POST['id'] ?? 0);
            $controller->capNhatHoiVien($id, $_POST);
            header("Location: " . url('boundary/HoiVienUI.php'));
            exit;
        } catch (Exception $e) {
            setFlash($e->getMessage(), 'danger');
        }
    }
}

$danhSach = $controller->layDanhSach($keyword, $trangThai);

// Lấy chi tiết tình trạng gói tập & lịch sử giao dịch khi bấm xem (dành cho Quản lý)
$chiTietHv = null;
$lichSuGd = [];
if ($viewId > 0) {
    try {
        $chiTietHv = $controller->layChiTiet($viewId);
        $lichSuGd = $controller->layLichSuGiaoDich($viewId);
    } catch (Exception $e) {
        setFlash($e->getMessage(), 'danger');
    }
}

renderNavHeader("Quản Lý Hội Viên");
?>

<div class="space-y-6">

    <!-- Top Action Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 flex items-center gap-2">
                <i data-lucide="user-check" class="w-6 h-6 text-sky-600"></i>
                <span>Danh Sách Hội Viên Phòng Gym</span>
            </h1>
            <p class="text-xs text-slate-500 font-medium">Tra cứu thông tin, gói tập hiện tại và thời hạn sử dụng của học viên</p>
        </div>

        <div class="flex items-center gap-3 flex-wrap">
            <!-- Filter by Status -->
            <form action="HoiVienUI.php" method="GET" class="flex items-center gap-2">
                <select name="trang_thai" onchange="this.form.submit()" class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs text-slate-700 focus:outline-none focus:border-sky-500 shadow-xs">
                    <option value="">Tất cả trạng thái</option>
                    <option value="HOAT_DONG" <?= $trangThai === 'HOAT_DONG' ? 'selected' : '' ?>>Đang hoạt động</option>
                    <option value="HET_HAN" <?= $trangThai === 'HET_HAN' ? 'selected' : '' ?>>Hết hạn gói</option>
                </select>

                <div class="relative">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-2.5"></i>
                    <input type="text" name="keyword" value="<?= htmlspecialchars($keyword) ?>" placeholder="Tên, mã HV, SĐT..."
                        class="pl-9 pr-4 py-2 bg-white border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-sky-500 shadow-xs transition w-48 sm:w-56">
                </div>
            </form>

            <?php if ($isStaff): ?>
                <!-- Add Button (Chỉ Nhân viên) -->
                <button type="button" onclick="toggleModal('modal-them-hv')" class="py-2 px-4 bg-sky-600 hover:bg-sky-500 text-white font-bold text-xs rounded-xl transition shadow-md shadow-sky-600/20 flex items-center gap-2 shrink-0">
                    <i data-lucide="user-plus" class="w-4 h-4"></i>
                    <span>Thêm Hội Viên</span>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Data Table (Light Theme) -->
    <div class="bg-white border border-slate-200 rounded-3xl overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px] tracking-wider">
                    <tr>
                        <th class="py-3 px-4">Mã HV</th>
                        <th class="py-3 px-4">Họ và Tên</th>
                        <th class="py-3 px-4">Số Điện Thoại</th>
                        <th class="py-3 px-4">Gói Tập Hiện Tại</th>
                        <th class="py-3 px-4">Thời Hạn Gói</th>
                        <th class="py-3 px-4">Trạng Thái</th>
                        <th class="py-3 px-4 text-right">Thao Tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($danhSach)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-10 text-slate-400">
                                Không tìm thấy hội viên nào trong hệ thống.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($danhSach as $hv): ?>
                            <?php 
                            $soNgay = (int)($hv['so_ngay_con_lai'] ?? -999);
                            $conHan = ($soNgay >= 0 && ($hv['trang_thai_thanh_toan'] ?? '') === 'DA_THANH_TOAN');
                            ?>
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-4 font-mono font-bold text-sky-600"><?= htmlspecialchars($hv['ma_hv']) ?></td>
                                <td class="py-3.5 px-4 font-bold text-slate-900">
                                    <div><?= htmlspecialchars($hv['ho_ten']) ?></div>
                                    <div class="text-[10px] text-slate-500 font-normal"><?= htmlspecialchars($hv['gioi_tinh'] ?? 'Nam') ?> • Tham gia: <?= Formatter::date($hv['ngay_tham_gia']) ?></div>
                                </td>
                                <td class="py-3.5 px-4 text-slate-700">
                                    <div class="font-semibold"><?= htmlspecialchars($hv['so_dien_thoai']) ?></div>
                                    <div class="text-[10px] text-slate-400"><?= htmlspecialchars($hv['email'] ?? '—') ?></div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <?php if (!empty($hv['ten_goi'])): ?>
                                        <span class="font-semibold text-slate-800"><?= htmlspecialchars($hv['ten_goi']) ?></span>
                                        <div class="text-[10px] text-slate-400 font-mono">Phiếu: <?= htmlspecialchars($hv['ma_phieu'] ?? '') ?></div>
                                    <?php else: ?>
                                        <span class="text-slate-400 italic">Chưa đăng ký gói</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-4">
                                    <?php if (!empty($hv['ngay_ket_thuc'])): ?>
                                        <div class="text-slate-700 font-medium">Đến: <?= Formatter::date($hv['ngay_ket_thuc']) ?></div>
                                        <?php if ($conHan): ?>
                                            <span class="text-[10px] text-emerald-700 font-bold bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">Còn <?= $soNgay ?> ngày</span>
                                        <?php else: ?>
                                            <span class="text-[10px] text-rose-700 font-bold bg-rose-50 px-2 py-0.5 rounded-full border border-rose-200">Hết hạn <?= abs($soNgay) ?> ngày</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-slate-400">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-4">
                                    <?php if ($conHan): ?>
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Đang hiệu lực</span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200"><span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>Hết hạn / Chưa ĐK</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-4 text-right space-x-1.5 whitespace-nowrap">
                                    <?php if ($isManager): ?>
                                        <a href="<?= url('boundary/HoiVienUI.php?view_id=' . $hv['id'] . ($keyword !== '' ? '&keyword=' . urlencode($keyword) : '') . ($trangThai !== '' ? '&trang_thai=' . urlencode($trangThai) : '')) ?>" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 transition font-bold text-[11px] shadow-2xs" title="Xem tình trạng gói tập và lịch sử giao dịch">
                                            <i data-lucide="history" class="w-3.5 h-3.5"></i>
                                            <span>Tình trạng & Lịch sử GD</span>
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($isStaff): ?>
                                        <button type="button"
                                                onclick='openEditMemberModal(<?= json_encode([
                                                    "id" => (int)$hv["id"],
                                                    "ma_hv" => $hv["ma_hv"],
                                                    "ho_ten" => $hv["ho_ten"],
                                                    "so_dien_thoai" => $hv["so_dien_thoai"],
                                                    "email" => $hv["email"] ?? "",
                                                    "gioi_tinh" => $hv["gioi_tinh"] ?? "Nam",
                                                    "ngay_sinh" => $hv["ngay_sinh"] ?? "",
                                                    "dia_chi" => $hv["dia_chi"] ?? "",
                                                    "trang_thai" => $hv["trang_thai"] ?? "HOAT_DONG"
                                                ], JSON_UNESCAPED_UNICODE) ?>)'
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 transition font-bold text-[11px] shadow-2xs" title="Cập nhật thông tin hội viên">
                                            <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                            <span>Cập nhật</span>
                                        </button>

                                        <a href="<?= url('boundary/GiaHanGoiTapUI.php?hoi_vien_id=' . $hv['id']) ?>" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 transition font-bold text-[11px] shadow-2xs" title="Đăng ký hoặc gia hạn gói">
                                            <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                                            <span>Gia Hạn</span>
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

<?php if ($isStaff): ?>
<!-- Modal Thêm Hội Viên (Light Theme - Chỉ Nhân viên) -->
<div id="modal-them-hv" class="fixed inset-0 z-50 hidden items-center justify-center p-4 modal-backdrop">
    <div class="bg-white border border-slate-200 rounded-3xl max-w-lg w-full p-6 sm:p-8 shadow-2xl space-y-4">
        
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-extrabold text-sm text-slate-900 flex items-center gap-2">
                <i data-lucide="user-plus" class="w-4 h-4 text-sky-600"></i>
                <span>Thêm Mới Hội Viên</span>
            </h3>
            <button type="button" onclick="toggleModal('modal-them-hv')" class="text-slate-400 hover:text-slate-600">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form action="HoiVienUI.php" method="POST" class="space-y-3.5 text-xs">
            <input type="hidden" name="action" value="them">

            <div>
                <label class="block text-slate-700 font-bold mb-1">Họ và tên hội viên *</label>
                <input type="text" name="ho_ten" required placeholder="Trần Văn B" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-slate-700 font-bold mb-1">Số điện thoại *</label>
                    <input type="text" name="so_dien_thoai" required placeholder="0987654321" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition">
                </div>

                <div>
                    <label class="block text-slate-700 font-bold mb-1">Email</label>
                    <input type="email" name="email" placeholder="hoivien@gmail.com" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition">
                </div>

                <div>
                    <label class="block text-slate-700 font-bold mb-1">Giới tính</label>
                    <select name="gioi_tinh" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition">
                        <option value="Nam">Nam</option>
                        <option value="Nữ">Nữ</option>
                        <option value="Khác">Khác</option>
                    </select>
                </div>

                <div>
                    <label class="block text-slate-700 font-bold mb-1">Ngày sinh</label>
                    <input type="date" name="ngay_sinh" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition">
                </div>
            </div>

            <div>
                <label class="block text-slate-700 font-bold mb-1">Địa chỉ</label>
                <input type="text" name="dia_chi" placeholder="Địa chỉ nơi ở hiện tại..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition">
            </div>

            <div class="pt-4 flex justify-end gap-2 border-t border-slate-100">
                <button type="button" onclick="toggleModal('modal-them-hv')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl transition">Hủy</button>
                <button type="submit" class="px-4 py-2 bg-sky-600 hover:bg-sky-500 text-white font-bold rounded-xl shadow-md shadow-sky-600/20 transition">Lưu Hội Viên</button>
            </div>
        </form>

    </div>
</div>

<!-- Modal Cập Nhật Hội Viên (Light Theme - Chỉ Nhân viên) -->
<div id="modal-sua-hv" class="fixed inset-0 z-50 hidden items-center justify-center p-4 modal-backdrop">
    <div class="bg-white border border-slate-200 rounded-3xl max-w-lg w-full p-6 sm:p-8 shadow-2xl space-y-4">
        
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-extrabold text-sm text-slate-900 flex items-center gap-2">
                <i data-lucide="pencil" class="w-4 h-4 text-sky-600"></i>
                <span>Cập Nhật Hội Viên (<span id="edit-hv-code" class="font-mono text-sky-600"></span>)</span>
            </h3>
            <button type="button" onclick="toggleModal('modal-sua-hv')" class="text-slate-400 hover:text-slate-600">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form action="HoiVienUI.php" method="POST" class="space-y-3.5 text-xs">
            <input type="hidden" name="action" value="cap_nhat">
            <input type="hidden" name="id" id="edit-hv-id">

            <div>
                <label class="block text-slate-700 font-bold mb-1">Họ và tên hội viên *</label>
                <input type="text" name="ho_ten" id="edit-hv-name" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-slate-700 font-bold mb-1">Số điện thoại *</label>
                    <input type="text" name="so_dien_thoai" id="edit-hv-phone" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition">
                </div>

                <div>
                    <label class="block text-slate-700 font-bold mb-1">Email</label>
                    <input type="email" name="email" id="edit-hv-email" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition">
                </div>

                <div>
                    <label class="block text-slate-700 font-bold mb-1">Giới tính</label>
                    <select name="gioi_tinh" id="edit-hv-gender" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition">
                        <option value="Nam">Nam</option>
                        <option value="Nữ">Nữ</option>
                        <option value="Khác">Khác</option>
                    </select>
                </div>

                <div>
                    <label class="block text-slate-700 font-bold mb-1">Ngày sinh</label>
                    <input type="date" name="ngay_sinh" id="edit-hv-dob" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-slate-700 font-bold mb-1">Trạng thái thẻ</label>
                    <select name="trang_thai" id="edit-hv-status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition">
                        <option value="HOAT_DONG">Hoạt động</option>
                        <option value="HET_HAN">Hết hạn</option>
                        <option value="TAM_KHOA">Tạm khóa</option>
                    </select>
                </div>
                <div>
                    <label class="block text-slate-700 font-bold mb-1">Địa chỉ</label>
                    <input type="text" name="dia_chi" id="edit-hv-address" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition">
                </div>
            </div>

            <div class="pt-4 flex justify-end gap-2 border-t border-slate-100">
                <button type="button" onclick="toggleModal('modal-sua-hv')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl transition">Hủy</button>
                <button type="submit" class="px-4 py-2 bg-sky-600 hover:bg-sky-500 text-white font-bold rounded-xl shadow-md shadow-sky-600/20 transition">Lưu Thay Đổi</button>
            </div>
        </form>

    </div>
</div>

<script>
function openEditMemberModal(hv) {
    document.getElementById('edit-hv-id').value = hv.id;
    document.getElementById('edit-hv-code').textContent = hv.ma_hv;
    document.getElementById('edit-hv-name').value = hv.ho_ten;
    document.getElementById('edit-hv-phone').value = hv.so_dien_thoai;
    document.getElementById('edit-hv-email').value = hv.email || '';
    document.getElementById('edit-hv-gender').value = hv.gioi_tinh || 'Nam';
    document.getElementById('edit-hv-dob').value = hv.ngay_sinh || '';
    document.getElementById('edit-hv-address').value = hv.dia_chi || '';
    document.getElementById('edit-hv-status').value = hv.trang_thai || 'HOAT_DONG';
    toggleModal('modal-sua-hv');
}
</script>
<?php endif; ?>

<?php if ($chiTietHv): ?>
<!-- Modal Xem Tình Trạng Gói Tập & Lịch Sử Giao Dịch (Dành cho Quản lý) -->
<div id="modal-view-hv" class="fixed inset-0 z-50 flex items-center justify-center p-4 modal-backdrop">
    <div class="bg-white border border-slate-200 rounded-3xl max-w-2xl w-full p-6 sm:p-8 shadow-2xl space-y-5 max-h-[90vh] overflow-y-auto">
        
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-extrabold text-sm text-slate-900 flex items-center gap-2">
                <i data-lucide="user-check" class="w-4 h-4 text-indigo-600"></i>
                <span>Tình Trạng Gói Tập & Lịch Sử Giao Dịch</span>
            </h3>
            <a href="<?= url('boundary/HoiVienUI.php' . ($keyword !== '' || $trangThai !== '' ? '?keyword=' . urlencode($keyword) . '&trang_thai=' . urlencode($trangThai) : '')) ?>" class="text-slate-400 hover:text-slate-600">
                <i data-lucide="x" class="w-4 h-4"></i>
            </a>
        </div>

        <!-- Thông tin hội viên & Tình trạng gói tập -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
            <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200 space-y-1.5">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Thông Tin Hội Viên</div>
                <div class="text-sm font-extrabold text-slate-900"><?= htmlspecialchars($chiTietHv['ho_ten']) ?> <span class="font-mono text-xs text-sky-600">#<?= htmlspecialchars($chiTietHv['ma_hv']) ?></span></div>
                <div class="text-slate-600">SĐT: <strong><?= htmlspecialchars($chiTietHv['so_dien_thoai']) ?></strong></div>
                <div class="text-slate-600">Email: <?= htmlspecialchars($chiTietHv['email'] ?? '—') ?></div>
                <div class="text-slate-600">Ngày tham gia: <?= Formatter::date($chiTietHv['ngay_tham_gia']) ?></div>
            </div>

            <?php 
            $ctSoNgay = (int)($chiTietHv['so_ngay_con_lai'] ?? -999);
            $ctConHan = ($ctSoNgay >= 0 && ($chiTietHv['trang_thai_thanh_toan'] ?? '') === 'DA_THANH_TOAN');
            ?>
            <div class="p-4 rounded-2xl border space-y-1.5 <?= $ctConHan ? 'bg-emerald-50/60 border-emerald-200' : 'bg-rose-50/60 border-rose-200' ?>">
                <div class="text-[10px] font-bold uppercase tracking-wider <?= $ctConHan ? 'text-emerald-700' : 'text-rose-700' ?>">Tình Trạng Gói Tập Hiện Tại</div>
                <?php if (!empty($chiTietHv['ten_goi'])): ?>
                    <div class="text-sm font-extrabold text-slate-900"><?= htmlspecialchars($chiTietHv['ten_goi']) ?></div>
                    <div class="text-slate-600">Mã phiếu: <span class="font-mono font-bold"><?= htmlspecialchars($chiTietHv['ma_phieu'] ?? '—') ?></span></div>
                    <div class="text-slate-600">Hiệu lực: <?= Formatter::date($chiTietHv['ngay_bat_dau']) ?> &rarr; <?= Formatter::date($chiTietHv['ngay_ket_thuc']) ?></div>
                    <div class="pt-1 flex items-center justify-between">
                        <?= Formatter::badgePayment($chiTietHv['trang_thai_thanh_toan'] ?? 'CHUA_THANH_TOAN') ?>
                        <?php if ($ctConHan): ?>
                            <span class="text-xs font-extrabold text-emerald-700">Còn <?= $ctSoNgay ?> ngày</span>
                        <?php else: ?>
                            <span class="text-xs font-extrabold text-rose-700">Hết hạn <?= abs($ctSoNgay) ?> ngày</span>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="text-slate-500 italic py-2">Hội viên chưa đăng ký gói tập nào.</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Lịch sử giao dịch hóa đơn -->
        <div class="space-y-2">
            <h4 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                <i data-lucide="receipt" class="w-4 h-4 text-sky-600"></i>
                <span>Lịch Sử Giao Dịch (<?= count($lichSuGd) ?> hóa đơn)</span>
            </h4>
            <div class="border border-slate-200 rounded-2xl overflow-hidden">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold text-[10px] uppercase">
                        <tr>
                            <th class="py-2.5 px-3">Mã HĐ</th>
                            <th class="py-2.5 px-3">Ngày Tạo</th>
                            <th class="py-2.5 px-3">Nội Dung</th>
                            <th class="py-2.5 px-3">Hình Thức</th>
                            <th class="py-2.5 px-3 text-right">Số Tiền</th>
                            <th class="py-2.5 px-3">Trạng Thái</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($lichSuGd)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-6 text-slate-400">Hội viên chưa có lịch sử giao dịch nào.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($lichSuGd as $gd): ?>
                                <tr class="hover:bg-slate-50">
                                    <td class="py-2.5 px-3 font-mono font-bold text-sky-600"><?= htmlspecialchars($gd['ma_hd']) ?></td>
                                    <td class="py-2.5 px-3 text-slate-600"><?= Formatter::dateTime($gd['ngay_tao']) ?></td>
                                    <td class="py-2.5 px-3 text-slate-700 max-w-[180px] truncate" title="<?= htmlspecialchars($gd['ghi_chu'] ?? '') ?>"><?= htmlspecialchars($gd['ghi_chu'] ?? '—') ?></td>
                                    <td class="py-2.5 px-3 text-slate-600"><?= !empty($gd['phuong_thuc']) ? Formatter::paymentMethod($gd['phuong_thuc']) : '—' ?></td>
                                    <td class="py-2.5 px-3 text-right font-mono font-bold text-emerald-600"><?= Formatter::currency($gd['tong_tien']) ?></td>
                                    <td class="py-2.5 px-3"><?= Formatter::badgePayment($gd['trang_thai']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="pt-3 flex justify-end border-t border-slate-100">
            <a href="<?= url('boundary/HoiVienUI.php' . ($keyword !== '' || $trangThai !== '' ? '?keyword=' . urlencode($keyword) . '&trang_thai=' . urlencode($trangThai) : '')) ?>" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition">Đóng</a>
        </div>
    </div>
</div>
<?php endif; ?>

<?php renderNavFooter(); ?>
