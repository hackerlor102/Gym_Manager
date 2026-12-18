# GYMFIT PRO – HỆ THỐNG WEBSITE QUẢN LÝ PHÒNG GYM (NHÓM 3)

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

## 2. BẢNG CHI TIẾT CHỨC NĂNG CỦA TỪNG FILE (40 MỤC THEO THIẾT KẾ)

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

### 2.3. Gói Model (`/model/` – Lớp thực thể dữ liệu)

| STT | Tên File | Loại | Vai Trò & Chức Năng Chi Tiết |
| :---: | :--- | :---: | :--- |
| 21 | `TaiKhoan.php` | `.php` | Thực thể tài khoản đăng nhập: Quản lý các trường `ten_dang_nhap`, `mat_khau`, `vai_tro` (`QUAN_LY`, `NHAN_VIEN`), `trang_thai` (`HOAT_DONG`, `NGUNG_HOAT_DONG`). Thực hiện kiểm tra mật khẩu (hỗ trợ hash bcrypt lẫn demo), đổi mật khẩu, cấp mới tài khoản. |
| 22 | `NhanVien.php` | `.php` | Thực thể nhân viên: Quản lý thông tin `ma_nv`, `ho_ten`, `ngay_sinh`, `gioi_tinh`, `email`, `so_dien_thoai`, `dia_chi`, `chuc_vu`, `tai_khoan_id`. Đọc/ghi thông tin nhân viên liên kết với bảng tài khoản. |
| 23 | `HoiVien.php` | `.php` | Thực thể hội viên: Quản lý thông tin `ma_hv`, `ho_ten`, `ngay_sinh`, `gioi_tinh`, `so_dien_thoai`, `email`, `dia_chi`, `ngay_tham_gia`, `trang_thai`. Truy vấn thông tin gói tập hiện tại đang sử dụng và số ngày còn lại. |
| 24 | `GoiTap.php` | `.php` | Thực thể gói tập: Quản lý danh mục gói tập (`ma_goi`, `ten_goi`, `gia_tien`, `thoi_han`, `mo_ta`, `trang_thai`). Thực hiện truy vấn danh sách gói đang kinh doanh và cập nhật thông tin. |
| 25 | `PhieuDangKyGoiTap.php` | `.php` | Thực thể phiếu đăng ký: Quản lý thông tin `ma_phieu`, `hoi_vien_id`, `goi_tap_id`, `nhan_vien_id`, `loai_dang_ky` (`DANG_KY_MOI`, `GIA_HAN`), `ngay_dang_ky`, `ngay_bat_dau`, `ngay_ket_thuc`, `trang_thai_thanh_toan`. Cung cấp phương thức kiểm tra hạn dùng của hội viên. |
| 26 | `LichSuCheckIn.php` | `.php` | Thực thể check-in: Ghi nhận từng lượt vào ra của hội viên (`hoi_vien_id`, `nhan_vien_id`, `thoi_gian_vao`, `thoi_gian_ra`, `hop_le`, `ghi_chu`). Hỗ trợ kiểm tra hội viên đang ở phòng và đếm tổng lượt tập luyện. |
| 27 | `HoaDon.php` | `.php` | Thực thể hóa đơn: Quản lý thông tin hóa đơn thu tiền (`ma_hd`, `phieu_dang_ky_id`, `hoi_vien_id`, `nhan_vien_id`, `ngay_tao`, `tong_tien`, `trang_thai`, `ghi_chu`). Lọc danh sách hóa đơn theo tiêu chí. |
| 28 | `ChiTietHoaDon.php` | `.php` | Thực thể chi tiết hóa đơn: Quản lý từng dòng mặt hàng trong hóa đơn (`hoa_don_id`, `loai_muc`, `goi_tap_id`, `dich_vu_id`, `ten_muc`, `so_luong`, `don_gia`, `thanh_tien`). |
| 29 | `DichVu.php` | `.php` | Thực thể dịch vụ ngoài gói: Quản lý danh mục các dịch vụ bổ trợ (`ma_dv`, `ten_dich_vu`, `don_gia`, `mo_ta`, `trang_thai`) như nước uống thể thao, khăn tắm, tủ locker riêng, đo chỉ số InBody. |
| 30 | `GiaoDichThanhToan.php` | `.php` | Thực thể giao dịch thanh toán: Ghi nhận lịch sử giao dịch thanh toán của hóa đơn (`ma_gd`, `hoa_don_id`, `ngay_thanh_toan`, `so_tien`, `phuong_thuc`, `ghi_chu`). Phục vụ thống kê kênh thanh toán. |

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

