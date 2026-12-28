# Team 13 – No2: Quản lý giảng đường

## 1. Giới thiệu

Đồ án cuối kỳ môn Lập trình Web của nhóm 13. Admin quản lý tài khoản, giảng đường, phòng và môn học. Giáo vụ tìm phòng và xếp thời khóa biểu. PHP kiểm tra quyền ở từng yêu cầu.

Bản tích hợp T4 đạt 33/33 mục kiểm thử kỹ thuật và đang chờ xác nhận nghiệm thu cuối theo [#41](https://github.com/vuha410/team_13_no02/issues/41). Xem [checklist A/B/C](docs/t4/checklist.md) và [hồ sơ xử lý hai lỗi No10](docs/t4/known-issues.md).

Lịch dự kiến của nhóm gồm T2 (20/12/2026), T4 (03/01/2027), T5 (10/01/2027) và vấn đáp (14/01/2027).

## 2. Phân công đến T4

| Thành viên | Vai trò | Phạm vi | Issue T4 |
|---|---|---|---|
| Nguyễn Văn Thắng (@nguyenthangdev) | A | No1, No11–13 và email dùng chung | #28–32 |
| Trần Văn Duy (@duy-tranvan) | B | Vue, API client, No5–10 | #33–36 |
| Vũ Thị Hà (@vuha410) | Trưởng nhóm, C | SQL, danh mục, No2–4, No15–17 và tích hợp | #37–41 |

Quy tắc review chéo của nhóm là A review C, B review A và C review B.

## 3. Phạm vi chức năng đến T4

- **No1** — Đăng nhập, đăng xuất, trang chủ theo vai trò và phân quyền phía server.
- **No2 và No3** — Tìm kiếm, phân trang, đăng ký giảng đường qua ba bước và xóa giảng đường trống.
- **No5 và No6** — Tìm phòng theo số phòng, giảng đường, số chỗ và trạng thái. Đăng ký phòng kèm thiết bị và chặn xóa phòng đã có lịch.
- **Dùng chung** — Danh mục giảng đường, thiết bị, năm học, kỳ học và hàm hiển thị tên môn kèm kỳ và năm học.

- **No4 và No7** — Sửa giảng đường, phòng học và thiết bị.
- **No8–10** — Tìm, thêm, sửa và xóa môn theo năm học và kỳ học.
- **No1 và No11–13** — Đăng ký, kích hoạt qua email, yêu cầu cấp lại mật khẩu, quản lý user và gửi mật khẩu mới.
- **No15–17** — Lọc lịch, xem lưới hoặc danh sách lớp, tìm phòng phù hợp, đăng ký, sửa và xóa lịch.

## 4. Công nghệ và môi trường

| Thành phần | Phiên bản yêu cầu | Bản mốc |
|---|---|---|
| PHP | 8.6.x | 8.6.0 |
| Vue.js | 3.5.x | 3.5.47 |
| Node.js | 26.x LTS | 26.14.0 |
| MySQL | 8.4 theo cấu hình dự án | 8.4.13 (nhóm kiểm thử) |

Giảng viên quy định phiên bản PHP, Vue.js và Node.js. Nhóm đã kiểm thử bản tích hợp T2 trên ba bản mốc này với MySQL 8.4.13. PHP cần có `PDO`, `pdo_mysql`, `mbstring`, `ctype`, `session`, `fileinfo` và `openssl`.

## 5. Cấu trúc thư mục

```text
├── database/        Cấu trúc bảng và dữ liệu mẫu
├── final-api/       API PHP, phiên đăng nhập và kết nối MySQL
├── final-frontend/  Giao diện Vue và dịch vụ gọi API
└── README.md        Phân công, hướng dẫn chạy và demo T4
```

## 6. Hướng dẫn cài đặt và chạy

### 6.1. Clone và kiểm tra môi trường

```bash
git clone https://github.com/vuha410/team_13_no02.git
cd team_13_no02
php -v
php -m
node -v
node -p "process.release.lts"
npm -v
mysql --version
```

### 6.2. Tạo cơ sở dữ liệu và nạp SQL

Chạy từ thư mục gốc với tài khoản MySQL có quyền tạo cơ sở dữ liệu. Nếu `final_course` đã tồn tại, chọn tên khác cho cả ba lệnh và cấu hình PHP. Chỉ nạp một lần vào cơ sở dữ liệu trống, theo thứ tự schema trước, seed sau.

```bash
mysql -u root -p -e 'CREATE DATABASE final_course CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_ci;'
mysql -u root -p --default-character-set=utf8mb4 final_course < database/schema.sql
mysql -u root -p --default-character-set=utf8mb4 final_course < database/seed.sql
```

Đối chiếu `host`, `port`, `name`, `username` và `password` trong [cấu hình kết nối MySQL](final-api/app/common/db.php) với máy cục bộ. Không commit thông tin đăng nhập cá nhân.

### 6.3. Chạy backend PHP

Để thử email, làm theo mục **Gửi email dùng chung** trong [README API](final-api/README.md). Chép mẫu thành `final-api/app/common/mail.local.php` và dùng hộp thư thử được phép. Đặt `APP_URL=http://localhost:5173` nếu cần. Giữ thông tin SMTP ở máy cục bộ.

Trong terminal thứ nhất, từ thư mục gốc, chạy API tại `http://localhost:8000` và giữ terminal mở.

```bash
cd final-api
php -S localhost:8000
```

### 6.4. Chạy frontend Vue và truy cập ứng dụng

Trong terminal thứ hai, từ thư mục gốc, sao chép `final-frontend/.env.example` thành `final-frontend/.env` nếu chưa có. Đặt giá trị sau trong `.env`.

```dotenv
VITE_API_BASE_URL=http://localhost:8000
```

```bash
cd final-frontend
npm ci
npm ls vue
npm run dev
```

Mở `http://localhost:5173` để vào trang đăng nhập `/login`. Dùng `localhost` nhất quán cho Vue và PHP để trình duyệt gửi cookie phiên và khớp cấu hình CORS.

## 7. Tài khoản demo

Chỉ dùng với dữ liệu mẫu cục bộ trong [seed.sql](database/seed.sql).

| Vai trò | Tài khoản demo | Mật khẩu demo |
|---|---|---|
| Admin | `admin_demo` | `Demo-Admin-No2-2026!` |
| Giáo vụ | `giaovu.demo@example.test` | `Demo-No2-2026!` |

## 8. Kịch bản demo T4

Dùng dữ liệu mẫu cục bộ. Chọn mã và số phòng chưa tồn tại.

1. Đăng nhập Admin, mở **Giảng đường → Đăng ký giảng đường**. Nhập mã `GD99`, tên và số tầng. Xác nhận, thử **Sửa lại**, đăng ký rồi tìm lại theo mã.
2. Mở **Phòng học → Đăng ký phòng học**. Chọn giảng đường vừa tạo, nhập số phòng và 55 chỗ. Chọn Máy chiếu và Điều hòa, giữ **Khả dụng**, xác nhận rồi đăng ký.
3. Đăng ký môn kỳ 1 năm 2026–2027, 80 sinh viên, yêu cầu Máy chiếu. Đăng xuất Admin.
4. Đăng nhập Giáo vụ, chọn môn vừa tạo, nhập lớp T41, 30 sinh viên, thứ 3 tiết 2–4. Lọc theo GD99, tìm và chọn phòng rồi xác nhận đăng ký.
5. Lọc theo năm, kỳ, giảng đường, phòng và môn. Đối chiếu lưới với danh sách lớp. Sửa tên lớp, giữ phòng và tiết. Thử đặt lớp khác giao tiết.
6. Trong phiên Admin riêng, thử xóa phòng, môn và giảng đường đang dùng. Sau khi Giáo vụ xóa lịch thử, xóa môn, phòng rồi giảng đường. Giữ nguyên dữ liệu mẫu.
7. Khi có SMTP, đăng ký tài khoản thử, mở liên kết kích hoạt rồi đăng nhập. Đăng xuất, gửi yêu cầu quên mật khẩu. Admin cấp lại mật khẩu trong Quản lý user. Kiểm tra thư và đăng nhập bằng mật khẩu mới.

## 9. Tài liệu liên quan

- [Cài đặt cơ sở dữ liệu](database/README.md)
- [API PHP và phân quyền](final-api/README.md)
- [Cài đặt Vue và cấu hình API](final-frontend/README.md)
- [Yêu cầu môi trường, phân công và checkpoint](https://github.com/vuha410/team_13_no02/blob/fb1f6e4fc24a7b816a0af5958b0ca3d72a01354b/docs/assigne_list.md) và [đặc tả Đề No2](https://github.com/vuha410/team_13_no02/blob/fb1f6e4fc24a7b816a0af5958b0ca3d72a01354b/docs/No2_quan_ly_giang_duong.md) tại phiên bản tài liệu nhóm dùng cho T2 và T4.
