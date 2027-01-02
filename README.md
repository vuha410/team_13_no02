# Team 13 – No2: Quản lý giảng đường

## 1. Giới thiệu

Đồ án cuối kỳ môn Lập trình Web của nhóm 13. Admin quản lý tài khoản, giảng đường, phòng và môn học. Giáo vụ tìm phòng và xếp thời khóa biểu. PHP kiểm tra quyền ở từng yêu cầu.

Nhóm đã nghiệm thu T5 ngày 01/01/2027 theo [#61](https://github.com/vuha410/team_13_no02/issues/61). Toàn bộ chức năng bắt buộc và hai mục nâng cao của đề đều đạt. Xem [checklist và kết quả kiểm thử T5](docs/t5/checklist.md). Kết quả của mốc trước nằm trong [checklist T4](docs/t4/checklist.md).

Lịch dự kiến của nhóm gồm T2 (20/12/2026), T4 (03/01/2027), T5 (10/01/2027) và vấn đáp (14/01/2027).

## 2. Phân công

| Thành viên | Vai trò | Phạm vi | Issue T4 | Issue T5 |
|---|---|---|---|---|
| Nguyễn Văn Thắng (@nguyenthangdev) | A | No1, No11–14, email dùng chung và batch xóa tài khoản chưa kích hoạt | #28–32 | #57, #58 |
| Trần Văn Duy (@duy-tranvan) | B | Vue, API client, No5–10 | #33–36 | #60 |
| Vũ Thị Hà (@vuha410) | Trưởng nhóm, C | SQL, danh mục, No2–4, No15–17 và tích hợp | #37–41 | #59, #62, #64 |

Cả nhóm cùng làm nghiệm thu T5 (#61) và báo cáo cuối kỳ (#63).

Quy tắc review chéo của nhóm là A review C, B review A và C review B.

## 3. Phạm vi chức năng

**Bắt buộc**

- **No1** — Đăng nhập, đăng xuất, trang chủ theo vai trò, quên mật khẩu và phân quyền phía server.
- **No2–4** — Tìm kiếm, đăng ký, sửa giảng đường và xóa giảng đường trống.
- **No5–7** — Tìm kiếm, đăng ký, sửa phòng học kèm thiết bị và chặn xóa phòng đã có lịch.
- **No8–10** — Tìm kiếm, đăng ký, sửa môn học theo năm học, kỳ học và chặn xóa môn đã có lịch.
- **No11** — Tìm, khóa, mở khóa, xóa user và cấp lại mật khẩu qua email.
- **No12 và No13** — Đăng ký tài khoản và kích hoạt qua email.
- **No14** — Sửa tên hiển thị, avatar và mật khẩu của chính mình.
- **No15–17** — Lọc lịch, xem lưới hoặc danh sách lớp, xem chi tiết, tìm phòng phù hợp, đăng ký, sửa và xóa lịch.
- **Dùng chung** — Danh mục giảng đường, thiết bị, năm học, kỳ học và hàm hiển thị tên môn kèm kỳ và năm học.

**Nâng cao**

- **Popup No15** — Xem chi tiết lớp và môn ngay trên thời khóa biểu.
- **Batch** — Xóa tài khoản chưa kích hoạt sau một ngày. Xem [cách chạy và đặt lịch](final-api/README.md#batch-xóa-tài-khoản-chưa-kích-hoạt-batchdelete_inactive_usersphp).

## 4. Công nghệ và môi trường

| Thành phần | Phiên bản yêu cầu | Bản mốc |
|---|---|---|
| PHP | 8.6.x | 8.6.0 |
| Vue.js | 3.5.x | 3.5.47 |
| Node.js | 26.x LTS | 26.14.0 |
| MySQL | 8.4 theo cấu hình dự án | 8.4.13 (nhóm kiểm thử) |

Giảng viên quy định phiên bản PHP, Vue.js và Node.js. Nhóm đã nghiệm thu T5 trên ba bản mốc này với MySQL 8.4.13. Ứng dụng không chạy đủ trên PHP 8.0 vì thiếu hàm `mb_trim()`. PHP cần có `PDO`, `pdo_mysql`, `mbstring`, `ctype`, `session`, `fileinfo` và `openssl`.

## 5. Cấu trúc thư mục

```text
├── database/        Cấu trúc bảng và dữ liệu mẫu
├── docs/            Checklist, kết quả kiểm thử và báo cáo theo mốc T4, T5
├── final-api/       API PHP, phiên đăng nhập, kết nối MySQL và batch
├── final-frontend/  Giao diện Vue và dịch vụ gọi API
└── README.md        Phân công, hướng dẫn chạy và kịch bản demo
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

Trên Windows PowerShell 5.1, nếu chính sách chặn `npm.ps1`, dùng `npm.cmd` thay cho `npm` trong các lệnh trên và bên dưới.

### 6.2. Cài đặt theo thứ tự

1. **MySQL** — [Tạo database trống và nạp SQL](database/README.md) theo hướng dẫn PowerShell hoặc Bash. Nạp `schema.sql` trước `seed.sql`.
2. **PHP** — Trong terminal thứ nhất, [cấu hình kết nối và chạy API](final-api/README.md) tại `http://localhost:8000`. Có thể bỏ qua SMTP khi dùng tài khoản demo.
3. **Vue** — Mở terminal thứ hai ở thư mục gốc. [Cài thư viện, đặt VITE_API_BASE_URL và chạy Vue](final-frontend/README.md). Dùng `localhost` cho cả Vue và PHP để trình duyệt gửi cookie phiên.

### 6.3. Kiểm tra nhanh

Mở [trang đăng nhập](http://localhost:5173/login) và dùng tài khoản ở mục 7. Với dữ liệu mẫu ban đầu, Admin thấy giảng đường A và B, các phòng A101, A102, B201 và hai môn Lập trình Web khác kỳ. Chọn **Logout**, đăng nhập Giáo vụ rồi mở **Thời khóa biểu**. Chọn năm 2026–2027 và tìm lớp `WEB-01` ở Kỳ 1 (A101) rồi Kỳ 2 (B201). Đăng xuất và tải lại trang thời khóa biểu để kiểm tra ứng dụng yêu cầu đăng nhập.

## 7. Tài khoản demo

Chỉ dùng với dữ liệu mẫu cục bộ trong [seed.sql](database/seed.sql).

| Vai trò | Tài khoản demo | Mật khẩu demo |
|---|---|---|
| Admin | `admin_demo` | `Demo-Admin-No2-2026!` |
| Giáo vụ | `giaovu.demo@example.test` | `Demo-No2-2026!` |

## 8. Kịch bản demo cuối kỳ

Nạp lại dữ liệu mẫu trước khi demo. Các tên dưới đây chưa có trong dữ liệu mẫu.

1. **Giảng đường.** Đăng nhập Admin, mở **Giảng đường → Đăng ký giảng đường**. Nhập mã `GD99`, tên `Giảng đường GD99` và số tầng. Xác nhận, thử **Sửa lại**, đăng ký rồi tìm lại theo mã.
2. **Phòng và thiết bị.** Mở **Phòng học → Đăng ký phòng học**. Chọn GD99, nhập phòng `D992`, 55 chỗ. Chọn Máy chiếu và Điều hòa, giữ **Khả dụng**, xác nhận rồi đăng ký.
3. **Môn học.** Đăng ký môn `Kiểm thử T61` ở Kỳ 1 năm 2026–2027, 80 sinh viên, yêu cầu Máy chiếu. Đăng xuất Admin.
4. **Phòng không đủ điều kiện.** Đăng nhập Giáo vụ, mở **Thời khóa biểu → Thêm mới**. Chọn môn vừa tạo, nhập lớp `T61`, thứ 3, tiết 2–4.
   - Thiếu chỗ: nhập sĩ số 56, chọn GD99 rồi tìm phòng. Hệ thống báo không có phòng vì D992 chỉ có 55 chỗ.
   - Thiếu thiết bị: đổi sĩ số thành 30, chọn tất cả giảng đường rồi tìm lại. Danh sách có D992 và A101. B201 đủ 45 chỗ nhưng không có máy chiếu nên bị loại. A102 đang ngừng dùng nên cũng bị loại.
5. **Xếp lịch.** Chọn lại GD99, tìm phòng, chọn D992, xác nhận rồi đăng ký.
6. **Xem lịch và chi tiết.** Lọc theo năm, kỳ, giảng đường, phòng và môn. Đối chiếu lưới với danh sách lớp. Bấm tên lớp, rồi bấm tên môn để xem popup chi tiết.
7. **Sửa lịch và trùng tiết.** Sửa tên lớp thành `T61B`, giữ phòng và tiết, hệ thống không tự báo trùng. Thử đăng ký lớp `T62` cùng môn, 30 sinh viên, tại GD99 vào thứ 3 tiết 4–5 thì không còn phòng. Đổi sang tiết 5–6 thì D992 xuất hiện lại.
8. **Ràng buộc xóa.** Trong phiên Admin riêng, thử xóa phòng, môn và giảng đường đang dùng. Sau khi Giáo vụ xóa lịch thử, xóa môn, phòng rồi giảng đường. Giữ nguyên dữ liệu mẫu.
9. **Hồ sơ.** Giáo vụ mở **Hồ sơ**, đổi tên hiển thị và ảnh. Tên và ảnh trên header đổi theo.
10. **Email, khi đã cấu hình SMTP.** Đăng ký tài khoản thử, mở liên kết kích hoạt rồi đăng nhập. Đăng xuất, gửi yêu cầu quên mật khẩu. Admin cấp lại mật khẩu trong **Quản lý user**. Kiểm tra thư, đăng nhập bằng mật khẩu mới rồi đổi mật khẩu trong **Hồ sơ**.

## 9. Tài liệu liên quan

- [Checklist BB/NC và kết quả kiểm thử T5](docs/t5/checklist.md)
- Báo cáo T5: [báo cáo cuối kỳ](docs/t5/bao-cao-cuoi-ky.md), [phần A](docs/t5/bao-cao-phan-a.md), [phần B](docs/t5/bao-cao-phan-b.md), [phần C](docs/t5/bao-cao-phan-c.md)
- [Checklist T4](docs/t4/checklist.md) và [hồ sơ xử lý hai lỗi No10](docs/t4/known-issues.md)
- [Cài đặt cơ sở dữ liệu](database/README.md)
- [API PHP và phân quyền](final-api/README.md)
- [Cài đặt Vue và cấu hình API](final-frontend/README.md)
- [Yêu cầu môi trường, phân công và checkpoint](https://github.com/vuha410/team_13_no02/blob/fb1f6e4fc24a7b816a0af5958b0ca3d72a01354b/docs/assigne_list.md) và [đặc tả Đề No2](https://github.com/vuha410/team_13_no02/blob/fb1f6e4fc24a7b816a0af5958b0ca3d72a01354b/docs/No2_quan_ly_giang_duong.md) tại phiên bản tài liệu nhóm dùng cho cả ba mốc.
