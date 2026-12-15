<?php
/**
 * =========================================================================
 * GÓI UTILS: Tiện ích kiểm tra tính hợp lệ của dữ liệu (Validation)
 * File: utils/Validator.php
 * Vai trò: Kiểm tra dữ liệu nhập: không rỗng, đúng SĐT, email, ngày, mật khẩu
 * =========================================================================
 */

class Validator {
    /**
     * Làm sạch chuỗi đầu vào (XSS Protection)
     */
    public static function clean($data) {
        if (is_array($data)) {
            return array_map([self::class, 'clean'], $data);
        }
        return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Kiểm tra trường không được để trống
     */
    public static function required($value) {
        return trim((string)$value) !== '';
    }

    /**
     * Kiểm tra định dạng Email
     */
    public static function isEmail($email) {
        if (empty($email)) return true; // Cho phép rỗng nếu là tùy chọn
        return (bool)filter_var($email, FILTER_VALIDATE_EMAIL);
    }

    /**
     * Kiểm tra định dạng Số điện thoại Việt Nam (10 số, bắt đầu bằng 03, 05, 07, 08, 09)
     */
    public static function isPhone($phone) {
        $phone = preg_replace('/[^0-9]/', '', (string)$phone);
        return (bool)preg_match('/^(0[3|5|7|8|9])[0-9]{8}$/', $phone);
    }

    /**
     * Kiểm tra định dạng ngày (YYYY-MM-DD hoặc DD/MM/YYYY)
     */
    public static function isDate($date) {
        if (empty($date)) return false;
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if ($d && $d->format('Y-m-d') === $date) {
            return true;
        }
        $d2 = DateTime::createFromFormat('d/m/Y', $date);
        return ($d2 && $d2->format('d/m/Y') === $date);
    }

    /**
     * Kiểm tra độ dài tối thiểu
     */
    public static function minLength($value, $min) {
        return mb_strlen(trim((string)$value)) >= $min;
    }

    /**
     * Kiểm tra hai giá trị có khớp nhau không (dùng cho xác nhận mật khẩu)
     */
    public static function isMatch($val1, $val2) {
        return (string)$val1 === (string)$val2;
    }

    /**
     * Kiểm tra giá trị là số dương
     */
    public static function isPositiveNumber($val) {
        return is_numeric($val) && (float)$val >= 0;
    }
}
