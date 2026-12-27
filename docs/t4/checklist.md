# Nghiệm thu T4 · Issue #41

Đợt đầu ngày 24/12/2026 trên [main tại a0bb54b](https://github.com/vuha410/team_13_no02/commit/a0bb54b9f05f64204e7149f72574a225fccad180), gồm cả hồi quy T2. Dùng Chromium, Vue 3.5.47, Node 26.14.0 LTS, npm 11.19.1, PHP 8.6.1 (mốc 8.6.0), MySQL 8.4.13 riêng. PHP có PDO, pdo_mysql, mbstring, ctype, session, fileinfo và openssl.

PASS là ca đã chạy đạt yêu cầu, FAIL là ca đã chạy sai kết quả, BLOCKED là thiếu điều kiện chạy, NOT RUN là chưa chạy. Các dòng ghi API dùng PHP và MySQL trực tiếp. Các dòng ghi Vue đi qua giao diện thật. Đợt đầu kiểm tra lỗi gửi khi thiếu SMTP. Hai ca gửi thành công do Thắng chạy bổ sung trên cùng bản mã nguồn.

## A · Nguyễn Văn Thắng

| Mã | Kiểm tra | Mong đợi | Thực tế | Trạng thái | Đối chiếu |
|---|---|---|---|---|---|
| No1 | Vue đăng nhập, đăng xuất hai vai trò | Vào đúng khu vực, thoát về đăng nhập | Admin mở quản lý, Giáo vụ mở lịch, Logout trả 200 cả hai | PASS | #6 |
| No1 | API phòng và danh mục lịch | Chỉ đúng vai trò được đọc | Khách 401/403, Admin 200/403, Giáo vụ 403/200 theo thứ tự | PASS | #3 |
| No12 | Vue để trống, nhập đủ, xác nhận và sửa lại | Báo lỗi từng trường, cho xác nhận lại | 422 với 4 lỗi rồi hai lần 200 | PASS | #52 |
| No12 | API avatar và lỗi gửi | Từ chối ảnh giả, không lưu user hoặc ảnh khi lỗi | PNG giả 422, PNG thật 200 ở bước xác nhận. Ghi trả 500 khi thiếu SMTP, còn 1 user mẫu, không còn ảnh thử | PASS | #52 |
| No13 | API dùng user thử tạo trong DB, token thiếu, sai, hết hạn, hợp lệ và dùng lại | Chỉ kích hoạt một lần | 404, 404, 410. Hai yêu cầu đồng thời nhận 200 và 404, dùng lại 404. Đăng nhập trước/sau là 403/200 | PASS | #45 |
| No11 | API tìm user, hai Admin khóa cùng lúc, mở khóa | Một lần khóa thành công, mất phiên ngay | Tìm trả 200, khóa 200/409, request kế 401, đăng nhập 403 rồi 200 sau mở khóa | PASS | #53 |
| No11 | Xóa user | Chặn người đã xếp lịch | User mẫu 422, user thử chưa xếp lịch 200 | PASS | #53 |
| No1 | API quên mật khẩu trong cùng phiên | Tối đa 5 lần trong 10 phút | 5 lần 200, lần 6 trả 429 | PASS | #44 |
| No11 | Admin reset khi thiếu SMTP | Giữ mật khẩu và yêu cầu | 500, hash không đổi, cờ vẫn bằng 1 | PASS | #53 |
| No12–13 | Vue đăng ký có PNG, kích hoạt qua Gmail | Nhận thư, liên kết chỉ dùng một lần | Xác nhận 200, tạo 201. Đăng nhập trước/sau 403/200. MySQL đổi trạng thái 0 → 1, xóa token và hạn. Dùng lại trả 404 | PASS | [Thắng][A] |
| No11–12 | Đăng ký và reset đồng thời | Mỗi tài khoản nhận đúng một thư cho mỗi thao tác thành công | Cùng email có 1 lần 201, 5 lần 422, 1 dòng DB và 1 ảnh. Hai email khác nhau đều 201. Bốn Admin reset nhận 1 lần 200, 3 lần 409. Hash đổi, cờ về 0, mật khẩu cũ 401, mật khẩu mới đăng nhập được | PASS | [Thắng][A] |

[Thắng kiểm thử lại][A] trên `a0bb54b` với PHP 8.6 (6 worker), MySQL 8.4 riêng, Vite, Chromium và SMTP Gmail thật. Hộp thư nhận đúng 4 thư kích hoạt và 1 thư mật khẩu mới.

## B · Trần Văn Duy

| Mã | Kiểm tra | Mong đợi | Thực tế | Trạng thái | Đối chiếu |
|---|---|---|---|---|---|
| No5–7 | Vue tạo, sửa lại trước khi ghi, sửa phòng và API lọc theo tòa, số phòng, sức chứa, khả dụng | Đúng phòng và thiết bị | T101 thuộc GD99, 55 lên 56 chỗ, có Máy chiếu và Điều hòa | PASS | #18, #48 |
| No8–10 | Vue tạo môn, sửa lại, đổi giáo viên, API tìm theo từ khóa, năm và kỳ | Lưu đúng thông tin và thiết bị | Kỳ 1 năm 2026–2027, trắc nghiệm, 80 sinh viên, yêu cầu Máy chiếu. DB ghi giáo viên mới | PASS | #49, #50, #54 |
| No5, No8 | Xóa phòng và môn trước/sau xóa lịch | Chặn khi còn lớp | API trả 422 cả hai, Vue xóa được sau khi gỡ lịch, API trả 200 | PASS | #17, #49 |
| No5–10 | API xác nhận trống, phân trang với dữ liệu tạm | Báo lỗi, chỉ nhận 10 hoặc 20 dòng | Trống và 11 dòng trả 422. Trang 10 dòng tách phòng 10+5, môn 10+4. Trang 20 trả đủ 15 và 14 | PASS | #33–36 |

[Duy xác nhận bốn dòng trên][B] tại `a0bb54b`. Lần bổ sung dùng PHP 8.0.30 và MariaDB 10.4.32, chỉ đổi collation thành `utf8mb4_unicode_ci` trên bản SQL thử riêng. Duy đối chiếu Vue bằng cách đọc mã.

### Hồi quy khi sửa dữ liệu đã có lịch

Theo [đề nghị trên PR #55][R], chạy API ngày 27/12/2026 với PHP 8.6.1 và MySQL 8.4.13 riêng. Mã PHP và SQL tại `636db72` giống `a0bb54b`. Mỗi ca bắt đầu từ WEB-01 của môn 1, 30 sinh viên, A101, thứ 2 tiết 1–3, HK1 năm 2026–2027. Hai mã HTTP lần lượt là xác nhận và cập nhật. Đã hoàn nguyên sau mỗi ca.

| Mã | Kiểm tra | Mong đợi | Thực tế | Trạng thái | Đối chiếu |
|---|---|---|---|---|---|
| No7 | A101 từ 60 xuống 29 chỗ | Không đề xuất cho lớp mới 30 người | 200/200, DB ghi 29, lịch cũ còn 30 người, A101 bị loại | PASS | No16 §1.2 |
| No7 | Bỏ Khả dụng | Giữ lịch cũ và loại khỏi đề xuất | 200/200, cờ về 0, lịch không đổi, A101 bị loại | PASS | No7 §1, #33 |
| No7 | Bỏ máy chiếu mà môn yêu cầu | Không đề xuất cho môn cần máy chiếu | 200/200, DB chỉ còn điều hòa, lịch không đổi, A101 bị loại | PASS | No16 §1.2 |
| No10 | Giảm giới hạn môn từ 60 xuống 29 | Tổng đã xếp không vượt giới hạn | 200/200, DB ghi 29 trong khi tổng là 30 | FAIL | [Lỗi 1](known-issues.md#loi-1) |
| No10 | Đổi HK1 sang HK2 cùng năm | Không giao tiết với lớp HK2 tại A101 thứ 2 tiết 3–5 | 200/200, DB ghi HK2, hai lớp dùng chung tiết 3 | FAIL | [Lỗi 2](known-issues.md#loi-2) |
| No10 | Đổi mã năm 2026 sang 2027 cùng HK1 | Không giao tiết với lớp năm 2027 tại A101 thứ 2 tiết 3–5 | 200/200, DB ghi 2027, hai lớp dùng chung tiết 3 | FAIL | [Lỗi 2](known-issues.md#loi-2) |

No7 dùng truy vấn phòng cho môn 1, 30 người, thứ 4 tiết 1–3. Trước khi sửa có A101, sau từng thay đổi danh sách rỗng. Với sức chứa và thiết bị, PASS chỉ tính cho quy tắc đề xuất. Đề chưa quy định xử lý lớp cũ trong hai trường hợp này.

## C · Vũ Thị Hà

| Mã | Kiểm tra | Mong đợi | Thực tế | Trạng thái | Đối chiếu |
|---|---|---|---|---|---|
| SQL | Nạp schema rồi seed vào DB trống | Có quan hệ và dữ liệu demo | 11 bảng, 10 khóa ngoại, 2 tòa, 3 phòng, 2 môn, 2 lịch | PASS | #1 |
| Danh mục | Vue tải năm, kỳ, thiết bị và nhãn môn | Phân biệt hai môn trùng tên | 2 năm, 3 kỳ, 6 thiết bị. Lập trình Web hiện riêng theo từng kỳ | PASS | #5 |
| No2–4 | Vue tạo, sửa lại, cập nhật và xóa. API tìm mã | Chặn xóa tòa còn phòng | GD99 từ 3 lên 4 tầng, tìm thấy 1 phòng. Xóa trả 422, sau khi gỡ phòng trả 200 | PASS | #42 |
| No2–3 | API phân trang và xác nhận trống | Chỉ nhận 10 hoặc 20 dòng | 14 tòa tách 10+4 hoặc hiện đủ 14. Cỡ 11 và dữ liệu trống trả 422 | PASS | #15, #16 |
| No15 | Vue lọc năm, kỳ, tòa, phòng và môn | Lưới và danh sách khớp DB | T41 ở T101 thứ 3 tiết 2–4, 30/55 chỗ. Lọc còn 1 lớp | PASS | #46 |
| No16 | Vue chọn GD99 và đăng ký | Chỉ hiện phòng phù hợp, lưu đúng lớp | T101 dư 25 chỗ, nhãn Dư ít. Xác nhận 200, ghi 201, DB có lớp ID 3 | PASS | #47 |
| No16 | API kiểm tra sức chứa, thiết bị và khả dụng | Loại phòng không đáp ứng | Loại A102 ngừng dùng và B201 thiếu máy chiếu. Bỏ yêu cầu thiết bị thì có B201. Với 57 người chỉ còn A101 | PASS | #47 |
| No16 | API giao tiết, kỳ, năm và thứ tự | Loại phòng bận cùng kỳ và năm, xếp theo chỗ rồi số phòng | Thứ 2 tiết 2–3 chỉ có C101, T101 cùng 56 chỗ. Đổi kỳ hoặc năm thì thêm A101 60 chỗ ở cuối | PASS | #47 |
| No16 | Tổng sĩ số và hai phiên đặt giao tiết | Chặn vượt giới hạn và ghi trùng | 30+51 vượt 80 trả 422. Hai phiên đặt T101 thứ 6 tiết 1–3 và 2–4 trả 201/422, DB chỉ thêm một dòng | PASS | #47 |
| No17 | Vue đổi tên giữ phòng và tiết, API sửa quá sức chứa | Không tự trùng, lỗi giữ nguyên dữ liệu | T41 thành T41B cùng ID. Sửa lên 70 người trả 422, toàn bộ dòng không đổi | PASS | #51 |
| No15 | Vue xóa lịch và dọn dữ liệu demo | Không mất lịch mẫu | Xóa trả 200, lưới kỳ 1 còn WEB-01. Sau dọn còn 2 lịch, 2 môn, 3 phòng, 2 tòa, 2 liên kết thiết bị môn và 4 liên kết thiết bị phòng | PASS | #46, #41 |
| T4 | Kiểm tra cú pháp và build | Không có lỗi | 30 tệp PHP hợp lệ, npm ci và npm run build thành công | PASS | #41 |

## Bằng chứng kế thừa

Các kết quả sau do tác giả PR ghi nhận trước khi tích hợp. Kết quả SMTP trên bản tích hợp được ghi riêng ở phần A.

- [PR #43](https://github.com/vuha410/team_13_no02/pull/43), `a0477cb` — Gmail nhận hai mẫu thư dùng chung.
- [PR #52](https://github.com/vuha410/team_13_no02/pull/52), `774ea9d` — thư kích hoạt thật, đăng nhập trước và sau kích hoạt, dùng lại liên kết. Thử đăng ký đồng thời dùng SMTP giả.
- [PR #53](https://github.com/vuha410/team_13_no02/pull/53), bản thử `6f27dc0`, HEAD `4b4be0a` — Gmail nhận mật khẩu mới, hash thay đổi và cờ về 0. Thử reset đồng thời dùng SMTP giả.

## Tổng hợp và xác nhận

27 mục ban đầu đều PASS. Sáu ca bổ sung có 3 PASS và 3 FAIL. Tổng 33 mục gồm 30 PASS, 3 FAIL, 0 BLOCKED và 0 NOT RUN.

- [x] [Thắng xác nhận phần A][A], gồm gửi thư thật và các ca đồng thời.
- [x] [Duy xác nhận bốn dòng ban đầu của phần B][B].
- [ ] Đối chiếu với Duy về hồi quy sửa phòng, môn đã có lịch và chốt cách xử lý hai lỗi No10.
- [ ] Hà đối chiếu phần C, kết quả demo và [lỗi còn lại](known-issues.md) trước khi chốt #41.

[A]: https://github.com/vuha410/team_13_no02/pull/55#issuecomment-8038285628
[B]: https://github.com/vuha410/team_13_no02/pull/55#issuecomment-8059023240
[R]: https://github.com/vuha410/team_13_no02/pull/55#issuecomment-8059878570
