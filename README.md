# Gym_Manager
## 1.Sơ đồ thư mục
gym-management/
├── boundary/ lớp biên – giao diện (*.php)

├── controller/ lớp điều khiển (*.php)

├── model/ lớp dữ liệu / entity (*.php)

├── data/ Database.php, gym_db.sql

├── config/ config.php

├── utils/ Validator, Formatter,

│ ExcelExporter

└── public/

├── css/

├── js/

└── images/

Dự án được thiết kế chuẩn hóa theo **Biểu đồ gói (Package Diagram)** với kiến trúc phân tách trách nhiệm chặt chẽ:
- **Boundary (`/boundary/`)**: Lớp biên (Giao diện người dùng) – Tiếp nhận tương tác, hiển thị dữ liệu và gửi yêu cầu tới Controller.
- **Controller (`/controller/`)**: Lớp điều khiển – Tiếp nhận yêu cầu, kiểm tra tính hợp lệ dữ liệu qua `Utils`, điều phối logic nghiệp vụ bằng cách gọi `Model`, và trả kết quả về `Boundary`.
- **Model (`/model/`)**: Lớp thực thể dữ liệu – Mỗi file tương ứng với một bảng trong CSDL, chịu trách nhiệm đọc/ghi dữ liệu của chính nó thông qua `Data`.
- **Data (`/data/`)**: Lớp kết nối và truy vấn CSDL – Đọc cấu hình từ `Config`, quản lý kết nối PDO tới MySQL server và cung cấp các hàm truy vấn.
- **Config (`/config/`)**: Chứa thông số môi trường (Host, CSDL, Port, User, Password) độc lập với mã nguồn.
- **Utils (`/utils/`)**: Các hàm tiện ích dùng chung (Kiểm tra dữ liệu, định dạng tiền tệ/ngày tháng, xuất báo cáo Excel).
- **Public (`/public/`)**: Tài nguyên tĩnh gồm CSS, JavaScript và hình ảnh/logo.
- **MySQL (`gym_db`)**: Cơ sở dữ liệu thực tế lưu trữ toàn bộ dữ liệu nghiệp vụ.

```
Luồng phụ thuộc: Boundary ──► Controller ──► Model ──► Data ──► MySQL (gym_db)
                     │              │           │
                     ▼              ▼           ▼
                   Public         Utils       Config
```

## 2. BẢNG CHI TIẾT CHỨC NĂNG CỦA TỪNG FILE 
### 2.1. Gói Boundary (`/boundary/` – Lớp biên / Giao diện người dùng)

