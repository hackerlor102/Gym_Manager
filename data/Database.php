<?php
/**
 * =========================================================================
 * GÓI DATA: Lớp quản lý kết nối và truy vấn Cơ sở dữ liệu MySQL
 * File: data/Database.php
 * Vai trò: Mở và quản lý kết nối tới MySQL, cung cấp hàm truy vấn cho Model
 * Phụ thuộc: Đọc thông số kết nối từ config/config.php
 * =========================================================================
 */

require_once __DIR__ . '/../config/config.php';

class Database {
    private static $instance = null;
    private $pdo = null;

    /**
     * Khởi tạo kết nối PDO có cơ chế tự phục hồi (Self-Healing)
     */
    private function __construct() {
        try {
            // Bước 1: Thử kết nối trực tiếp đến CSDL chỉ định trong config
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => true, // Cho phép dùng lặp lại named parameters và tăng độ tương thích
            ];
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

            // Kiểm tra bảng tài khoản và nạp CSDL mẫu nếu cần
            $this->checkAndInitTables();

        } catch (PDOException $e) {
            // Nếu lỗi 1049 (chưa có database), tự động tạo CSDL và import gym_db.sql
            if ($e->getCode() == 1049 || strpos($e->getMessage(), 'Unknown database') !== false) {
                $this->autoInitDatabase();
            } else {
                $this->renderDbError($e->getMessage());
            }
        }
    }

    /**
     * Kiểm tra và tự động khởi tạo dữ liệu mẫu nếu bảng chưa tồn tại
     */
    private function checkAndInitTables() {
        try {
            $check = $this->pdo->query("SHOW TABLES LIKE 'tai_khoan'")->fetch();
            if (!$check) {
                $this->executeSqlDump();
            } else {
                $count = $this->pdo->query("SELECT COUNT(*) FROM tai_khoan")->fetchColumn();
                if ($count == 0) {
                    $this->executeSqlDump();
                }
            }
        } catch (Exception $e) {
            // Tiếp tục chạy
        }
    }

    /**
     * Tự tạo database trên MySQL Server và import script sql
     */
    private function autoInitDatabase() {
        try {
            $serverDsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=" . DB_CHARSET;
            $serverConn = new PDO($serverDsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            ]);

            $serverConn->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET " . DB_CHARSET . " COLLATE utf8mb4_unicode_ci;");

            // Kết nối lại vào database vừa tạo
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => true,
            ]);

            $this->executeSqlDump();

        } catch (PDOException $ex) {
            $this->renderDbError($ex->getMessage());
        }
    }

    /**
     * Thực thi nạp script data/gym_db.sql
     */
    public function executeSqlDump() {
        $sqlPath = __DIR__ . '/gym_db.sql';
        if (file_exists($sqlPath)) {
            $sql = file_get_contents($sqlPath);
            if (!empty($sql)) {
                $this->pdo->exec($sql);
            }
        }
    }

    /**
     * Singleton Pattern: Lấy thể hiện duy nhất của Database
     * @return Database
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Lấy đối tượng kết nối PDO
     * @return PDO
     */
    public function getConnection() {
        return $this->pdo;
    }

    /**
     * Thực thi câu lệnh SQL với tham số chuẩn bị
     * @return PDOStatement
     */
    public function query($sql, $params = []) {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Lấy tất cả kết quả dạng mảng kết hợp
     * @return array
     */
    public function select($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }

    /**
     * Lấy 1 bản ghi duy nhất
     * @return array|false
     */
    public function selectOne($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetch();
    }

    /**
     * Thêm mới dữ liệu vào bảng
     * @param string $table Tên bảng
     * @param array $data Mảng key-value
     * @return int ID bản ghi vừa thêm
     */
    public function insert($table, $data) {
        $keys = array_keys($data);
        $fields = implode('`, `', $keys);
        $placeholders = ':' . implode(', :', $keys);

        $sql = "INSERT INTO `{$table}` (`{$fields}`) VALUES ({$placeholders})";
        
        $params = [];
        foreach ($data as $key => $val) {
            $params[':' . $key] = $val;
        }

        $this->query($sql, $params);
        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Cập nhật dữ liệu trong bảng
     * @param string $table
     * @param array $data Mảng key-value cần cập nhật
     * @param string $where Điều kiện (vd: "id = :id")
     * @param array $whereParams Mảng tham số cho điều kiện
     * @return int Số dòng bị ảnh hưởng
     */
    public function update($table, $data, $where, $whereParams = []) {
        $setClauses = [];
        $params = [];

        foreach ($data as $key => $val) {
            $setClauses[] = "`{$key}` = :set_{$key}";
            $params[":set_{$key}"] = $val;
        }

        $sql = "UPDATE `{$table}` SET " . implode(', ', $setClauses) . " WHERE {$where}";
        $allParams = array_merge($params, $whereParams);

        $stmt = $this->query($sql, $allParams);
        return $stmt->rowCount();
    }

    /**
     * Xóa dữ liệu trong bảng
     */
    public function delete($table, $where, $whereParams = []) {
        $sql = "DELETE FROM `{$table}` WHERE {$where}";
        $stmt = $this->query($sql, $whereParams);
        return $stmt->rowCount();
    }

    /**
     * Lấy ID vừa insert gần nhất
     */
    public function lastInsertId() {
        return $this->pdo->lastInsertId();
    }

    /**
     * Hiển thị giao diện báo lỗi kết nối CSDL thân thiện
     */
    private function renderDbError($error) {
        die("
        <!DOCTYPE html>
        <html lang='vi'>
        <head>
            <meta charset='UTF-8'>
            <title>Lỗi Kết Nối CSDL MySQL</title>
            <script src='https://cdn.tailwindcss.com'></script>
        </head>
        <body class='bg-slate-950 text-slate-100 min-h-screen flex items-center justify-center p-4 font-sans'>
            <div class='max-w-lg w-full bg-slate-900 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-2xl space-y-4'>
                <div class='flex items-center gap-3 text-rose-400'>
                    <svg class='w-8 h-8 shrink-0' fill='none' stroke='currentColor' viewBox='0 0 24 24'>
                        <path stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'></path>
                    </svg>
                    <h2 class='text-xl font-bold text-white'>Không Thể Kết Nối Đến MySQL (XAMPP)</h2>
                </div>
                <p class='text-xs text-slate-300 leading-relaxed'>
                    Hệ thống không thể kết nối tới cơ sở dữ liệu MySQL tại <code>" . DB_HOST . ":" . DB_PORT . "</code>.
                </p>
                <div class='bg-slate-950/80 p-4 rounded-xl border border-slate-800 space-y-2 text-xs text-slate-300'>
                    <p class='font-bold text-sky-400 uppercase text-[11px] tracking-wider'>Hướng dẫn khắc phục nhanh:</p>
                    <ol class='list-decimal list-inside space-y-1.5 text-slate-400'>
                        <li>Mở phần mềm <strong>XAMPP Control Panel</strong> trên máy tính.</li>
                        <li>Bấm nút <strong class='text-emerald-400'>Start</strong> tại <strong>MySQL</strong> và <strong>Apache</strong>.</li>
                        <li>Tải lại (F5) trang web để hệ thống tự động tạo CSDL <code>" . DB_NAME . "</code>.</li>
                    </ol>
                </div>
                <div class='text-[10px] text-slate-500 font-mono break-all pt-2 border-t border-slate-800'>
                    Lỗi: " . htmlspecialchars($error) . "
                </div>
            </div>
        </body>
        </html>");
    }
}
