# MTP Billiards

Ứng dụng PHP và MySQL quản lý hoạt động quán bida: sơ đồ bàn, phiên chơi, combo, hóa đơn, kho hàng, nhân viên và sổ thu chi.

## Yêu cầu

- XAMPP (Apache, PHP và MySQL)
- Trình duyệt web

## Cài đặt với XAMPP

1. Sao chép thư mục dự án vào `C:\xampp\htdocs\mtp_billiards`.
2. Khởi động Apache và MySQL trong XAMPP.
3. Mở phpMyAdmin, nhập file [`database/mtp_billiards.sql`](database/mtp_billiards.sql).
4. Kiểm tra cấu hình kết nối MySQL trong [`config/db.php`](config/db.php).
5. Đặt mật khẩu riêng cho tài khoản Quản lý theo hướng dẫn trong [`HUONG_DAN_CAI_DAT.txt`](HUONG_DAN_CAI_DAT.txt).
6. Mở `http://localhost/mtp_billiards/login.php`.

Lưu ý: tệp SQL xóa rồi tạo lại cơ sở dữ liệu `mtp_billiards`. Không nhập tệp này lên cơ sở dữ liệu đang chứa dữ liệu cần giữ.

Các tài khoản được tạo trong cơ sở dữ liệu mẫu có mật khẩu bị vô hiệu hóa. Hãy đặt mật khẩu mới cho `admin` trước khi đăng nhập; không có mật khẩu mặc định dùng chung.