### 2.6. Gói Utils (`/utils/` – Tiện ích dùng chung)

| STT | Tên File | Loại | Vai Trò & Chức Năng Chi Tiết |
| :---: | :--- | :---: | :--- |
| 34 | `Validator.php` | `.php` | Lớp kiểm tra tính hợp lệ của dữ liệu đầu vào: chống XSS (`clean()`), kiểm tra không để trống (`required()`), kiểm tra định dạng email (`isEmail()`), số điện thoại 10 số Việt Nam (`isPhone()`), định dạng ngày (`isDate()`), độ dài tối thiểu, và so khớp mật khẩu xác nhận. |
| 35 | `Formatter.php` | `.php` | Lớp tiện ích định dạng hiển thị: Định dạng tiền tệ theo chuẩn VNĐ (`1.200.000 đ`), định dạng ngày tháng (`dd/mm/yyyy`, `dd/mm/yyyy HH:ii`), hiển thị nhãn huy hiệu (Badge) vai trò, trạng thái hoạt động và trạng thái thanh toán dưới dạng HTML hiện đại. |
| 36 | `ExcelExporter.php` | `.php` | Tiện ích xuất báo cáo: Tạo file Excel (.xls) có gắn BOM UTF-8 giúp mở trên Microsoft Excel chuẩn font tiếng Việt có dấu, trình bày bảng KPI, bảng doanh thu theo gói tập và danh sách hóa đơn chi tiết. |

---

### 2.7. Gói Public (`/public/` – Tài nguyên giao diện tĩnh) & CSDL

| STT | Tên Thư Mục / File | Loại | Vai Trò & Chức Năng Chi Tiết |
| :---: | :--- | :---: | :--- |
| 37 | `/public/css/style.css` | `.css` | File CSS tùy chỉnh giao diện: Thiết lập font chữ Plus Jakarta Sans, hiệu ứng Glassmorphism mờ ảo, kiểu dáng thanh cuộn cuộn mượt, và cấu hình `@media print` dành riêng cho việc in hóa đơn chuẩn khổ giấy. |
| 38 | `/public/js/main.js` | `.js` | File xử lý JavaScript phía client: Khởi tạo icon Lucide, đóng mở modal popup, ẩn hiện mật khẩu, tự động ẩn thông báo Flash, điền nhanh tài khoản thử nghiệm, và kích hoạt lệnh in hóa đơn `window.print()`. |
| 39 | `/public/images/logo.svg` | `.svg` | Logo biểu trưng phòng gym GYMFIT PRO sắc nét, chuẩn vector. |
| 40 | `gym_db` (MySQL) | Database | Cơ sở dữ liệu quan hệ chạy trên MySQL/MariaDB của XAMPP, lưu trữ toàn bộ dữ liệu hoạt động của hệ thống phòng gym. |

---

## 3. HƯỚNG DẪN CÀI ĐẶT & CHẠY ỨNG DỤNG TRÊN XAMPP

### Bước 1: Khởi động XAMPP Control Panel
1. Mở phần mềm **XAMPP Control Panel**.
2. Nhấn nút **Start** tại dòng **Apache** và **MySQL** (cả hai chuyển sang màu xanh lá cây).

### Bước 2: Cơ chế Tự Động Tạo CSDL (Self-Healing)
- Bạn **không cần phải tự tạo bảng** thủ công. Khi bạn mở trang web lần đầu, lớp `Database.php` sẽ **tự động kiểm tra**, tạo database `gym_db` và import toàn bộ cấu trúc bảng cùng dữ liệu mẫu từ `data/gym_db.sql`.
- *(Tùy chọn)* Nếu bạn muốn import thủ công: Mở trình duyệt vào `http://localhost/phpmyadmin`, tạo CSDL tên `gym_db` và import file `data/gym_db.sql`.

### Bước 3: Truy cập vào ứng dụng
- Mở trình duyệt web bất kỳ (Chrome, Edge, Firefox).
- Truy cập vào đường dẫn:
  ```
  http://localhost/web%20quản%20lý%20phòng%20gym/index.php
  ```
  *(Hoặc đường dẫn thư mục mà bạn đặt trong htdocs)*

---

## 4. DANH SÁCH TÀI KHOẢN MẪU THỬ NGHIỆM

Bạn có thể nhập trực tiếp hoặc **bấm vào các thẻ đăng nhập nhanh** có sẵn trên màn hình đăng nhập:

