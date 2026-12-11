<?php
/**
 * =========================================================================
 * GÓI BOUNDARY: Giao diện Đăng Nhập (Light Theme)
 * File: boundary/DangNhapUI.php
 * Chức năng: Form nhập tên đăng nhập và mật khẩu, gửi cho TaiKhoanController
 * Nguồn: Báo cáo nhóm (Mục 1)
 * =========================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controller/TaiKhoanController.php';

// Nếu đã đăng nhập thì tự động chuyển hướng
if (!empty($_SESSION['user_id'])) {
    if (($_SESSION['user_role'] ?? '') === 'QUAN_LY') {
        header("Location: " . url('boundary/ThongKeUI.php'));
    } else {
        header("Location: " . url('boundary/CheckInUI.php'));
    }
    exit;
}

$error = '';
$controller = new TaiKhoanController();

// Xử lý khi người dùng submit form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    try {
        $user = $controller->dangNhap($username, $password);
        if ($user['vai_tro'] === 'QUAN_LY') {
            header("Location: " . url('boundary/ThongKeUI.php'));
        } else {
            header("Location: " . url('boundary/CheckInUI.php'));
        }
        exit;
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="vi" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Nhập - <?= APP_NAME ?></title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Lucide Icons CDN -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body class="bg-gradient-to-br from-slate-50 via-sky-50/50 to-indigo-50/60 text-slate-800 min-h-screen flex items-center justify-center p-4 relative overflow-hidden font-sans">

    <!-- Background Ambient Glow -->
    <div class="absolute -top-40 -left-40 w-96 h-96 bg-sky-400/15 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-40 -right-40 w-96 h-96 bg-indigo-400/15 rounded-full blur-3xl pointer-events-none"></div>

    <div class="w-full max-w-lg relative z-10 space-y-6">
        
        <!-- Brand Header -->
        <div class="text-center space-y-2">
            <div class="inline-flex w-16 h-16 rounded-2xl bg-gradient-to-tr from-sky-500 to-indigo-600 items-center justify-center text-white shadow-xl shadow-sky-500/25 mb-1">
                <i data-lucide="dumbbell" class="w-8 h-8"></i>
            </div>
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-900 flex items-center justify-center gap-2">
                GYMFIT <span class="text-transparent bg-clip-text bg-gradient-to-r from-sky-600 to-indigo-600">PRO</span>
            </h1>
            <p class="text-xs text-slate-500 max-w-sm mx-auto font-medium">
                Hệ thống Quản lý Phòng Gym chuẩn hóa kiến trúc <strong>Boundary – Controller – Model – Data</strong>.
            </p>
        </div>

        <!-- Main Login Card (Light Theme) -->
        <div class="bg-white/90 backdrop-blur-xl border border-slate-200/90 rounded-3xl p-6 sm:p-8 shadow-xl shadow-slate-200/60 space-y-6">
            
            <!-- Error Alert -->
            <?php if (!empty($error)): ?>
                <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs flex items-center gap-2.5 font-medium">
                    <i data-lucide="alert-circle" class="w-4 h-4 shrink-0 text-rose-600"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <!-- Form Đăng Nhập -->
            <form id="form-login" action="DangNhapUI.php" method="POST" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Tên đăng nhập</label>
                    <div class="relative">
                        <i data-lucide="user" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3"></i>
                        <input type="text" name="username" id="login-username" required placeholder="Nhập tên đăng nhập (admin / lananh)..." 
                            class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 transition">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Mật khẩu</label>
                    <div class="relative">
                        <i data-lucide="lock" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3"></i>
                        <input type="password" name="password" id="login-password" required placeholder="Nhập mật khẩu (mặc định: 123456)..." 
                            class="w-full pl-10 pr-10 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 transition">
                        <button type="button" onclick="togglePassword('login-password', 'icon-toggle-password')" class="absolute right-3.5 top-3 text-slate-400 hover:text-slate-600 transition">
                            <i data-lucide="eye" class="w-4 h-4" id="icon-toggle-password"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="w-full py-2.5 px-4 bg-gradient-to-r from-sky-600 to-indigo-600 hover:from-sky-500 hover:to-indigo-500 text-white font-bold text-xs rounded-xl transition shadow-lg shadow-sky-600/25 flex items-center justify-center gap-2">
                    <span>Đăng Nhập Vào Hệ Thống</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
            </form>

            <!-- Divider -->
            <div class="relative flex py-1 items-center">
                <div class="flex-grow border-t border-slate-200"></div>
                <span class="flex-shrink mx-3 text-[10px] uppercase font-bold tracking-wider text-slate-400">Hoặc chọn tài khoản thử nghiệm nhanh</span>
                <div class="flex-grow border-t border-slate-200"></div>
            </div>

            <!-- Quick Demo Login Selection Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                
                <!-- Quick Manager Card -->
                <button type="button" onclick="quickFillLogin('admin', '123456')" class="group p-3.5 rounded-2xl bg-indigo-50/50 border border-indigo-100 hover:border-indigo-300 hover:bg-indigo-50 transition-all text-left flex flex-col justify-between shadow-xs">
                    <div class="flex items-center justify-between mb-2">
                        <div class="w-7 h-7 rounded-lg bg-indigo-600 text-white flex items-center justify-center shadow-xs">
                            <i data-lucide="shield-check" class="w-4 h-4"></i>
                        </div>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-700 border border-indigo-200">QUẢN LÝ</span>
                    </div>
                    <div>
                        <div class="font-bold text-xs text-slate-800 group-hover:text-indigo-600 transition">Trần Đức Quản Lý</div>
                        <div class="text-[11px] text-slate-500">admin • 123456</div>
                    </div>
                    <div class="mt-2 text-[10px] text-indigo-600 font-semibold flex items-center gap-1 group-hover:translate-x-0.5 transition-transform">
                        <span>Đăng nhập quyền Quản lý</span>
                        <i data-lucide="chevron-right" class="w-3 h-3"></i>
                    </div>
                </button>

                <!-- Quick Staff Card -->
                <button type="button" onclick="quickFillLogin('lananh', '123456')" class="group p-3.5 rounded-2xl bg-sky-50/50 border border-sky-100 hover:border-sky-300 hover:bg-sky-50 transition-all text-left flex flex-col justify-between shadow-xs">
                    <div class="flex items-center justify-between mb-2">
                        <div class="w-7 h-7 rounded-lg bg-sky-600 text-white flex items-center justify-center shadow-xs">
                            <i data-lucide="user-check" class="w-4 h-4"></i>
                        </div>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-sky-100 text-sky-700 border border-sky-200">NHÂN VIÊN</span>
                    </div>
                    <div>
                        <div class="font-bold text-xs text-slate-800 group-hover:text-sky-600 transition">Nguyễn Thị Lan Anh</div>
                        <div class="text-[11px] text-slate-500">lananh • 123456</div>
                    </div>
                    <div class="mt-2 text-[10px] text-sky-600 font-semibold flex items-center gap-1 group-hover:translate-x-0.5 transition-transform">
                        <span>Đăng nhập quyền Nhân viên</span>
                        <i data-lucide="chevron-right" class="w-3 h-3"></i>
                    </div>
                </button>

            </div>

        </div>

        <div class="text-center text-[11px] text-slate-400 font-medium">
            Dự án Website Quản Lý Phòng Gym &copy; Nhóm 3. Tương thích XAMPP MySQL.
        </div>
    </div>

    <!-- Scripts -->
    <script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>
