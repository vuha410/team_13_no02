# Phần A · Tài khoản, phân quyền và email

Người thực hiện: **Nguyễn Văn Thắng** (@nguyenthangdev). Người rà: Trần Văn Duy.

Phần A lo mọi việc liên quan đến tài khoản: đăng nhập, phân quyền, đăng ký và kích hoạt qua email, cấp lại mật khẩu, quản lý user và hồ sơ cá nhân. Các màn của phần B và C dùng chung phần kiểm tra quyền này.

## 1. Kết quả theo phân công

| Mục | Mức | Mốc | Trạng thái | PR |
|---|---|---|---|---|
| No1 · Đăng nhập, đăng xuất, phân quyền, hai trang chủ | Bắt buộc | T2 | Xong | #13, #14, #21, #73 |
| No1 · Quên mật khẩu | Bắt buộc | T4 | Xong | #44 |
| No11 · Quản lý user, cấp lại mật khẩu qua email | Bắt buộc | T4 | Xong | #53 |
| No12 · Đăng ký, gửi email kích hoạt | Bắt buộc | T4 | Xong | #52 |
| No13 · Kích hoạt tài khoản | Bắt buộc | T4 | Xong | #45 |
| No14 · Hồ sơ, đổi mật khẩu | Bắt buộc | T5 | Xong | #65 |
| Batch xóa tài khoản chưa kích hoạt | Nâng cao | T5 | Xong | #72 |

