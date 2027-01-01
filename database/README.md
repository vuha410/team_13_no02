# Cài đặt cơ sở dữ liệu

Dùng MySQL 8.4 và tài khoản có quyền tạo database, tạo bảng và nạp dữ liệu. Chạy **một** trong hai cách dưới đây từ thư mục gốc repository. Thay `root` bằng tài khoản MySQL của bạn. Nếu máy chủ dùng cổng khác, thêm `-h 127.0.0.1 -P <cổng>` vào mỗi lệnh `mysql` với số cổng thực tế.

Chỉ nạp một lần vào database mới. Nếu `final_course` đã tồn tại, chọn tên chưa dùng và thay ở **tất cả** lệnh cùng cấu hình PHP. Dừng khi có lỗi, nhất là khi tạo database hoặc nạp schema.

## Windows PowerShell 5.1

Dùng lệnh `source` của MySQL để đọc trực tiếp tệp SQL. PowerShell 5.1 không hỗ trợ chuyển hướng đầu vào bằng `<`.

```powershell
mysql -u root -p -e "CREATE DATABASE final_course CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_ci;"
mysql -u root -p --default-character-set=utf8mb4 final_course -e "source database/schema.sql"
mysql -u root -p --default-character-set=utf8mb4 final_course -e "source database/seed.sql"
```

## Bash

```bash
mysql -u root -p -e 'CREATE DATABASE final_course CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_ci;'
mysql -u root -p --default-character-set=utf8mb4 final_course < database/schema.sql
mysql -u root -p --default-character-set=utf8mb4 final_course < database/seed.sql
```

## Kiểm tra sau khi nạp

```sql
SHOW TABLES;
SELECT s.semester_code, t.class_name, c.room_no, t.student_count
FROM timetables t
JOIN subjects s ON s.id = t.subject_id
JOIN classrooms c ON c.id = t.classroom_id
ORDER BY s.semester_code, t.id;
```

Chạy SQL trên trong MySQL sau khi kết nối bằng `mysql -u root -p final_course`. Với [schema](schema.sql) và [seed](seed.sql) hiện tại, có 11 bảng và hai lớp cùng tên WEB-01, HK1 ở A101 có 30 sinh viên và HK2 ở B201 có 35 sinh viên. Gõ `exit` để thoát.

Tiếp theo, [cấu hình API](../final-api/README.md) trỏ tới database vừa nạp.

## Tài khoản demo chỉ dùng cục bộ

Tài khoản giáo vụ mẫu có email `giaovu.demo@example.test`, mật khẩu thử nghiệm `Demo-No2-2026!` và trạng thái hoạt động (`status = 1`). Chỉ dùng tài khoản này với dữ liệu mẫu cục bộ. Tài khoản admin mẫu có login ID `admin_demo`, mật khẩu thử nghiệm `Demo-Admin-No2-2026!` và trạng thái hoạt động (`actived_flag = 1`). Admin mẫu dùng MD5 hex chữ thường theo quy ước tương thích của đồ án. Chỉ dùng tài khoản này với dữ liệu mẫu cục bộ. Luồng đăng nhập thuộc Issue #6.