| STT | Tên File | Loại | Vai Trò & Chức Năng Chi Tiết |
| :---: | :--- | :---: | :--- |
| 0 | `_nav.php` | `.php` | Thanh điều hướng chung (Navbar & Footer Light Theme): Hiển thị tên tóm tắt của người đăng nhập (ví dụ: "Quản Lý", "Lan Anh", "Quốc Bảo") kèm avatar đại diện; khi bấm vào ô tài khoản sẽ mở menu dropdown cho phép **Xem thông tin nhân viên** (mở popup hồ sơ nhân sự đầy đủ), **Đổi mật khẩu** và **Đăng xuất**. |
| 1 | `DangNhapUI.php` | `.php` | Giao diện đăng nhập hệ thống (Giao diện sáng): Form nhập tên đăng nhập và mật khẩu, gửi dữ liệu cho `TaiKhoanController::dangNhap()`, hiển thị thông báo lỗi/thành công, tích hợp các nút bấm đăng nhập nhanh thử nghiệm (Quản lý / Nhân viên). |
| 2 | `DangXuatUI.php` | `.php` | Xử lý đăng xuất: Hủy toàn bộ session phiên làm việc an toàn thông qua `TaiKhoanController::dangXuat()` và chuyển hướng về màn hình đăng nhập `DangNhapUI.php`. |
| 3 | `DoiMatKhauUI.php` | `.php` | Giao diện đổi mật khẩu (Giao diện sáng): Nhận mật khẩu cũ, mật khẩu mới và xác nhận mật khẩu mới; gửi cho `TaiKhoanController::doiMatKhau()`. |
| 4 | `NhanVienUI.php` | `.php` | Giao diện quản lý nhân viên (Dành riêng cho Quản lý): Xem danh sách nhân viên, tìm kiếm theo tên/SĐT/tài khoản, thêm nhân sự, sửa thông tin nhân viên, khóa/mở khóa tài khoản nhân viên. Bảo vệ tài khoản gốc `admin` không thể bị sửa/khóa/hạ quyền; hỗ trợ cấp quyền Quản lý (`QUAN_LY`) hoặc về Nhân viên (`NHAN_VIEN`) cho các tài khoản khác. |
| 5 | `HoiVienUI.php` | `.php` | Giao diện quản lý hội viên phân quyền theo vai trò: **Quản lý** xem danh sách, tra cứu, xem tình trạng gói tập & lịch sử giao dịch; **Nhân viên** thêm mới, cập nhật thông tin, tra cứu và liên kết nhanh sang Đăng ký/Gia hạn gói tập. |
| 6 | `GiaHanGoiTapUI.php` | `.php` | Giao diện gia hạn & đăng ký gói tập (Dành riêng cho Nhân viên): Chọn hội viên, chọn gói tập gym, tự động tính toán cộng dồn hạn sử dụng nối tiếp gói cũ, xuất hóa đơn và chuyển tiếp sang quầy thanh toán. |
| 7 | `GoiTapUI.php` | `.php` | Giao diện quản lý danh mục gói tập (Dành riêng cho Quản lý): Xem, thêm mới, cập nhật (sửa tên, giá, thời hạn, mô tả, trạng thái) và xóa/ngừng hoạt động gói tập. |
| 8 | `CheckInUI.php` | `.php` | Giao diện kiểm tra lượt vào/ra tại quầy lễ tân (Dành riêng cho Nhân viên): Thanh tìm kiếm gợi ý Auto-complete / Live Search theo Mã, Tên, SĐT; tự động kiểm tra hạn gói, đóng phiên cũ nếu chưa checkout, ghi nhận giờ vào và Check-out nhanh. |
| 9 | `HoaDonUI.php` | `.php` | Giao diện quản lý hóa đơn (Dành riêng cho Nhân viên): Bảng danh sách hóa đơn theo ngày và trạng thái, bộ lọc tìm kiếm, lập hóa đơn dịch vụ ngoài gói, xem chi tiết hóa đơn và in hóa đơn chuẩn. |
| 10 | `ThanhToanUI.php` | `.php` | Giao diện quầy thu ngân & xác nhận thanh toán (Dành riêng cho Nhân viên): Xem danh sách hóa đơn chờ thu tiền, chọn hình thức thanh toán (Tiền mặt, QR ngân hàng, Thẻ POS), xác nhận thu tiền và tự động kích hoạt gói tập. |
| 11 | `ThongKeUI.php` | `.php` | Giao diện báo cáo thống kê (Dành riêng cho Quản lý): Gồm 2 mục tách biệt **Thống Kê Doanh Thu** và **Thống Kê Hội Viên** theo khoảng thời gian, hỗ trợ xuất file Excel riêng cho từng mục. |

---

### 2.2. Gói Controller (`/controller/` – Lớp điều khiển nghiệp vụ)