Ngoài các màn trên, phần A còn có dịch vụ gửi email dùng chung (#43) và bộ giao diện dùng chung cho cả ứng dụng (#27).

## 2. Cách hoạt động

### 2.1. Đăng nhập và phân quyền

Admin và giáo vụ dùng chung một form đăng nhập. Hệ thống tìm email trong bảng `users` trước, không có mới tìm trong `admins`. Mỗi vai trò có một khóa session riêng, nên đăng nhập vai trò này sẽ xóa vai trò kia.

Quyền được kiểm tra ở PHP trong từng yêu cầu, bằng `require_admin()` và `require_user()` trong `auth.php`. Router của Vue chỉ giúp chuyển trang cho tiện. Với giáo vụ, PHP đọc lại trạng thái tài khoản từ MySQL mỗi lần, nên tài khoản bị khóa mất quyền ngay ở yêu cầu kế tiếp mà không cần chờ đăng xuất.

### 2.2. Vòng đời tài khoản giáo vụ

| Trạng thái | Vào trạng thái này khi | Đăng nhập |
|---|---|---|
| 0 · Chưa kích hoạt | Đăng ký thành công | Bị từ chối, nhắc kiểm tra email |
| 1 · Hoạt động | Bấm liên kết trong email trong vòng 24 giờ, hoặc được admin mở khóa | Được |
| 2 · Bị khóa | Admin khóa | Bị từ chối, nhắc liên hệ quản trị viên |

**Đăng ký** gồm ba bước: nhập, xác nhận, hoàn tất. Bản ghi mới và việc gửi email nằm trong cùng một transaction. Máy chủ thư báo lỗi thì hủy bản ghi và xóa ảnh vừa tải lên, người dùng đăng ký lại được ngay.

![Bước xác nhận khi đăng ký](images/a-dang-ky-xac-nhan.png)

*Hình A1. Bước xác nhận thông tin đăng ký.*

**Kích hoạt** dùng mã ngẫu nhiên 64 ký tự và chỉ thành công một lần. Trang kích hoạt gọi API bằng `POST`, nên phần mềm quét thư mở trước liên kết bằng `GET` không làm mất mã.

**Dọn tài khoản quá hạn.** Một batch PHP chạy bằng dòng lệnh, lập lịch mỗi giờ, xóa các tài khoản chưa kích hoạt đã tạo quá 24 giờ. Điều kiện được kiểm tra lại ngay trong câu `DELETE`, nên tài khoản vừa kích hoạt không bị xóa nhầm. Ảnh chỉ bị xóa sau khi MySQL đã ghi xong. Mỗi lượt chạy ghi một dòng nhật ký. Gọi batch qua trình duyệt thì nhận 404.

### 2.3. Cấp lại mật khẩu

1. Giáo vụ gửi yêu cầu từ trang đăng nhập. Thông báo luôn giống nhau, không cho biết email đó có tài khoản hay không.
2. Admin thấy yêu cầu trong màn Quản lý user và bấm cấp lại.
3. Hệ thống sinh mật khẩu 10 ký tự và gửi qua email. Admin không nhìn thấy mật khẩu này. Gửi lỗi thì mật khẩu cũ vẫn dùng được và yêu cầu vẫn còn.
4. Giáo vụ đăng nhập rồi đổi sang mật khẩu riêng ở màn Hồ sơ.

### 2.4. Hồ sơ cá nhân

Giáo vụ sửa tên, avatar và mật khẩu của chính mình. PHP lấy ID từ session và bỏ qua ID gửi kèm, nên không sửa được hồ sơ của người khác. Khi đổi ảnh, ảnh cũ chỉ bị xóa sau khi MySQL đã ghi xong. Đổi mật khẩu xong, mã phiên được cấp mới.

![Màn Hồ sơ](images/a-ho-so.png)

*Hình A2. Màn Hồ sơ sau khi cập nhật, tên và ảnh trên header đổi theo.*

### 2.5. Bảo vệ dữ liệu

- Mật khẩu giáo vụ lưu bằng `password_hash()`. Mật khẩu admin lưu dạng MD5 theo quy ước của đề.
- Cookie phiên có `HttpOnly` và `SameSite=Lax`. Mã phiên được cấp mới khi đăng nhập.
- Ảnh tải lên được kiểm tra đuôi, kiểu MIME thật và dung lượng, rồi lưu với tên mới.
- Mật khẩu SMTP nằm trong tệp cấu hình cục bộ không đưa lên Git. Log lỗi gửi thư không ghi người nhận, nội dung thư hay mật khẩu.

## 3. Kiểm thử

Kiểm thử chạy trên MySQL 8.4 và PHP 8.6 với dữ liệu mẫu của nhóm, giao diện chạy trên Chromium. Trong bản nghiệm thu T4, cả 11 mục của phần A đều đạt ([checklist T4](../t4/checklist.md)).

| Phần | Số ca đạt | Bản kiểm thử |
|---|---|---|
| No11 · Quản lý user | API 76/76, giao diện 37/37 | `6f27dc0` |
| No12 · Đăng ký | API 72/72, giao diện 30/30 | `3df385a` |
| No14 · Hồ sơ, đổi mật khẩu | API 96/96, giao diện 43/43 | `48d9ff7` |
| Batch xóa tài khoản chưa kích hoạt | 50/50 | `4dc318c` |

Sau hai bản ghi trong bảng, No11 và No12 còn được cập nhật khi gộp `main` và khi sửa lỗi ở mục 4. Các ca chính đã chạy lại trên bản cập nhật và đều đạt. Bộ ca của No14 gồm cả phần chạy lại đăng ký và xóa user. Ở bản `48d9ff7`, các ca API chạy trên cả PHP 8.6.0 và 8.0.30, các ca giao diện chạy trên PHP 8.0.30.

**Nghiệm thu T5.** Ngày 01/01/2027, toàn bộ phần A được chạy lại trên `main` `cb1a4ba` với PHP 8.6.0, MySQL 8.4.13, Node 26.14.0 và Chromium: API và SQL đạt 140/140, giao diện đạt 61/61. Lượt này gồm cả batch ([kết quả ở #61](https://github.com/vuha410/team_13_no02/issues/61#issuecomment-8284247807)). Thư trong lượt này gửi qua hộp thư giả Mailpit, không gửi lại qua Gmail. Phần mã gửi thư không đổi kể từ T4, nên bằng chứng email thật vẫn lấy từ lần thử với Gmail dưới đây.

**Email thật.** Ngày 24/12/2026, bản tích hợp `a0bb54b` được thử với Gmail. Hộp thư nhận đúng 5 thư: 4 thư kích hoạt và 1 thư mật khẩu mới. Liên kết kích hoạt dùng được một lần, mở lại thì bị từ chối. Mật khẩu trong thư đăng nhập được.

![Năm thư trong hộp thư Gmail](images/a-gmail.png)

*Hình A3. Năm thư hệ thống gửi tới Gmail, mật khẩu đã che.*

**Thao tác đồng thời.** Các ca sau chạy cùng lần thử với Gmail:

| Tình huống | Kết quả |
|---|---|
| 6 phiên đăng ký cùng một email | 1 phiên thành công, 5 phiên báo email đã đăng ký, chỉ 1 thư được gửi |
| 2 phiên đăng ký hai email khác nhau | Cả hai thành công |
| 4 phiên admin cùng cấp lại một mật khẩu | 1 phiên thành công, 3 phiên báo yêu cầu đã được xử lý, chỉ 1 thư được gửi |

## 4. Lỗi đáng chú ý đã xử lý

**Báo nhầm “Email đã được đăng ký”.** Khi review #52, Hà chỉ ra rằng hai người đăng ký hai email khác nhau cùng lúc có thể khiến MySQL báo deadlock, và mã khi đó hiểu nhầm thành trùng email. Thử lại với 6 email mới cùng lúc, 36 trên 120 yêu cầu bị báo sai. Cách sửa là dùng mức cô lập `READ COMMITTED` cho transaction này và tự chạy lại khi gặp deadlock, trước bước gửi thư. Sau khi sửa, 120 trên 120 yêu cầu thành công.

**Ảnh quá lớn bị báo thành mất kết nối.** Với ảnh trên 8 MB, máy chủ PHP từ chối trước khi mã của nhóm chạy, nên Vue báo “Không kết nối được máy chủ”. Lỗi được phát hiện khi làm No14 và đã sửa ở cả màn đăng ký lẫn màn hồ sơ trong #65.

**Sai vai trò nhưng không về trang đăng nhập.** Khi chạy thử cho T5, giáo vụ gõ thẳng `/admin` hoặc URL của hai màn giảng đường, và admin gõ `/user`, đều bị đưa về trang chủ của mình thay vì trang đăng nhập như đề yêu cầu. Dữ liệu không bị lộ vì API vẫn chặn. #73 sửa ở hai route cha nên các màn con đều được áp dụng.

## 5. Hạn chế

- Batch dọn tài khoản chỉ chạy khi máy chủ đã được đặt lịch. Lịch bằng cron trên Linux đã chạy thử được. Trên Windows mới thử tạo và xóa lịch, chưa để batch tự chạy.
- Giới hạn 5 yêu cầu quên mật khẩu trong 10 phút tính theo phiên như đề yêu cầu, nên xóa cookie thì đếm lại từ đầu. Đăng nhập sai chưa bị giới hạn số lần.
- Đổi mật khẩu không đăng xuất các thiết bị khác đang đăng nhập.
- Admin bị tắt kích hoạt trong MySQL vẫn giữ phiên hiện tại cho đến khi đăng xuất hoặc phiên hết hạn. Chỉ tài khoản giáo vụ được kiểm tra lại ở mỗi yêu cầu.
- Hệ thống gửi thư ngay trong lúc xử lý, nên người đăng ký phải chờ. Lần thử với Gmail mất khoảng 5 giây.
- Kho mã chưa có bộ kiểm thử tự động. Các bộ ca ở mục 3 chạy bằng script riêng ngoài kho.

## 6. Đóng góp của Nguyễn Văn Thắng

| PR | Nội dung | Ngày gộp |
|---|---|---|
| [#13](https://github.com/vuha410/team_13_no02/pull/13) | Session và kiểm tra quyền dùng chung | 09/12/2026 |
| [#14](https://github.com/vuha410/team_13_no02/pull/14) | API đăng nhập, đăng xuất và phiên | 10/12/2026 |
| [#21](https://github.com/vuha410/team_13_no02/pull/21) | Màn đăng nhập, header, hai trang chủ và router | 10/12/2026 |
| [#27](https://github.com/vuha410/team_13_no02/pull/27) | Giao diện dùng chung cho các màn | 14/12/2026 |
| [#45](https://github.com/vuha410/team_13_no02/pull/45) | No13 · Kích hoạt tài khoản | 20/12/2026 |
| [#43](https://github.com/vuha410/team_13_no02/pull/43) | Dịch vụ gửi email dùng chung | 21/12/2026 |
| [#44](https://github.com/vuha410/team_13_no02/pull/44) | No1 · Quên mật khẩu | 21/12/2026 |
| [#52](https://github.com/vuha410/team_13_no02/pull/52) | No12 · Đăng ký tài khoản | 24/12/2026 |
| [#53](https://github.com/vuha410/team_13_no02/pull/53) | No11 · Quản lý user | 24/12/2026 |
| [#65](https://github.com/vuha410/team_13_no02/pull/65) | No14 · Hồ sơ và đổi mật khẩu | 01/01/2027 |
| [#73](https://github.com/vuha410/team_13_no02/pull/73) | Sai vai trò thì về trang đăng nhập | 01/01/2027 |
| [#72](https://github.com/vuha410/team_13_no02/pull/72) | Batch xóa tài khoản chưa kích hoạt | 01/01/2027 |

**Review và kiểm thử chéo.** Thắng review 19 PR của hai thành viên còn lại, gồm 14 PR của Hà và 5 PR của Duy. Hai việc có ảnh hưởng nhiều nhất đến bản tích hợp:

- Khi review màn sửa môn học ([#54](https://github.com/vuha410/team_13_no02/pull/54)), phát hiện deadlock khi nhiều admin sửa các môn khác nhau cùng lúc. Duy đã sửa trước khi gộp. Lần review này cũng nêu nguy cơ sửa môn làm sai lịch đã xếp, về sau được xác nhận là hai lỗi của No10.
- Kiểm thử bản sửa hai lỗi đó ([#56](https://github.com/vuha410/team_13_no02/pull/56)): 50 trên 50 ca API và SQL đạt trên MySQL 8.4.13 và PHP 8.6.0, 240 vòng thao tác đồng thời không để lại dữ liệu sai. Hà dùng kết quả này để duyệt PR.
