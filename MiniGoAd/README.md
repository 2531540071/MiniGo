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

1. Đặt hai thư mục MiniGo và MiniGoAd cạnh nhau trong htdocs.
2. Bật Apache và MySQL. Trong phpMyAdmin, nhập một lần tệp MiniGo/database/minigo.sql. Tệp tạo database minigo và nhập dữ liệu từ SQL đã cung cấp.
3. Mở http://localhost/MiniGo/ cho cửa hàng và http://localhost/MiniGoAd/ cho quản trị.
4. Nếu XAMPP dùng cổng hoặc tài khoản MySQL khác, chỉnh kết nối trong MiniGo/includes/header.php và MiniGoAd/index.php.

Trang quản trị chạy trên localhost như bản gốc. Ảnh tải lên nằm trong MiniGo/images/uploads.

Nếu database minigo đã có các bảng cũ, hãy sao lưu trước khi nhập bản này.