| STT | Tên File | Loại | Vai Trò & Chức Năng Chi Tiết |
| :---: | :--- | :---: | :--- |
| 12 | `TaiKhoanController.php` | `.php` | Tiếp nhận và điều phối xác thực đăng nhập, đăng xuất, đổi mật khẩu; quản lý Middleware phân quyền truy cập (`requireLogin()`, `requireRole()`) và cung cấp thông tin người dùng hiện tại (`getCurrentUser()`). |
| 13 | `HoiVienController.php` | `.php` | Tiếp nhận yêu cầu xem danh sách, lọc, thêm mới hội viên, cập nhật thông tin hội viên, tra cứu nhanh hội viên qua mã thẻ/SĐT, và lấy lịch sử giao dịch của hội viên. |
| 14 | `NhanVienController.php` | `.php` | Xử lý nghiệp vụ quản lý nhân sự: Xem danh sách nhân viên, thêm nhân viên mới (đồng thời tự động tạo tài khoản đăng nhập tương ứng), sửa thông tin, và khóa/mở khóa tài khoản nhân viên. |
| 15 | `GoiTapController.php` | `.php` | Điều phối danh mục gói tập: Lấy danh sách gói tập còn hoạt động, thêm gói tập mới, cập nhật bảng giá/thời hạn, và ngừng kinh doanh gói tập. |
| 16 | `DangKyGoiTapController.php` | `.php` | Xử lý logic nghiệp vụ đăng ký & gia hạn gói: Tính toán ngày bắt đầu và ngày kết thúc (cộng nối tiếp nếu gia hạn gói cũ còn hạn), tạo bản ghi `PhieuDangKyGoiTap`, và tự động khởi tạo `HoaDon` cùng `ChiTietHoaDon` ở trạng thái chờ thanh toán. |
| 17 | `CheckInController.php` | `.php` | Xử lý xác nhận lượt vào của hội viên: Tra cứu thông tin hội viên, kiểm tra xem hội viên có đang ở trong phòng tập hay không, kiểm tra gói tập còn hạn hay đã hết hạn, ghi nhận lượt vào vào `LichSuCheckIn`, và xử lý check-out ghi nhận giờ ra. |
| 18 | `HoaDonController.php` | `.php` | Điều phối xem danh sách hóa đơn theo khoảng thời gian/trạng thái, lấy chi tiết các dòng hàng của hóa đơn, lập hóa đơn mua dịch vụ bổ trợ, và chuẩn bị dữ liệu hóa đơn để in ấn. |
| 19 | `ThanhToanController.php` | `.php` | Xử lý xác nhận thanh toán: Kiểm tra tính hợp lệ của hóa đơn, lưu bản ghi `GiaoDichThanhToan`, cập nhật trạng thái `HoaDon` thành `DA_THANH_TOAN`, và kích hoạt trạng thái hoạt động của phiếu đăng ký gói tập. |
| 20 | `ThongKeController.php` | `.php` | Tính toán số liệu thống kê tổng doanh thu, số hội viên mới, tổng lượt check-in, phân tích doanh thu theo từng gói tập và phương thức thanh toán, gọi `ExcelExporter` để xuất báo cáo ra file Excel. |

---

### 2.4. Gói Data (`/data/` – Kết nối và Cơ sở dữ liệu)

| STT | Tên File | Loại | Vai Trò & Chức Năng Chi Tiết |
| :---: | :--- | :---: | :--- |
| 31 | `Database.php` | `.php` | Lớp quản lý kết nối MySQL qua PDO (mẫu thiết kế Singleton). Có cơ chế **Tự phục hồi (Self-Healing)**: Tự động khởi tạo database `gym_db` và import file `gym_db.sql` nếu chưa có. Cung cấp các hàm truy vấn tiện ích: `query()`, `select()`, `selectOne()`, `insert()`, `update()`, `delete()`. |
| 32 | `gym_db.sql` | `.sql` | Script SQL định nghĩa cấu trúc 10 bảng dữ liệu có ràng buộc khóa ngoại (Foreign Keys) toàn vẹn, đi kèm dữ liệu mẫu ban đầu (tài khoản mẫu, nhân viên, hội viên, gói tập, dịch vụ, hóa đơn, lịch sử check-in). |

---

### 2.5. Gói Config (`/config/` – Cấu hình môi trường)

| STT | Tên File | Loại | Vai Trò & Chức Năng Chi Tiết |
| :---: | :--- | :---: | :--- |
| 33 | `config.php` | `.php` | Tách biệt các thông số kết nối (`DB_HOST`, `DB_PORT`, `DB_NAME` = `gym_db`, `DB_USER`, `DB_PASS`) và cấu hình hệ thống (`BASE_URL`, helper `url()`, helper `asset()`, flash session messages) khỏi mã nguồn nghiệp vụ. |

---
