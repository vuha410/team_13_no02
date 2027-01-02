# Nghiệm thu T5 · Issue #61

Nhóm nghiệm thu ngày 01/01/2027 trên `main` [`cb1a4ba`](https://github.com/vuha410/team_13_no02/commit/cb1a4ba92cf7690d5dd2fed33bfb6fc6dfe7ddc3). Từ bản này đến [`535e846`](https://github.com/vuha410/team_13_no02/compare/cb1a4ba...535e846) chỉ thay đổi báo cáo và ảnh.

**Kết quả: toàn bộ mục bắt buộc (BB) và hai mục nâng cao (NC) của đề đều đạt. Không còn lỗi chặn nghiệm thu** ([tổng kết của Hà][TK]).

## 1. Checklist BB và NC

Mức và điểm lấy theo [bảng phân công](https://github.com/vuha410/team_13_no02/blob/fb1f6e4fc24a7b816a0af5958b0ca3d72a01354b/docs/assigne_list.md#L96-L125).

### A · Nguyễn Văn Thắng (BB 10, NC 1)

| Mục | Mức | PR | Trạng thái |
|---|---|---|---|
| No1 · Đăng nhập, đăng xuất, phân quyền, hai trang chủ | BB | #13, #14, #21, #73 | Đạt |
| No1 · Quên mật khẩu | BB | #44 | Đạt |
| No11 · Quản lý user, cấp lại mật khẩu qua email | BB | #53 | Đạt |
| No12 · Đăng ký, gửi email kích hoạt | BB | #52 | Đạt |
| No13 · Kích hoạt tài khoản | BB | #45 | Đạt |
| No14 · Hồ sơ, đổi mật khẩu | BB | #65 | Đạt |
| Batch xóa tài khoản chưa kích hoạt | NC | #72 | Đạt khi chạy bằng lệnh và cron. Chưa tự chạy theo lịch trên Windows |

### B · Trần Văn Duy (BB 12, NC 0)

| Mục | Mức | PR | Trạng thái |
|---|---|---|---|
| No5 · Tìm kiếm và xóa phòng học | BB | #19, #66 | Đạt |
| No6 · Đăng ký phòng học và thiết bị | BB | #24, #66 | Đạt |
| No7 · Sửa phòng học và thiết bị | BB | #48 | Đạt |
| No8 · Tìm kiếm và xóa môn học | BB | #49 | Đạt |
| No9 · Đăng ký môn học và thiết bị yêu cầu | BB | #50 | Đạt |
| No10 · Sửa môn học và thiết bị yêu cầu | BB | #54, #56 | Đạt |

### C · Vũ Thị Hà (BB 12, NC 1)

| Mục | Mức | PR | Trạng thái |
|---|---|---|---|
| No2 · Tìm kiếm và xóa giảng đường | BB | #20 | Đạt |
| No3 · Đăng ký giảng đường | BB | #22 | Đạt |
| No4 · Sửa giảng đường | BB | #42 | Đạt |
| Dữ liệu mẫu và danh mục dùng chung | BB | #9, #10 | Đạt |
| No15 · Tìm kiếm lịch, lưới và danh sách lớp, xem chi tiết | BB | #46, #68 | Đạt |
| No16 · Đăng ký lịch và đề xuất phòng | BB | #47 | Đạt |
| No17 · Sửa lịch | BB | #51 | Đạt |
| No15 · Popup chi tiết lớp và môn | NC | #68 | Đạt |

## 2. Kết quả kiểm thử

Mỗi dòng là một lượt chạy riêng. Các bộ ca có phần trùng nhau nên không cộng lại.

| Phần | Người chạy | Bản mã | Môi trường | Kết quả | Người rà |
|---|---|---|---|---|---|
| A | [Thắng][A] | `cb1a4ba` | PHP 8.6.0, MySQL 8.4.13, Node 26.14.0, Chromium 156 | API và SQL 140/140, giao diện 61/61 | [Duy][B] |
| B, sau #68 | [Duy][B] | `ae4b932` | PHP 8.0.30, MariaDB 10.4.32 (*) | HTTP 28/28 | [Hà][TK] |
| C và tích hợp | [Hà][C] | `cb1a4ba` | Windows 11, PHP 8.6.1, MySQL 8.4.13, Node 26.15.1, Edge 159 | API và SQL 100/100, giao diện 18/18 nhóm | [Thắng][RC] |
| C, kiểm tra độc lập | [Thắng][RC] | `cb1a4ba` | PHP 8.6.0, MySQL 8.4.13, Node 26.14.0, Chromium 156 | API và SQL 110/110, giao diện 57/57 | |

(*) Bản SQL thử trên MariaDB đổi collation sang `utf8mb4_unicode_ci`.

Trước lượt 28/28, [Hà đã xác nhận phần B đạt][B60] dựa trên lượt tích hợp ở trên và các kết quả sau:

- [Nghiệm thu T4](../t4/checklist.md).
- [#56][V] trên PHP 8.6.0 và MySQL 8.4.13: 50/50 ca API và SQL, 240 vòng đồng thời.
- [#60][D60] tại `cb1324f` trên PHP 8.0.30 và MariaDB 10.4.32 (*): phân quyền 14/14 endpoint, đồng bộ thiết bị và rollback đều đạt. Giao diện Vue chỉ được kiểm tra bằng cách đọc mã.
- [#66](https://github.com/vuha410/team_13_no02/pull/66) tại `fb79de5`, đã gộp ở `0e03f9f`: điều hướng route 18/18 và `npm run build` đạt (72 module).

Từ sau #56, mã của phần B chỉ đổi ở điều hướng route và quyền đọc chi tiết môn cho Giáo vụ.

### Luồng nghiệm thu của đề

Chạy từ Vue qua PHP xuống MySQL, dữ liệu SQL khớp giao diện ([kết quả của Hà][C]).

| Bước | Dữ liệu | Kết quả |
|---|---|---|
| Giảng đường | GD99 | Đạt |
| Phòng và thiết bị | D992, 55 chỗ, Máy chiếu và Điều hòa | Đạt |
| Môn học | 80 sinh viên, yêu cầu Máy chiếu | Đạt |
| Xếp lịch | Lớp T61, 30 sinh viên, thứ 3 tiết 2–4 | Đạt |
| Sửa lịch | Đổi tên thành T61B, giữ phòng và tiết | Đạt |
| Xem thời khóa biểu | Lưới, danh sách và popup chi tiết | Đạt |

### Ca ngoại lệ của đề

| Tình huống | Thực tế | Kết quả |
|---|---|---|
| Phòng thiếu chỗ, thiếu thiết bị hoặc ngừng dùng | Không được đề xuất | Đạt |
| Giao tiết cùng phòng, thứ, kỳ và năm | Tiết 1–3 và 3–5: chỉ một lớp được lưu. Tiết 1–3 và 4–5: lưu cả hai | Đạt |
| Hai người cùng đặt một phòng | Một người nhận 201, người kia nhận 422, SQL chỉ có một lịch | Đạt |
| Sửa lịch giữ nguyên phòng và tiết | Không tự báo trùng | Đạt |
| Phòng bị chiếm trong lúc sửa | Báo 422, lịch cũ giữ nguyên | Đạt |
| Tổng sĩ số vượt giới hạn của môn | Báo 422, không ghi | Đạt |
| Khách, sai vai trò hoặc tài khoản bị khóa | API trả 401 hoặc 403, giao diện về trang đăng nhập | Đạt |
| Gửi email lỗi | Đăng ký: không tạo tài khoản. Cấp lại: giữ mật khẩu cũ và yêu cầu | Đạt |

### Email thật

Lượt T5 gửi thư vào hộp thư giả Mailpit. Bằng chứng gửi qua Gmail lấy từ [lần thử ngày 24/12/2026][G] trên `a0bb54b`: 4 thư kích hoạt và 1 thư mật khẩu mới. Mã gửi thư không đổi từ bản đó.

## 3. Lỗi tìm thấy và đã sửa trong T5

| Lỗi | Sửa ở |
|---|---|
| Ảnh trên 8 MB bị báo thành mất kết nối khi đăng ký | #65 |
| Hai route phòng học thiếu cờ chuyển về trang đăng nhập khi bị từ chối | #66 |
| Popup chi tiết môn bị treo khi đổi vai trò ở tab khác | #68 |
| Kéo chọn chữ ra ngoài làm popup tự đóng | #68 |
| Gõ URL của vai trò khác thì về trang chủ của mình thay vì trang đăng nhập | #73 |

Hai lỗi No10 của mốc trước nằm trong [hồ sơ xử lý lỗi T4](../t4/known-issues.md).

## 4. Hạn chế đã biết

- Batch chưa được thử tự chạy theo lịch bằng Task Scheduler trên Windows. Nhóm mới thử tạo, xem và xóa lịch.
- Đổi mật khẩu không đăng xuất các thiết bị khác.
- Ứng dụng cần PHP 8.6 theo đề. Trên PHP 8.0, màn giảng đường và xếp lịch lỗi vì thiếu hàm `mb_trim()`.
- API mẫu `announcement.php` của bộ khung trả 500 vì database không có bảng `announcements`. API này nằm ngoài đề No2.

## 5. Xác nhận nghiệm thu

- [x] Phần A: [Duy xác nhận][B].
- [x] Phần B: [Hà xác nhận][B60].
- [x] Phần C và tích hợp: [Thắng xác nhận][RC].
- [x] Hà [tổng kết và đóng #61][TK].

## 6. Hồ sơ nộp · Issue #64

- [x] Mã nguồn PHP và Vue, [SQL và dữ liệu mẫu](../../database/README.md).
- [x] [Hướng dẫn cài đặt, tài khoản demo và kịch bản demo](../../README.md).
- [x] Cài thử từ thư mục trống trên `535e846`: cài và chạy được, demo đạt 25/25 ([kết quả của Thắng][CT]).
- [x] Checklist BB/NC và kết quả kiểm thử.
- [x] Báo cáo [phần A](bao-cao-phan-a.md), [phần B](bao-cao-phan-b.md) và [phần C](bao-cao-phan-c.md).
- [ ] [Báo cáo chung và bảng đóng góp của ba thành viên](bao-cao-cuoi-ky.md) (#63).
- [ ] Quyết định giữ hay bỏ `announcement.php` trong gói nộp.
- [ ] Cả nhóm diễn tập demo trên bản cuối và xác nhận gói nộp.

[A]: https://github.com/vuha410/team_13_no02/issues/61#issuecomment-8284247807
[B]: https://github.com/vuha410/team_13_no02/issues/61#issuecomment-8285446245
[B60]: https://github.com/vuha410/team_13_no02/issues/60#issuecomment-8285384720
[D60]: https://github.com/vuha410/team_13_no02/issues/60#issuecomment-8153842295
[C]: https://github.com/vuha410/team_13_no02/issues/61#issuecomment-8284788634
[RC]: https://github.com/vuha410/team_13_no02/issues/61#issuecomment-8285078253
[TK]: https://github.com/vuha410/team_13_no02/issues/61#issuecomment-8285612976
[V]: https://github.com/vuha410/team_13_no02/pull/56#issuecomment-8138502184
[G]: https://github.com/vuha410/team_13_no02/pull/55#issuecomment-8038285628
[CT]: https://github.com/vuha410/team_13_no02/issues/64#issuecomment-8285750711
