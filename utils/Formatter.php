<?php
/**
 * =========================================================================
 * GÓI UTILS: Tiện ích định dạng hiển thị dữ liệu
 * File: utils/Formatter.php
 * Vai trò: Định dạng ngày dd/mm/yyyy, tiền tệ VNĐ, badge trạng thái HTML
 * =========================================================================
 */

class Formatter {
    /**
     * Định dạng số tiền sang chuẩn Việt Nam Đồng (vd: 1.200.000 đ)
     */
    public static function currency($amount) {
        if ($amount === null || $amount === '') return '0 đ';
        return number_format((float)$amount, 0, ',', '.') . ' đ';
    }

    /**
     * Định dạng ngày sang dd/mm/yyyy
     */
    public static function date($dateStr) {
        if (empty($dateStr) || $dateStr === '0000-00-00') return '—';
        $timestamp = strtotime($dateStr);
        if (!$timestamp) return htmlspecialchars($dateStr);
        return date('d/m/Y', $timestamp);
    }

    /**
     * Định dạng ngày giờ sang dd/mm/yyyy HH:ii:ss
     */
    public static function dateTime($dateTimeStr) {
        if (empty($dateTimeStr) || $dateTimeStr === '0000-00-00 00:00:00') return '—';
        $timestamp = strtotime($dateTimeStr);
        if (!$timestamp) return htmlspecialchars($dateTimeStr);
        return date('d/m/Y H:i', $timestamp);
    }

    /**
     * Badge HTML hiển thị vai trò người dùng (Light Theme)
     */
    public static function badgeRole($role) {
        if ($role === 'QUAN_LY') {
            return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 shadow-sm">Quản Lý</span>';
        }
        return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-sky-50 text-sky-700 border border-sky-200 shadow-sm">Nhân Viên</span>';
    }

    /**
     * Badge HTML hiển thị trạng thái hoạt động (Light Theme)
     */
    public static function badgeStatus($status) {
        switch ($status) {
            case 'HOAT_DONG':
                return '<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Hoạt động</span>';
            case 'HET_HAN':
                return '<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200"><span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>Hết hạn</span>';
            case 'TAM_KHOA':
            case 'NGUNG_HOAT_DONG':
                return '<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>Tạm ngưng</span>';
            default:
                return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">' . htmlspecialchars($status) . '</span>';
        }
    }

    /**
     * Badge HTML hiển thị trạng thái thanh toán (Light Theme)
     */
    public static function badgePayment($status) {
        if ($status === 'DA_THANH_TOAN') {
            return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 shadow-sm">Đã thanh toán</span>';
        }
        return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200 shadow-sm">Chưa thanh toán</span>';
    }

    /**
     * Định dạng tên phương thức thanh toán
     */
    public static function paymentMethod($method) {
        switch ($method) {
            case 'TIEN_MAT': return 'Tiền mặt';
            case 'CHUYEN_KHOAN': return 'Chuyển khoản (QR)';
            case 'THE': return 'Quẹt thẻ máy POS';
            default: return $method;
        }
    }

    /**
     * Lấy tên tóm tắt ngắn gọn của người dùng (vd: Nguyễn Thị Lan Anh -> Lan Anh, Trần Quốc Bảo -> Quốc Bảo)
     */
    public static function shortName($fullName, $username = '') {
        $name = trim((string)$fullName);
        if (empty($name) || strtolower($name) === 'người dùng') {
            return !empty($username) ? ucfirst($username) : 'Tài khoản';
        }
        $parts = preg_split('/\s+/', $name);
        $count = count($parts);
        if ($count <= 2) {
            return $name;
        }
        return $parts[$count - 2] . ' ' . $parts[$count - 1];
    }

    /**
     * Lấy chữ cái viết tắt đại diện (Initials) cho Avatar (vd: Lan Anh -> LA, Quốc Bảo -> QB, Admin -> AD)
     */
    public static function avatarInitials($fullName, $username = '') {
        $short = self::shortName($fullName, $username);
        $parts = preg_split('/\s+/', $short);
        if (count($parts) >= 2) {
            return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
        }
        return mb_strtoupper(mb_substr($short, 0, 2));
    }
}
