# Quản lý giảng đường – Đề No2

## 1. Giới thiệu

Đồ án cuối kỳ môn Lập trình Web của nhóm 13. Theo phạm vi toàn đồ án, Admin quản lý giảng đường, phòng học, thiết bị và môn học. Giáo vụ quản lý thời khóa biểu.

Checkpoint T2 (dự kiến 20/12/2026) tập trung vào khung PHP/Vue, SQL mẫu, đăng nhập và phân quyền, tìm kiếm và đăng ký giảng đường, phòng học. Các chức năng có thể demo trên `main` được ghi ở mục 8.

## 2. Thành viên và phân công

| Thành viên | GitHub | Vai trò | Phân hệ phụ trách |
|---|---|---|---|
| Nguyễn Văn Thắng | [@nguyenthangdev](https://github.com/nguyenthangdev) | Developer A | Tài khoản và phân quyền |
| Trần Văn Duy | [@duy-tranvan](https://github.com/duy-tranvan) | Developer B | Phòng học và môn học |
| Vũ Thị Hà | [@vuha410](https://github.com/vuha410) | Team Leader – Developer C | Giảng đường, danh mục dùng chung và thời khóa biểu |

## 3. Phân công và tiến độ checkpoint T2

Cập nhật ngày **12/12/2026**. Nhóm review chéo theo quy tắc A review phần C, B review phần A, C review phần B.

| Issue | Chức năng | Người thực hiện | Reviewer | PR | Trạng thái |
|---|---|---|---|---|---|
| [#1](https://github.com/vuha410/team_13_no02/issues/1) | Cấu trúc cơ sở dữ liệu và dữ liệu mẫu | Hà | Thắng | [#9](https://github.com/vuha410/team_13_no02/pull/9) | Đã hoàn thành |
| [#2](https://github.com/vuha410/team_13_no02/issues/2) | Khởi tạo giao diện Vue | Duy | Hà | [#8](https://github.com/vuha410/team_13_no02/pull/8) | Đã hoàn thành |
| [#3](https://github.com/vuha410/team_13_no02/issues/3) | Xác thực và phân quyền phía server | Thắng | Duy | [#13](https://github.com/vuha410/team_13_no02/pull/13) | Đã hoàn thành |
| [#4](https://github.com/vuha410/team_13_no02/issues/4) | Dịch vụ gọi API dùng chung | Duy | Hà | [#11](https://github.com/vuha410/team_13_no02/pull/11) | Đã hoàn thành |
| [#5](https://github.com/vuha410/team_13_no02/issues/5) | API danh mục dùng chung | Hà | Thắng | [#10](https://github.com/vuha410/team_13_no02/pull/10) | Đã hoàn thành |
| [#6](https://github.com/vuha410/team_13_no02/issues/6) | No1 · Đăng nhập, đăng xuất và trang chủ | Thắng | Duy | [#14](https://github.com/vuha410/team_13_no02/pull/14), [#21](https://github.com/vuha410/team_13_no02/pull/21) | Đã hoàn thành |
| [#15](https://github.com/vuha410/team_13_no02/issues/15) | No2 · Tìm kiếm giảng đường | Hà | Thắng | [#20](https://github.com/vuha410/team_13_no02/pull/20) | Đã hoàn thành |
| [#16](https://github.com/vuha410/team_13_no02/issues/16) | No3 · Đăng ký giảng đường | Hà | Thắng | [#22](https://github.com/vuha410/team_13_no02/pull/22) | Đã merge, chờ đóng Issue |
| [#17](https://github.com/vuha410/team_13_no02/issues/17) | No5 · Tìm kiếm phòng học | Duy | Hà | [#19](https://github.com/vuha410/team_13_no02/pull/19) | Đang review |
| [#18](https://github.com/vuha410/team_13_no02/issues/18) | No6 · Đăng ký phòng học | Duy | Hà | — | Sẵn sàng thực hiện |

## 4. Công nghệ và môi trường

| Thành phần | Phiên bản yêu cầu | Bản mốc |
|---|---|---|
| PHP | 8.6.x | 8.6.0 |
| Vue.js | 3.5.x | 3.5.47 |
| Node.js | 26.x LTS | 26.14.0 |
| MySQL | 8.4 theo cấu hình dự án | 8.4.13 (nhóm kiểm thử) |

Giảng viên quy định phiên bản PHP, Vue.js và Node.js. Nhóm đã kiểm thử No3 trên ba bản mốc này với MySQL 8.4.13. PHP cần có `PDO`, `pdo_mysql`, `mbstring` và `session`.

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

## 8. Kịch bản demo checkpoint T2

### A. Tài khoản và phân quyền

**Có trên `main` (No1).** Đăng nhập Admin, kiểm tra trang chủ `/admin` rồi đăng xuất. Đăng nhập Giáo vụ và kiểm tra trang chủ `/user`. Trong cùng trình duyệt, mở `http://localhost:8000/app/controller/building.php` bằng phiên Giáo vụ để kiểm tra PHP trả 403. Sau khi đăng xuất, mở lại để kiểm tra 401.

### C. Giảng đường

**Có trên `main` (No2, No3).** Đăng nhập Admin và mở **Giảng đường** tại `/admin/buildings`.

1. Tìm theo mã hoặc tên, xóa từ khóa rồi chọn 10 hoặc 20 dòng mỗi trang. Dữ liệu mẫu có hai giảng đường. Cần hơn 10 bản ghi để chuyển trang ở mức 10 dòng.
2. Chọn **Đăng ký giảng đường**. Thử mã `A` hoặc tên `Giảng đường A` để kiểm tra lỗi trùng.
3. Dùng mã và tên mới, nhập số tầng rồi đi qua ba bước **Nhập → Xác nhận → Hoàn tất**. Về trang chủ, mở lại Giảng đường và tìm mã vừa tạo.
4. Thử xóa giảng đường `A` để kiểm tra hệ thống chặn xóa khi còn phòng học.

### B. Phòng học

**Chưa có trên `main` tại ngày cập nhật.** Kịch bản dự kiến khi từng màn hình được tích hợp.

- **No5 (đang review)** — Tìm theo số phòng, lọc theo giảng đường, số chỗ tối thiểu và trạng thái khả dụng. Đối chiếu danh sách thiết bị đi kèm.
- **No6 (chưa có PR)** — Nhập số phòng, giảng đường và số chỗ, chọn nhiều thiết bị và kiểm tra ô khả dụng. Thực hiện **Nhập → Xác nhận → Hoàn tất** rồi tìm lại phòng trên No5.

## 9. Tài liệu tham khảo

- [Cài đặt cơ sở dữ liệu](database/README.md)
- [API PHP và phân quyền](final-api/README.md)
- [Cài đặt Vue và cấu hình API](final-frontend/README.md)
- [Yêu cầu môi trường, phân công và checkpoint](https://github.com/vuha410/team_13_no02/blob/fb1f6e4fc24a7b816a0af5958b0ca3d72a01354b/docs/assigne_list.md) và [đặc tả Đề No2](https://github.com/vuha410/team_13_no02/blob/fb1f6e4fc24a7b816a0af5958b0ca3d72a01354b/docs/No2_quan_ly_giang_duong.md) tại phiên bản tài liệu mà nhóm dùng cho T2.
