# Team 13 - No2: Quản lý giảng đường

Đồ án cuối kỳ môn Lập trình Web.

## Thành viên

| Thành viên | Vai trò | Phân hệ |
|---|---|---|
| Vũ Thị Hà | Team Leader - C | Giảng đường và thời khóa biểu |
| Nguyễn Văn Thắng | Developer A | Tài khoản và phân quyền |
| Trần Văn Duy | Developer B | Phòng học và môn học |

## Công nghệ

- Backend: PHP 8.6.x
- Frontend: Vue.js 3.5.x
- Database: MySQL
- Node.js: 26.x LTS

## Checkpoints

| Checkpoint | Ngày dự kiến |
|---|---|
| T2 | 20/12/2026 |
| T4 | 03/01/2027 |
| T5 | 10/01/2027 |
| Vấn đáp | 14/01/2027 |

## Tài liệu

- [Yêu cầu giảng viên](docs/assigne_list.md)
- [Đặc tả chức năng](docs/No2_quan_ly_giang_duong.md)
- [Kế hoạch](docs/timeline.md)
- [Phân công](docs/assignment.md)
- [Checklist](docs/checklist.md)

## Cài đặt cơ sở dữ liệu

Từ thư mục gốc repository, dùng MySQL 8.4 và tài khoản có quyền tạo cơ sở dữ liệu. Thay `root` bằng tài khoản MySQL cục bộ nếu cần. Nếu đã có cơ sở dữ liệu `final_course`, hãy chọn tên mới và cập nhật cấu hình kết nối tương ứng.

```bash
mysql -u root -p -e 'CREATE DATABASE final_course CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_ci;'
mysql -u root -p --default-character-set=utf8mb4 final_course < database/schema.sql
mysql -u root -p --default-character-set=utf8mb4 final_course < database/seed.sql
```

Chạy schema rồi seed một lần trên cơ sở dữ liệu trống. Kiểm tra `host`, `port`, `name`, `username` và `password` trong `final-api/app/common/db.php` theo thiết lập cục bộ. Starter mặc định kết nối `127.0.0.1:3306` và dùng tên `final_course`. Giữ thông tin kết nối cá nhân ở máy cục bộ.

Tài khoản giáo vụ mẫu có email `giaovu.demo@example.test`, mật khẩu thử nghiệm `Demo-No2-2026!` và trạng thái hoạt động (`status = 1`). Chỉ dùng tài khoản này với dữ liệu mẫu cục bộ. Tài khoản admin mẫu có login ID `admin_demo`, mật khẩu thử nghiệm `Demo-Admin-No2-2026!` và trạng thái hoạt động (`actived_flag = 1`). Admin mẫu dùng MD5 hex chữ thường theo quy ước tương thích của đồ án. Chỉ dùng tài khoản này với dữ liệu mẫu cục bộ. Luồng đăng nhập thuộc Issue #6.
