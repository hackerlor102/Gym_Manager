<?php
/**
 * =========================================================================
 * COMPONENT: Navigation Bar & Layout Wrapper cho các trang Boundary (Light Theme)
 * File: boundary/_nav.php
 * =========================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controller/TaiKhoanController.php';
require_once __DIR__ . '/../model/NhanVien.php';
require_once __DIR__ . '/../utils/Formatter.php';

$currentUser = TaiKhoanController::getCurrentUser();
$currentRole = $currentUser['vai_tro'] ?? 'NHAN_VIEN';
$currentFile = basename($_SERVER['PHP_SELF']);

// Lấy thông tin chi tiết nhân viên của tài khoản đang đăng nhập
$staffProfile = null;
if (!empty($currentUser['id'])) {
    try {
        $nhanVienModel = new NhanVien();
        if (!empty($currentUser['nhan_vien_id'])) {
            $staffProfile = $nhanVienModel->layTheoId($currentUser['nhan_vien_id']);
        }
        if (!$staffProfile) {
            $staffProfile = $nhanVienModel->layTheoTaiKhoanId($currentUser['id']);
        }
    } catch (Exception $e) {
        $staffProfile = null;
    }
}

if (!$staffProfile) {
    $staffProfile = [
        'id'            => $currentUser['nhan_vien_id'] ?? null,
        'ma_nv'         => !empty($currentUser['ma_nv']) ? $currentUser['ma_nv'] : 'NV---',
        'ho_ten'        => !empty($currentUser['ho_ten']) ? $currentUser['ho_ten'] : ($currentUser['username'] ?? 'Người dùng'),
        'chuc_vu'       => ($currentRole === 'QUAN_LY') ? 'Giám đốc / Quản lý' : 'Nhân viên lễ tân',
        'ten_dang_nhap' => $currentUser['username'] ?? '',
        'vai_tro'       => $currentRole,
        'so_dien_thoai' => '—',
        'email'         => '—',
        'dia_chi'       => '—',
        'gioi_tinh'     => 'Nam',
        'ngay_sinh'     => null,
        'created_at'    => null
    ];
}

$shortName = Formatter::shortName($staffProfile['ho_ten'] ?? $currentUser['ho_ten'], $currentUser['username'] ?? '');
$initials = Formatter::avatarInitials($staffProfile['ho_ten'] ?? $currentUser['ho_ten'], $currentUser['username'] ?? '');

function renderNavHeader($pageTitle = 'Hệ Thống Quản Lý') {
    global $currentUser, $currentRole, $currentFile, $staffProfile, $shortName, $initials;
    $flash = getFlash();
    ?>
    <!DOCTYPE html>
    <html lang="vi" class="h-full">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($pageTitle) ?> - <?= APP_NAME ?></title>
        <!-- Tailwind CSS CDN -->
        <script src="https://cdn.tailwindcss.com"></script>
        <!-- Lucide Icons CDN -->
        <script src="https://unpkg.com/lucide@latest"></script>
        <!-- Custom CSS -->
        <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    </head>
    <body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col font-sans selection:bg-sky-500 selection:text-white">

        <!-- Top Navigation Bar (Light Theme) -->
        <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200 shadow-sm">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between h-16">
                    
                    <!-- Brand Logo -->
                    <a href="<?= url('index.php') ?>" class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-sky-500 to-indigo-600 flex items-center justify-center text-white shadow-md shadow-sky-500/20">
                            <i data-lucide="dumbbell" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <span class="text-base font-extrabold tracking-tight text-slate-900 flex items-center gap-1.5">
                                GYMFIT <span class="text-sky-600">PRO</span>
                            </span>
                            <span class="text-[10px] text-slate-500 block -mt-1 font-medium">Quản Lý Phòng Gym • Nhóm 3</span>
                        </div>
                    </a>

                    <!-- Main Navigation Links (Desktop) -->
                    <nav class="hidden md:flex items-center space-x-1 text-xs font-semibold">
                        
                        <?php if ($currentRole === 'QUAN_LY'): ?>
                            <a href="<?= url('boundary/ThongKeUI.php') ?>" class="px-3 py-2 rounded-xl transition <?= $currentFile === 'ThongKeUI.php' ? 'bg-sky-50 text-sky-700 font-bold border border-sky-200 shadow-xs' : 'text-slate-600 hover:text-sky-600 hover:bg-slate-100' ?>">
                                <span class="flex items-center gap-1.5"><i data-lucide="bar-chart-3" class="w-4 h-4 text-sky-600"></i>Thống Kê</span>
                            </a>
                            <a href="<?= url('boundary/GoiTapUI.php') ?>" class="px-3 py-2 rounded-xl transition <?= $currentFile === 'GoiTapUI.php' ? 'bg-sky-50 text-sky-700 font-bold border border-sky-200 shadow-xs' : 'text-slate-600 hover:text-sky-600 hover:bg-slate-100' ?>">
                                <span class="flex items-center gap-1.5"><i data-lucide="tag" class="w-4 h-4 text-sky-600"></i>Gói Tập</span>
                            </a>
                            <a href="<?= url('boundary/NhanVienUI.php') ?>" class="px-3 py-2 rounded-xl transition <?= $currentFile === 'NhanVienUI.php' ? 'bg-sky-50 text-sky-700 font-bold border border-sky-200 shadow-xs' : 'text-slate-600 hover:text-sky-600 hover:bg-slate-100' ?>">
                                <span class="flex items-center gap-1.5"><i data-lucide="users" class="w-4 h-4 text-sky-600"></i>Nhân Viên</span>
                            </a>
                            <a href="<?= url('boundary/HoiVienUI.php') ?>" class="px-3 py-2 rounded-xl transition <?= $currentFile === 'HoiVienUI.php' ? 'bg-sky-50 text-sky-700 font-bold border border-sky-200 shadow-xs' : 'text-slate-600 hover:text-sky-600 hover:bg-slate-100' ?>">
                                <span class="flex items-center gap-1.5"><i data-lucide="user-check" class="w-4 h-4 text-sky-600"></i>Hội Viên</span>
                            </a>
                        <?php else: ?>
                            <a href="<?= url('boundary/CheckInUI.php') ?>" class="px-3 py-2 rounded-xl transition <?= $currentFile === 'CheckInUI.php' ? 'bg-sky-50 text-sky-700 font-bold border border-sky-200 shadow-xs' : 'text-slate-600 hover:text-sky-600 hover:bg-slate-100' ?>">
                                <span class="flex items-center gap-1.5"><i data-lucide="scan" class="w-4 h-4 text-sky-600"></i>Check-In</span>
                            </a>
                            <a href="<?= url('boundary/HoiVienUI.php') ?>" class="px-3 py-2 rounded-xl transition <?= $currentFile === 'HoiVienUI.php' ? 'bg-sky-50 text-sky-700 font-bold border border-sky-200 shadow-xs' : 'text-slate-600 hover:text-sky-600 hover:bg-slate-100' ?>">
                                <span class="flex items-center gap-1.5"><i data-lucide="user-check" class="w-4 h-4 text-sky-600"></i>Hội Viên</span>
                            </a>
                            <a href="<?= url('boundary/GiaHanGoiTapUI.php') ?>" class="px-3 py-2 rounded-xl transition <?= $currentFile === 'GiaHanGoiTapUI.php' ? 'bg-sky-50 text-sky-700 font-bold border border-sky-200 shadow-xs' : 'text-slate-600 hover:text-sky-600 hover:bg-slate-100' ?>">
                                <span class="flex items-center gap-1.5"><i data-lucide="calendar-plus" class="w-4 h-4 text-sky-600"></i>Đăng Ký / Gia Hạn</span>
                            </a>
                            <a href="<?= url('boundary/HoaDonUI.php') ?>" class="px-3 py-2 rounded-xl transition <?= $currentFile === 'HoaDonUI.php' ? 'bg-sky-50 text-sky-700 font-bold border border-sky-200 shadow-xs' : 'text-slate-600 hover:text-sky-600 hover:bg-slate-100' ?>">
                                <span class="flex items-center gap-1.5"><i data-lucide="receipt" class="w-4 h-4 text-sky-600"></i>Hóa Đơn</span>
                            </a>
                            <a href="<?= url('boundary/ThanhToanUI.php') ?>" class="px-3 py-2 rounded-xl transition <?= $currentFile === 'ThanhToanUI.php' ? 'bg-sky-50 text-sky-700 font-bold border border-sky-200 shadow-xs' : 'text-slate-600 hover:text-sky-600 hover:bg-slate-100' ?>">
                                <span class="flex items-center gap-1.5"><i data-lucide="credit-card" class="w-4 h-4 text-sky-600"></i>Thanh Toán</span>
                            </a>
                        <?php endif; ?>

                    </nav>

                    <!-- User Account Box (Chỉ hiện tên tóm tắt + Dropdown xem thông tin nhân viên & đăng xuất) -->
                    <div class="relative" id="user-menu-container">
                        <button type="button" 
                                onclick="toggleUserMenu()" 
                                id="user-menu-btn"
                                class="flex items-center gap-2.5 py-1.5 px-3 rounded-2xl border border-slate-200 bg-slate-50/80 hover:bg-slate-100/90 hover:border-slate-300 transition text-slate-700 shadow-xs focus:outline-none focus:ring-2 focus:ring-sky-500/20 cursor-pointer">
                            
                            <!-- Avatar chữ cái đại diện -->
                            <div class="w-7 h-7 rounded-xl bg-gradient-to-tr from-sky-500 to-indigo-600 text-white flex items-center justify-center font-bold text-xs shadow-xs shrink-0">
                                <?= htmlspecialchars($initials) ?>
                            </div>

                            <!-- Chỉ hiện tên tóm tắt của người đăng nhập -->
                            <span class="text-xs font-bold text-slate-800 tracking-tight">
                                <?= htmlspecialchars($shortName) ?>
                            </span>

                            <!-- Mũi tên Dropdown xoay khi mở -->
                            <i data-lucide="chevron-down" id="user-menu-chevron" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200 shrink-0"></i>
                        </button>

                        <!-- Menu Thả Xuống Khi Bấm Chọn Vào Ô Tài Khoản -->
                        <div id="user-dropdown-menu" 
                             class="hidden absolute right-0 mt-2 w-64 bg-white border border-slate-200 rounded-2xl shadow-xl py-1.5 z-50 text-xs animation-dropdown">
                            
                            <!-- Header xem nhanh họ tên đầy đủ & vai trò -->
                            <div class="px-3.5 py-2.5 border-b border-slate-100 bg-slate-50/60 rounded-t-xl">
                                <div class="font-bold text-slate-900 truncate"><?= htmlspecialchars($staffProfile['ho_ten'] ?? $currentUser['ho_ten']) ?></div>
                                <div class="flex items-center justify-between gap-2 mt-1">
                                    <span class="text-[11px] text-slate-500 font-mono">@<?= htmlspecialchars($currentUser['username'] ?? '') ?></span>
                                    <?= Formatter::badgeRole($currentRole) ?>
                                </div>
                            </div>

                            <!-- Danh sách mục chọn -->
                            <div class="p-1 space-y-0.5">
                                <!-- Mục Xem thông tin nhân viên -->
                                <button type="button" 
                                        onclick="openProfileModal()" 
                                        class="w-full flex items-center gap-2.5 px-3 py-2 text-slate-700 hover:text-sky-700 hover:bg-sky-50 rounded-xl transition font-medium text-left cursor-pointer">
                                    <i data-lucide="user-check" class="w-4 h-4 text-sky-600"></i>
                                    <span>Xem thông tin nhân viên</span>
                                </button>

                                <!-- Mục Đổi mật khẩu -->
                                <a href="<?= url('boundary/DoiMatKhauUI.php') ?>" 
                                   class="flex items-center gap-2.5 px-3 py-2 text-slate-700 hover:text-indigo-700 hover:bg-indigo-50 rounded-xl transition font-medium">
                                    <i data-lucide="key-round" class="w-4 h-4 text-indigo-600"></i>
                                    <span>Đổi mật khẩu</span>
                                </a>
                            </div>

                            <!-- Mục Đăng xuất -->
                            <div class="border-t border-slate-100 p-1 mt-0.5">
                                <a href="<?= url('boundary/DangXuatUI.php') ?>" 
                                   class="flex items-center gap-2.5 px-3 py-2 text-rose-600 hover:bg-rose-50 rounded-xl transition font-semibold">
                                    <i data-lucide="log-out" class="w-4 h-4 text-rose-600"></i>
                                    <span>Đăng xuất</span>
                                </a>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </header>

        <!-- Flash Message Banner -->
        <?php if ($flash): ?>
            <div id="flash-alert" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
                <?php 
                $alertColor = 'bg-sky-50 border-sky-200 text-sky-800';
                $alertIcon = 'info';
                if ($flash['type'] === 'success') {
                    $alertColor = 'bg-emerald-50 border-emerald-200 text-emerald-800';
                    $alertIcon = 'check-circle';
                } elseif ($flash['type'] === 'danger' || $flash['type'] === 'error') {
                    $alertColor = 'bg-rose-50 border-rose-200 text-rose-800';
                    $alertIcon = 'alert-triangle';
                } elseif ($flash['type'] === 'warning') {
                    $alertColor = 'bg-amber-50 border-amber-200 text-amber-800';
                    $alertIcon = 'alert-circle';
                }
                ?>
                <div class="p-3.5 rounded-2xl border <?= $alertColor ?> flex items-center justify-between text-xs shadow-sm">
                    <div class="flex items-center gap-2.5 font-medium">
                        <i data-lucide="<?= $alertIcon ?>" class="w-4 h-4 shrink-0"></i>
                        <span><?= htmlspecialchars($flash['message']) ?></span>
                    </div>
                    <button type="button" onclick="document.getElementById('flash-alert').remove()" class="text-slate-400 hover:text-slate-600">
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    </button>
                </div>
            </div>
        <?php endif; ?>

        <!-- Main Content Area -->
        <main class="flex-grow max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <?php
}

function renderNavFooter() {
    global $currentUser, $currentRole, $staffProfile, $initials;
    ?>
        </main>

        <!-- Modal Xem Thông Tin Nhân Viên (Dùng Chung Toàn Hệ Thống) -->
        <div id="modal-profile" class="fixed inset-0 z-50 hidden items-center justify-center p-4 modal-backdrop">
            <div class="bg-white border border-slate-200 rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
                <!-- Header Modal -->
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center border border-sky-100 font-bold">
                            <i data-lucide="id-card" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-sm text-slate-900">Hồ Sơ Nhân Viên</h3>
                            <p class="text-[11px] text-slate-500">Thông tin tài khoản đang đăng nhập</p>
                        </div>
                    </div>
                    <button type="button" onclick="toggleModal('modal-profile')" class="text-slate-400 hover:text-slate-700 p-1 rounded-lg">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <!-- Avatar & Chức Vụ -->
                <div class="flex items-center gap-3.5 bg-slate-50 p-4 rounded-2xl border border-slate-200">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-sky-500 to-indigo-600 text-white flex items-center justify-center font-extrabold text-base shadow-sm shrink-0">
                        <?= htmlspecialchars($initials) ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h4 class="text-sm font-extrabold text-slate-900 truncate"><?= htmlspecialchars($staffProfile['ho_ten'] ?? 'Chưa cập nhật') ?></h4>
                        <div class="text-xs text-sky-600 font-medium truncate"><?= htmlspecialchars($staffProfile['chuc_vu'] ?? 'Nhân viên') ?></div>
                        <div class="mt-1 flex items-center gap-2">
                            <?= Formatter::badgeRole($currentRole) ?>
                            <span class="text-[10px] font-mono text-slate-500 bg-white px-2 py-0.5 rounded-md border border-slate-200">
                                Mã: <?= htmlspecialchars($staffProfile['ma_nv'] ?? '---') ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Bảng Chi Tiết Thông Tin Nhân Viên -->
                <div class="space-y-2 text-xs">
                    <div class="grid grid-cols-2 gap-2">
                        <div class="p-2.5 bg-slate-50/70 rounded-xl border border-slate-200">
                            <span class="text-slate-400 text-[10px] block font-semibold">Tài khoản</span>
                            <span class="font-mono font-bold text-slate-800">@<?= htmlspecialchars($staffProfile['ten_dang_nhap'] ?? $currentUser['username']) ?></span>
                        </div>
                        <div class="p-2.5 bg-slate-50/70 rounded-xl border border-slate-200">
                            <span class="text-slate-400 text-[10px] block font-semibold">Giới tính</span>
                            <span class="font-bold text-slate-800"><?= htmlspecialchars($staffProfile['gioi_tinh'] ?? 'Nam') ?></span>
                        </div>
                    </div>

                    <div class="p-2.5 bg-slate-50/70 rounded-xl border border-slate-200">
                        <span class="text-slate-400 text-[10px] block font-semibold">Số điện thoại</span>
                        <span class="font-medium text-slate-800 flex items-center gap-1.5 mt-0.5">
                            <i data-lucide="phone" class="w-3.5 h-3.5 text-slate-400"></i>
                            <?= htmlspecialchars($staffProfile['so_dien_thoai'] ?? '—') ?>
                        </span>
                    </div>

                    <div class="p-2.5 bg-slate-50/70 rounded-xl border border-slate-200">
                        <span class="text-slate-400 text-[10px] block font-semibold">Email</span>
                        <span class="font-medium text-slate-800 flex items-center gap-1.5 mt-0.5">
                            <i data-lucide="mail" class="w-3.5 h-3.5 text-slate-400"></i>
                            <?= htmlspecialchars($staffProfile['email'] ?? '—') ?>
                        </span>
                    </div>

                    <div class="p-2.5 bg-slate-50/70 rounded-xl border border-slate-200">
                        <span class="text-slate-400 text-[10px] block font-semibold">Địa chỉ liên hệ</span>
                        <span class="font-medium text-slate-800 flex items-center gap-1.5 mt-0.5">
                            <i data-lucide="map-pin" class="w-3.5 h-3.5 text-slate-400"></i>
                            <?= htmlspecialchars($staffProfile['dia_chi'] ?? 'Chưa cập nhật') ?>
                        </span>
                    </div>

                    <div class="p-2.5 bg-slate-50/70 rounded-xl border border-slate-200">
                        <span class="text-slate-400 text-[10px] block font-semibold">Ngày sinh</span>
                        <span class="font-medium text-slate-800 flex items-center gap-1.5 mt-0.5">
                            <i data-lucide="calendar" class="w-3.5 h-3.5 text-slate-400"></i>
                            <?= !empty($staffProfile['ngay_sinh']) ? Formatter::date($staffProfile['ngay_sinh']) : 'Chưa cập nhật' ?>
                        </span>
                    </div>
                </div>

                <!-- Footer Buttons -->
                <div class="pt-3 flex items-center justify-between gap-2 border-t border-slate-100">
                    <a href="<?= url('boundary/DoiMatKhauUI.php') ?>" class="px-3.5 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold text-xs rounded-xl transition flex items-center gap-1.5">
                        <i data-lucide="key-round" class="w-3.5 h-3.5"></i>
                        <span>Đổi mật khẩu</span>
                    </a>
                    <button type="button" onclick="toggleModal('modal-profile')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition">
                        Đóng
                    </button>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <footer class="border-t border-slate-200 bg-white py-4 text-center text-xs text-slate-500 mt-auto">
            <div class="max-w-7xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-2">
                <div><?= APP_NAME ?> &copy; <?= date('Y') ?>. Kiến trúc chuẩn <strong>Boundary - Controller - Model</strong>.</div>
                <div class="text-[11px] text-slate-500 font-medium">Cơ sở dữ liệu MySQL: <code class="text-sky-600 bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200 font-mono">gym_db</code></div>
            </div>
        </footer>

        <!-- Scripts -->
        <script src="<?= asset('js/main.js') ?>"></script>
    </body>
    </html>
    <?php
}