| Vai Trò | Tên Đăng Nhập | Mật Khẩu Mặc Định | Quyền Hạn & Chức Năng Khả Dụng |
| :--- | :---: | :---: | :--- |
| **Quản Lý** | `admin` | `123456` | Quản lý gói tập (Thêm, xem, cập nhật, xóa), Quản lý nhân viên (Xem, thêm, sửa, ngừng hoạt động, cấp quyền), Quản lý hội viên (Xem danh sách, tra cứu, xem tình trạng gói tập & lịch sử giao dịch), Thống kê doanh thu & Thống kê hội viên (Xuất báo cáo Excel từng mục). |
| **Nhân Viên** | `lananh` | `123456` | Quản lý hội viên (Thêm, cập nhật, tra cứu, đăng ký/gia hạn gói tập), Check-in hội viên, Quản lý hóa đơn thanh toán (Lập hóa đơn, thanh toán hóa đơn, in hóa đơn). |
| **Nhân Viên** | `quocbao` | `123456` | Tương tự nhân viên Lan Anh (phục vụ kiểm tra ca làm việc khác nhau). |

---

## 5. KỊCH BẢN KIỂM THỬ CÁC CHỨC NĂNG CHÍNH

1. **Kiểm tra đăng nhập & Phân quyền:**
   - Đăng nhập với `admin` ➔ Hệ thống tự động chuyển tới `boundary/ThongKeUI.php`.
   - Vào mục **Quản Lý Nhân Viên** (`NhanVienUI.php`): Tài khoản `admin` có huy hiệu "Admin Gốc (Bảo vệ)", không thể bị khóa hoặc hạ quyền. Quản lý có thể bấm nút **Cấp Quyền Quản Lý** hoặc **Về Nhân Viên** để phân quyền linh hoạt cho các tài khoản khác.
   - Đăng xuất ➔ Hệ thống quay về `boundary/DangNhapUI.php`.
   - Đăng nhập với `lananh` (hoặc tài khoản nhân viên khác) ➔ Hệ thống chuyển vào quầy `boundary/CheckInUI.php` và ẩn các mục Thống kê, Quản lý Nhân viên, Quản lý Gói tập.
2. **Kiểm tra Check-in & Tìm kiếm gợi ý trực quan (Autocomplete):**
   - Tại `CheckInUI.php`, khi gõ ký tự vào ô tìm kiếm (ví dụ `HV00`, `039`, hoặc tên `Đỗ`), hệ thống lập tức hiển thị danh sách thẻ gợi ý với đầy đủ thông tin: Mã hội viên, Họ tên, SĐT, Gói tập và Số ngày còn lại.
   - Bấm trực tiếp vào kết quả gợi ý hoặc gõ phím Enter để tự động điền và thực hiện check-in ngay.
   - Ghi nhận lượt tập hoàn toàn thông suốt: Nếu hội viên trước đó chưa check-out, hệ thống sẽ tự động đóng phiên cũ và ghi nhận ngay lượt tập mới mà không làm gián đoạn hay bắt khách hàng chờ đợi.
   - Bấm nút **Check-Out** trên bảng để ghi nhận giờ hội viên ra về.
3. **Kiểm tra Đăng ký & Gia hạn gói tập:**
   - Truy cập `GiaHanGoiTapUI.php`, chọn hội viên `HV004`, chọn gói tập 3 tháng, chọn *Gia hạn gói* ➔ Bấm **Tạo phiếu & Chuyển sang thanh toán** ➔ Tự động sang `ThanhToanUI.php` với đúng số tiền.
4. **Kiểm tra Thanh toán & In hóa đơn:**
   - Tại `ThanhToanUI.php`, chọn phương thức *Chuyển khoản QR* hoặc *Tiền mặt*, bấm **Xác nhận đã thu tiền** ➔ Hóa đơn chuyển trạng thái sang *Đã thanh toán* và gói tập của hội viên được tự động kích hoạt lại.
   - Bấm xem chi tiết hóa đơn và bấm nút **In Hóa Đơn** để xem chế độ in chuẩn giấy.
5. **Kiểm tra Thống kê & Xuất Excel:**
   - Đăng nhập quyền `admin`, vào mục **Thống Kê**.
   - Bấm nút **Xuất Báo Cáo Excel** ➔ Trình duyệt tự động tải xuống file `.xls` với đầy đủ số liệu doanh thu tiếng Việt không bị lỗi font.
