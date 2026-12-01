# MiniGo Admin

## Năm file PHP chức năng

| File | Chức năng |
|---|---|
| index.php | Trang chủ quản trị, thống kê tổng quan và các hàm dùng chung |
| categories.php | Xem, thêm, sửa, xóa, tìm kiếm loại sản phẩm |
| products.php | Xem, thêm, sửa, xóa, tìm kiếm sản phẩm |
| orders.php | Danh sách, chi tiết, cập nhật trạng thái đơn hàng |
| users.php | Danh sách, chi tiết, sửa và xóa người dùng; lịch sử đơn hàng |

Mỗi mục xử lý các thao tác ngay trong file của mình, không tách file theo từng thao tác. CSS, JavaScript và logo là tài nguyên giao diện.

## Cài đặt trên XAMPP

1. Giải nén ZIP vào `C:\xampp\htdocs\MiniGo`. Giữ hai thư mục `public` và `admin` cạnh nhau bên trong `MiniGo`.
2. Bật **Apache** và **MySQL** trong XAMPP Control Panel.
3. Mở [phpMyAdmin](http://localhost/phpmyadmin/) và chọn **Nhập (Import)** ở trang chính. Chọn tệp `C:\xampp\htdocs\MiniGo\public\database\minigo.sql`, giữ định dạng **SQL**, rồi bấm **Nhập (Import)**. Tệp tự tạo và chọn cơ sở dữ liệu `minigo`.
4. Mở [cửa hàng MiniGo](http://localhost/MiniGo/public/) và [trang quản trị](http://localhost/MiniGo/admin/).
5. Nếu MySQL dùng cổng hoặc tài khoản khác, chỉnh cấu hình trong cả `public/includes/header.php` và `admin/index.php`.

Tệp SQL dùng để cài mới và chứa dữ liệu mẫu. Nếu `minigo` đã có các bảng tương thích từ bản trước, tiếp tục dùng dữ liệu hiện có và bỏ qua bước nhập. Nếu muốn cài lại từ đầu, hãy xuất bản sao lưu trước khi xóa cơ sở dữ liệu cũ, sau đó nhập tệp SQL.

Trang quản trị dùng ảnh chung từ `public/images`. Ảnh tải lên được lưu trong `public/images/uploads`.
