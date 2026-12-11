<?php
/**
 * =========================================================================
 * GÓI BOUNDARY: Giao diện Check-In & Check-Out (Light Theme & Gợi Ý Tự Động)
 * File: boundary/CheckInUI.php
 * Chức năng: Check-in/Check-out, tìm kiếm nhanh mã hội viên có gợi ý tự động
 * Nguồn: Báo cáo nhóm (Mục 8)
 * =========================================================================
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controller/TaiKhoanController.php';
require_once __DIR__ . '/../controller/CheckInController.php';
require_once __DIR__ . '/../controller/HoiVienController.php';
require_once __DIR__ . '/../utils/Formatter.php';
require_once __DIR__ . '/_nav.php';

// Chỉ nhân viên mới có quyền thực hiện check-in hội viên
TaiKhoanController::requireRole('NHAN_VIEN');

$checkInController = new CheckInController();
$hoiVienController = new HoiVienController();

$action = $_POST['action'] ?? '';
$nhanVienId = $_SESSION['nhan_vien_id'] ?? null;

// Xử lý check-in hoặc check-out
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'check_in') {
        $query = $_POST['query'] ?? '';
        try {
            $checkInController->xacNhanCheckIn($query, $nhanVienId);
            header("Location: " . url('boundary/CheckInUI.php'));
            exit;
        } catch (Exception $e) {
            setFlash($e->getMessage(), 'danger');
        }
    } elseif ($action === 'check_out') {
        $checkInId = (int)($_POST['check_in_id'] ?? 0);
        try {
            $checkInController->xacNhanCheckOut($checkInId);
            header("Location: " . url('boundary/CheckInUI.php'));
            exit;
        } catch (Exception $e) {
            setFlash($e->getMessage(), 'danger');
        }
    }
}

$dsHomNay = $checkInController->layLichSuHomNay();
// Lấy toàn bộ danh sách hội viên kèm gói tập để phục vụ gợi ý tìm kiếm tức thì phía Client
$dsHoiVienGoiY = $hoiVienController->layDanhSach();

renderNavHeader("Kiểm Tra Check-In Hội Viên");
?>

<div class="space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 flex items-center gap-2">
                <i data-lucide="scan" class="w-6 h-6 text-sky-600"></i>
                <span>Quầy Check-In & Check-Out Cửa Ra Vào</span>
            </h1>
            <p class="text-xs text-slate-500 font-medium">Ghi nhận lượt tập, kiểm tra hạn gói và gợi ý mã hội viên tức thì hôm nay: <strong><?= date('d/m/Y') ?></strong></p>
        </div>
        <div class="text-xs bg-white border border-slate-200 rounded-2xl px-4 py-2 flex items-center gap-3 shadow-xs">
            <span class="text-slate-500 font-medium">Tổng lượt hôm nay:</span>
            <span class="text-sm font-extrabold text-sky-600"><?= count($dsHomNay) ?> lượt</span>
        </div>
    </div>

    <!-- Quick Check-in Scanner Form with Interactive Autocomplete Dropdown -->
    <div class="bg-gradient-to-r from-sky-50 via-white to-indigo-50 border border-sky-100 rounded-3xl p-6 sm:p-8 shadow-sm">
        <form id="form-checkin" action="CheckInUI.php" method="POST" class="max-w-2xl mx-auto space-y-3 relative">
            <input type="hidden" name="action" value="check_in">
            
            <div class="text-center space-y-1">
                <label for="input-query" class="block font-bold text-sm text-slate-800">
                    Nhập Mã Thẻ Hội Viên, Số Điện Thoại hoặc Họ Tên
                </label>
                <p class="text-[11px] text-slate-500">Hệ thống sẽ tự động hiển thị gợi ý các hội viên tương đương khi bạn gõ phím</p>
            </div>

            <!-- Input & Autocomplete Container -->
            <div class="relative">
                <div class="flex items-center gap-2">
                    <div class="relative flex-grow">
                        <i data-lucide="scan-line" class="w-5 h-5 text-sky-600 absolute left-4 top-3.5"></i>
                        <input type="text" name="query" id="input-query" required autofocus autocomplete="off"
                            placeholder="Gõ mã (HV001...), SĐT (09...), hoặc tên học viên..."
                            class="w-full pl-12 pr-10 py-3 bg-white border-2 border-slate-200 rounded-2xl text-sm font-semibold text-slate-900 placeholder-slate-400 focus:outline-none focus:border-sky-500 focus:ring-4 focus:ring-sky-500/10 shadow-xs transition">
                        
                        <!-- Clear button -->
                        <button type="button" id="btn-clear-query" class="hidden absolute right-3.5 top-3.5 text-slate-400 hover:text-slate-600">
                            <i data-lucide="x-circle" class="w-4 h-4"></i>
                        </button>
                    </div>

                    <button type="submit" class="py-3 px-6 bg-gradient-to-r from-sky-600 to-indigo-600 hover:from-sky-500 hover:to-indigo-500 text-white font-extrabold text-xs rounded-2xl transition shadow-lg shadow-sky-600/25 flex items-center gap-2 shrink-0">
                        <i data-lucide="arrow-right-circle" class="w-5 h-5"></i>
                        <span>Xác Nhận Vào</span>
                    </button>
                </div>

                <!-- Floating Live Autocomplete Dropdown List -->
                <div id="autocomplete-box" class="hidden absolute left-0 right-0 top-full mt-1.5 bg-white border border-slate-200 rounded-2xl shadow-xl z-50 overflow-hidden divide-y divide-slate-100 max-h-72 overflow-y-auto">
                    <!-- Dynamic items rendered by JavaScript -->
                </div>
            </div>

            <!-- Fast-click quick badges -->
            <div class="flex flex-wrap items-center justify-center gap-2 pt-1 text-[11px] text-slate-500">
                <span class="font-medium">Hội viên mẫu thử nhanh:</span>
                <?php 
                $demoQuick = array_slice($dsHoiVienGoiY, 0, 4);
                foreach ($demoQuick as $dq): 
                ?>
                    <button type="button" onclick="selectMemberCode('<?= htmlspecialchars($dq['ma_hv']) ?>')" class="px-2 py-0.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:border-sky-400 hover:text-sky-600 font-mono transition shadow-2xs">
                        <?= htmlspecialchars($dq['ma_hv']) ?> (<?= htmlspecialchars($dq['ho_ten']) ?>)
                    </button>
                <?php endforeach; ?>
            </div>
        </form>
    </div>

    <!-- Bảng Lịch Sử Check-In Trong Ngày (Light Theme) -->
    <div class="bg-white border border-slate-200 rounded-3xl overflow-hidden shadow-xs space-y-4 p-5 sm:p-6">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <i data-lucide="clock" class="w-4 h-4 text-sky-600"></i>
                <span>Lịch Sử Lượt Vào / Ra Hôm Nay</span>
            </h2>
            <span class="text-[11px] text-slate-400 font-medium">Cập nhật theo thời gian thực</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px] tracking-wider">
                    <tr>
                        <th class="py-3 px-4">Hội Viên</th>
                        <th class="py-3 px-4">Thời Gian Vào</th>
                        <th class="py-3 px-4">Thời Gian Ra</th>
                        <th class="py-3 px-4">Trạng Thái Gói</th>
                        <th class="py-3 px-4">Ghi Chú</th>
                        <th class="py-3 px-4">Nhân Viên Trực</th>
                        <th class="py-3 px-4 text-right">Hành Động</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($dsHomNay)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-10 text-slate-400">
                                <i data-lucide="inbox" class="w-8 h-8 mx-auto mb-1 text-slate-300"></i>
                                <span>Hôm nay chưa có lượt check-in nào.</span>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($dsHomNay as $log): ?>
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-4 font-bold text-slate-900">
                                    <div><?= htmlspecialchars($log['ten_hoi_vien']) ?></div>
                                    <div class="text-[10px] text-slate-500 font-mono font-normal">
                                        <span class="text-sky-600 font-bold"><?= htmlspecialchars($log['ma_hv']) ?></span> • <?= htmlspecialchars($log['so_dien_thoai']) ?>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 font-mono font-bold text-emerald-600">
                                    <?= date('H:i:s', strtotime($log['thoi_gian_vao'])) ?>
                                </td>
                                <td class="py-3.5 px-4 font-mono">
                                    <?php if (!empty($log['thoi_gian_ra'])): ?>
                                        <span class="text-slate-600 font-medium"><?= date('H:i:s', strtotime($log['thoi_gian_ra'])) ?></span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-1.5 text-[10px] text-amber-700 font-bold px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200 shadow-2xs">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                            Đang trong phòng tập
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-4">
                                    <?php if ($log['hop_le']): ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Hợp Lệ</span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Không Hợp Lệ</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-4 text-slate-600 text-[11px] max-w-xs truncate font-medium">
                                    <?= htmlspecialchars($log['ghi_chu'] ?? '—') ?>
                                </td>
                                <td class="py-3.5 px-4 text-slate-500">
                                    <?= htmlspecialchars($log['ten_nhan_vien']) ?>
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <?php if (empty($log['thoi_gian_ra'])): ?>
                                        <form action="CheckInUI.php" method="POST" class="inline">
                                            <input type="hidden" name="action" value="check_out">
                                            <input type="hidden" name="check_in_id" value="<?= $log['id'] ?>">
                                            <button type="submit" class="px-3 py-1 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 hover:text-slate-900 transition font-bold text-[11px] border border-slate-200 shadow-2xs">
                                                <span>Check-Out</span>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-slate-400 text-[10px]">Đã kết thúc</span>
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

<!-- Client-side Autocomplete Data & Logic -->
<script>
    // Dữ liệu danh sách hội viên phục vụ tìm kiếm gợi ý tức thời
    const membersData = <?= json_encode(array_map(function($m) {
        $soNgay = (int)($m['so_ngay_con_lai'] ?? -999);
        $conHan = ($soNgay >= 0 && ($m['trang_thai_thanh_toan'] ?? '') === 'DA_THANH_TOAN');
        return [
            'ma_hv' => $m['ma_hv'],
            'ho_ten' => $m['ho_ten'],
            'so_dien_thoai' => $m['so_dien_thoai'],
            'ten_goi' => $m['ten_goi'] ?? 'Chưa đăng ký gói',
            'so_ngay' => $soNgay,
            'con_han' => $conHan
        ];
    }, $dsHoiVienGoiY), JSON_UNESCAPED_UNICODE) ?>;

    const inputQuery = document.getElementById('input-query');
    const boxDropdown = document.getElementById('autocomplete-box');
    const btnClear = document.getElementById('btn-clear-query');

    function selectMemberCode(code) {
        inputQuery.value = code;
        boxDropdown.classList.add('hidden');
        if (btnClear) btnClear.classList.remove('hidden');
        inputQuery.focus();
    }

    if (inputQuery && boxDropdown) {
        inputQuery.addEventListener('input', function() {
            const raw = this.value.trim().toLowerCase();
            if (btnClear) {
                if (raw.length > 0) btnClear.classList.remove('hidden');
                else btnClear.classList.add('hidden');
            }

            if (raw.length === 0) {
                boxDropdown.innerHTML = '';
                boxDropdown.classList.add('hidden');
                return;
            }

            // Lọc ra các hội viên khớp với mã, tên hoặc số điện thoại
            const matches = membersData.filter(m => 
                m.ma_hv.toLowerCase().includes(raw) ||
                m.ho_ten.toLowerCase().includes(raw) ||
                m.so_dien_thoai.includes(raw)
            ).slice(0, 8); // Lấy tối đa 8 kết quả phù hợp nhất

            if (matches.length === 0) {
                boxDropdown.innerHTML = `
                    <div class="p-3 text-center text-xs text-slate-400">
                        Không tìm thấy mã hoặc hội viên nào khớp với "<strong>${escapeHtml(raw)}</strong>"
                    </div>
                `;
                boxDropdown.classList.remove('hidden');
                return;
            }

            let html = '';
            matches.forEach(item => {
                const badgeStatus = item.con_han 
                    ? `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Còn ${item.so_ngay} ngày</span>`
                    : `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Hết hạn / Chưa ĐK</span>`;

                html += `
                    <div onclick="selectMemberCode('${escapeHtml(item.ma_hv)}')" 
                         class="p-3 hover:bg-sky-50/70 cursor-pointer transition flex items-center justify-between text-xs">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-xl bg-sky-100 text-sky-700 flex items-center justify-center font-bold text-xs">
                                ${escapeHtml(item.ho_ten.charAt(0))}
                            </div>
                            <div>
                                <div class="font-bold text-slate-800">
                                    <span class="font-mono text-sky-600 bg-sky-50 px-1.5 py-0.5 rounded border border-sky-200 font-extrabold mr-1">${escapeHtml(item.ma_hv)}</span>
                                    ${escapeHtml(item.ho_ten)}
                                </div>
                                <div class="text-[11px] text-slate-500 font-medium mt-0.5">
                                    SĐT: ${escapeHtml(item.so_dien_thoai)} • Gói: ${escapeHtml(item.ten_goi)}
                                </div>
                            </div>
                        </div>
                        <div class="text-right shrink-0 ml-2">
                            ${badgeStatus}
                            <div class="text-[10px] text-sky-600 font-semibold mt-1">Bấm để chọn &rarr;</div>
                        </div>
                    </div>
                `;
            });

            boxDropdown.innerHTML = html;
            boxDropdown.classList.remove('hidden');
        });

        // Ẩn dropdown khi click ra ngoài
        document.addEventListener('click', function(e) {
            if (!inputQuery.contains(e.target) && !boxDropdown.contains(e.target)) {
                boxDropdown.classList.add('hidden');
            }
        });

        if (btnClear) {
            btnClear.addEventListener('click', function() {
                inputQuery.value = '';
                boxDropdown.classList.add('hidden');
                btnClear.classList.add('hidden');
                inputQuery.focus();
            });
        }
    }

    function escapeHtml(text) {
        if (!text) return '';
        return text.toString()
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }
</script>

<?php renderNavFooter(); ?>
