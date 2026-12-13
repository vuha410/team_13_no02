# Team 13 – No2: Quản lý giảng đường

## 1. Giới thiệu

Đồ án cuối kỳ môn Lập trình Web của nhóm 13. Admin quản lý giảng đường và phòng học. Giáo vụ có trang chủ riêng với quyền truy cập do PHP kiểm tra.

Lịch dự kiến của nhóm gồm T2 (20/12/2026), T4 (03/01/2027), T5 (10/01/2027) và vấn đáp (14/01/2027).

## 2. Thành viên và bảng phân công T2

| Thành viên | Vai trò | Công việc T2 | Issue | Reviewer |
|---|---|---|---|---|
| Nguyễn Văn Thắng (@nguyenthangdev) | Developer A | Đăng nhập, đăng xuất, phân quyền, trang chủ và header | [#3](https://github.com/vuha410/team_13_no02/issues/3), [#6](https://github.com/vuha410/team_13_no02/issues/6) | Duy |
| Trần Văn Duy (@duy-tranvan) | Developer B | Khởi tạo Vue, API client, tìm kiếm và đăng ký phòng học | [#2](https://github.com/vuha410/team_13_no02/issues/2), [#4](https://github.com/vuha410/team_13_no02/issues/4), [#17](https://github.com/vuha410/team_13_no02/issues/17), [#18](https://github.com/vuha410/team_13_no02/issues/18) | Hà |
| Vũ Thị Hà (@vuha410) | Team Leader – Developer C | Cơ sở dữ liệu, SQL mẫu, danh mục dùng chung, tìm kiếm và đăng ký giảng đường, tổng hợp và tích hợp nhóm | [#1](https://github.com/vuha410/team_13_no02/issues/1), [#5](https://github.com/vuha410/team_13_no02/issues/5), [#15](https://github.com/vuha410/team_13_no02/issues/15), [#16](https://github.com/vuha410/team_13_no02/issues/16) | Thắng |

Quy tắc review chéo của nhóm là A review C, B review A và C review B.

## 3. Phạm vi chức năng checkpoint T2

- **No1** — Đăng nhập, đăng xuất, trang chủ theo vai trò và phân quyền phía server.
- **No2 và No3** — Tìm kiếm, phân trang, đăng ký giảng đường qua ba bước và xóa giảng đường trống.
- **No5 và No6** — Tìm phòng theo số phòng, giảng đường, số chỗ và trạng thái. Đăng ký phòng kèm thiết bị và chặn xóa phòng đã có lịch.
- **Dùng chung** — Danh mục giảng đường, thiết bị, năm học, kỳ học và hàm hiển thị tên môn kèm kỳ và năm học.

Phần đăng ký phòng học No6 được tích hợp qua [PR tích hợp T2](https://github.com/vuha410/team_13_no02/pull/25). Để demo trọn luồng ở mục 8 trên `main`, kiểm tra PR này đã được merge và có route `/admin/classrooms/register`.

## 4. Công nghệ và môi trường

| Thành phần | Phiên bản yêu cầu | Bản mốc |
|---|---|---|
| PHP | 8.6.x | 8.6.0 |
| Vue.js | 3.5.x | 3.5.47 |
| Node.js | 26.x LTS | 26.14.0 |
| MySQL | 8.4 theo cấu hình dự án | 8.4.13 (nhóm kiểm thử) |

Giảng viên quy định phiên bản PHP, Vue.js và Node.js. Nhóm đã kiểm thử bản tích hợp T2 trên ba bản mốc này với MySQL 8.4.13. PHP cần có `PDO`, `pdo_mysql`, `mbstring`, `ctype` và `session`.

## 5. Cấu trúc thư mục

```text
├── database/        Cấu trúc bảng và dữ liệu mẫu
├── final-api/       API PHP, phiên đăng nhập và kết nối MySQL
├── final-frontend/  Giao diện Vue và dịch vụ gọi API
└── README.md        Phân công, hướng dẫn chạy và demo T2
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

## 8. Kịch bản demo T2

Dùng dữ liệu mẫu cục bộ. Chọn mã và số phòng chưa tồn tại.

1. Đăng nhập Admin, mở **Giảng đường → Đăng ký giảng đường**. Nhập mã `GD99`, tên và số tầng. Xác nhận, thử **Sửa lại**, đăng ký rồi tìm lại theo mã.
2. Mở **Phòng học → Đăng ký phòng học**. Chọn giảng đường vừa tạo, nhập số phòng và số chỗ. Chọn Máy chiếu và Điều hòa, giữ **Khả dụng**, xác nhận rồi đăng ký.
3. Tạo phòng thứ hai không có thiết bị và bỏ chọn **Khả dụng**. Lọc theo giảng đường, số chỗ và trạng thái để đối chiếu thiết bị của mỗi phòng.
4. Quay lại Giảng đường, kiểm tra số phòng là 2 và thử xóa giảng đường để xem thông báo chặn. Thử xóa phòng mẫu A101 đã có lịch. Xóa hai phòng vừa tạo rồi xóa giảng đường trống.
5. Đăng xuất Admin, đăng nhập Giáo vụ và kiểm tra trang chủ `/user`. Trong cùng trình duyệt, mở `http://localhost:8000/app/controller/classroom.php` để kiểm tra HTTP 403. Đăng xuất và mở lại để kiểm tra HTTP 401.

## 9. Tài liệu liên quan

- [Cài đặt cơ sở dữ liệu](database/README.md)
- [API PHP và phân quyền](final-api/README.md)
- [Cài đặt Vue và cấu hình API](final-frontend/README.md)
- [Yêu cầu môi trường, phân công và checkpoint](https://github.com/vuha410/team_13_no02/blob/fb1f6e4fc24a7b816a0af5958b0ca3d72a01354b/docs/assigne_list.md) và [đặc tả Đề No2](https://github.com/vuha410/team_13_no02/blob/fb1f6e4fc24a7b816a0af5958b0ca3d72a01354b/docs/No2_quan_ly_giang_duong.md) tại phiên bản tài liệu mà nhóm dùng cho T2.
