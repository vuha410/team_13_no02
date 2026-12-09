# Cài đặt cơ sở dữ liệu

Dùng MySQL 8.4 và tài khoản có quyền tạo cơ sở dữ liệu. Thay `root` bằng tài khoản MySQL cục bộ nếu cần. Nếu đã có cơ sở dữ liệu `final_course`, hãy chọn tên mới và cập nhật cấu hình kết nối tương ứng.

```bash
cd database
mysql -u root -p -e 'CREATE DATABASE final_course CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_ci;'
mysql -u root -p --default-character-set=utf8mb4 final_course < schema.sql
mysql -u root -p --default-character-set=utf8mb4 final_course < seed.sql
```

Chạy khối lệnh trên từ thư mục gốc repository. Sau lệnh `cd database`, hai lệnh import chạy trong thư mục `database/`. Chạy schema rồi seed một lần trên cơ sở dữ liệu trống. Kiểm tra `host`, `port`, `name`, `username` và `password` trong [`final-api/app/common/db.php`](../final-api/app/common/db.php) theo thiết lập cục bộ. Starter mặc định kết nối `127.0.0.1:3306` và dùng tên `final_course`. Giữ thông tin kết nối cá nhân ở máy cục bộ.

Tài khoản giáo vụ mẫu có email `giaovu.demo@example.test`, mật khẩu thử nghiệm `Demo-No2-2026!` và trạng thái hoạt động (`status = 1`). Chỉ dùng tài khoản này với dữ liệu mẫu cục bộ. Tài khoản admin mẫu có login ID `admin_demo`, mật khẩu thử nghiệm `Demo-Admin-No2-2026!` và trạng thái hoạt động (`actived_flag = 1`). Admin mẫu dùng MD5 hex chữ thường theo quy ước tương thích của đồ án. Chỉ dùng tài khoản này với dữ liệu mẫu cục bộ. Luồng đăng nhập thuộc Issue #6.
