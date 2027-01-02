# Báo cáo cuối kỳ – Hệ thống quản lý giảng đường

**Team13 – Đề No2**

## 1. Giới thiệu đề tài

Hệ thống giúp nhà trường quản lý giảng đường và xếp lớp vào phòng phù hợp với sĩ số, thiết bị và thời gian học. Admin quản lý tài khoản Giáo vụ, giảng đường, phòng học và môn học. Giáo vụ quản lý hồ sơ cá nhân, tra cứu thời khóa biểu, đăng ký và điều chỉnh lịch học.

Nhóm dùng Vue 3.5.47 với Node.js 26.x LTS để xây dựng giao diện. Vue gửi yêu cầu HTTP đến API PHP 8.6.x. PHP kiểm tra phiên đăng nhập, quyền và dữ liệu đầu vào, sau đó truy vấn MySQL 8.4 và trả kết quả JSON cho giao diện.

## 2. Phân công và đóng góp thành viên

| Thành viên và báo cáo cá nhân | Công việc chính | BB | NC |
|---|---|---:|---:|
| [A · Nguyễn Văn Thắng](bao-cao-phan-a.md) (@nguyenthangdev) | No1, No11–No14. Xử lý phiên, phân quyền, email, hồ sơ và tác vụ xóa tài khoản chưa kích hoạt. Xây dựng giao diện dùng chung, thanh điều hướng và sửa chuyển hướng khi sai vai trò. | 10 | 1 |
| [B · Trần Văn Duy](bao-cao-phan-b.md) (@duy-tranvan) | No5–No10. Khởi tạo khung Vue và lớp gọi API dùng chung. Quản lý phòng, môn và thiết bị, kiểm tra dữ liệu và xử lý giao dịch. Sửa lỗi khóa chéo, giới hạn sĩ số, giao tiết và điều hướng trang phòng học. | 12 | 0 |
| [C · Vũ Thị Hà](bao-cao-phan-c.md) (@vuha410), trưởng nhóm | No2–No4, No15–No17. Thiết kế cơ sở dữ liệu, dữ liệu mẫu và danh mục. Xây dựng chức năng đề xuất phòng, lưu lịch đồng thời và popup chi tiết. Phân công, điều phối, tích hợp, nghiệm thu và tổng hợp tài liệu. | 12 | 1 |
| **Tổng** | **Khối lượng theo phân công** | **34** | **2** |

Các số trên là điểm khối lượng bắt buộc (BB) và nâng cao (NC) theo [bảng phân công](https://github.com/vuha410/team_13_no02/blob/fb1f6e4fc24a7b816a0af5958b0ca3d72a01354b/docs/assigne_list.md#L96-L125). Nhóm dùng chúng để phân chia công việc, không tự chấm điểm học phần.

Theo [phân công rà chéo](https://github.com/vuha410/team_13_no02/issues/63#issuecomment-8152011437), Thắng rà phần C, Duy rà phần A và Hà rà phần B. Các báo cáo cá nhân ghi nhận đóng góp tại thời điểm từng phần được viết. Duy triển khai [đăng ký phòng](https://github.com/vuha410/team_13_no02/pull/24), Hà [tích hợp chức năng này](https://github.com/vuha410/team_13_no02/pull/25) và hoàn thiện [hướng dẫn cài đặt](https://github.com/vuha410/team_13_no02/pull/69). Ở [#76](https://github.com/vuha410/team_13_no02/pull/76), Thắng cập nhật README và checklist T5, Duy và Hà duyệt, Hà gộp vào nhánh chính.

## 3. Kết quả thực hiện

Nhóm đã nghiệm thu các chức năng trong [đặc tả No2](https://github.com/vuha410/team_13_no02/blob/fb1f6e4fc24a7b816a0af5958b0ca3d72a01354b/docs/No2_quan_ly_giang_duong.md) và ghi kết quả từng mục trong [checklist T5](checklist.md).

- **Tài khoản (No1, No11–No14).** Người dùng đăng nhập và vào trang chủ theo vai trò. PHP kiểm tra quyền ở từng API. Giáo vụ đăng ký, kích hoạt qua email, sửa hồ sơ và đổi mật khẩu. Hệ thống hỗ trợ quên mật khẩu và cho phép Admin quản lý tài khoản, cấp lại mật khẩu qua email.
- **Giảng đường, phòng và môn (No2–No10).** Admin tìm kiếm, đăng ký, sửa và xóa dữ liệu theo ràng buộc liên quan. Khi lưu phòng hoặc môn, hệ thống đồng bộ thiết bị trong cùng giao dịch và hoàn tác nếu có lỗi. Sửa môn phải bảo toàn giới hạn sĩ số và tránh gây trùng lịch khi đổi năm hoặc kỳ.
- **Thời khóa biểu (No15–No17).** Giáo vụ lọc lịch, xem lưới hoặc danh sách, xem chi tiết lớp và môn, đăng ký, sửa và xóa lịch. Hệ thống đề xuất phòng đang sử dụng được, đủ chỗ, đủ thiết bị, đúng giảng đường nếu có chọn và trống trong toàn bộ khoảng tiết. Khi lưu, máy chủ khóa môn rồi phòng, khóa thêm lịch nếu đang sửa và kiểm tra lại trước khi ghi. Lịch đang sửa được loại khỏi phép kiểm tra tên lớp, tổng sĩ số và giao tiết. Nếu phòng vừa bị người khác đặt, giao dịch thất bại và lịch cũ được giữ nguyên.

Hai mục NC đã thực hiện gồm [tác vụ định kỳ xóa tài khoản chưa kích hoạt quá một ngày](https://github.com/vuha410/team_13_no02/pull/72) và [popup chi tiết lớp, môn](https://github.com/vuha410/team_13_no02/pull/68). Trong No15, xem chi tiết là yêu cầu BB. Phần NC cho phép xem ngay trên thời khóa biểu và giữ nguyên kết quả lọc khi đóng popup.

## 4. Tích hợp và kết quả kiểm thử

Nhóm [chốt nghiệm thu T5](https://github.com/vuha410/team_13_no02/issues/61#issuecomment-8285612976) ngày 01/01/2027 trên [`cb1a4ba`](https://github.com/vuha410/team_13_no02/commit/cb1a4ba92cf7690d5dd2fed33bfb6fc6dfe7ddc3). Từ bản này đến [`e717d8b` sau #76](https://github.com/vuha410/team_13_no02/compare/cb1a4ba...e717d8b), chỉ README, hồ sơ T5 và ảnh thay đổi. Bảng dưới tách từng lượt theo môi trường và phạm vi. Nhóm không cộng các bộ kiểm thử có phần trùng nhau.

| Lượt kiểm thử | Phiên bản và môi trường | Kết quả |
|---|---|---|
| [Thắng kiểm thử A](https://github.com/vuha410/team_13_no02/issues/61#issuecomment-8284247807) | `cb1a4ba`, PHP 8.6.0, MySQL 8.4.13, Node 26.14.0, Chromium 156 | 140/140 API và SQL, 61/61 giao diện. [Duy xác nhận](https://github.com/vuha410/team_13_no02/issues/61#issuecomment-8285446245). |
| [Duy kiểm tra B sau #68](https://github.com/vuha410/team_13_no02/issues/61#issuecomment-8285446245) | `ae4b932`, PHP 8.0.30, MariaDB 10.4.32 | 28/28 yêu cầu HTTP. Lượt này không chạy trình duyệt. Giáo vụ chỉ đọc chi tiết môn, Admin vẫn quản trị được. [Hà nghiệm thu B](https://github.com/vuha410/team_13_no02/issues/61#issuecomment-8285394464) dựa trên [#60](https://github.com/vuha410/team_13_no02/issues/60#issuecomment-8285384720), #55, #56 và [#66](https://github.com/vuha410/team_13_no02/pull/66). |
| [Hà kiểm thử C và tích hợp](https://github.com/vuha410/team_13_no02/issues/61#issuecomment-8284788634) | `cb1a4ba`, Windows 11, PHP 8.6.1, MySQL 8.4.13, Node 26.15.1, Edge 159 | 100 ID API/SQL và 18 nhóm giao diện, tổng 118 PASS trong bộ này. |
| [Thắng kiểm tra độc lập C](https://github.com/vuha410/team_13_no02/issues/61#issuecomment-8285078253) | `cb1a4ba`, PHP 8.6.0, MySQL 8.4.13, Node 26.14.0, Chromium 156 | 110/110 API và SQL, 57/57 giao diện. |

**Luồng tích hợp.** Admin tạo giảng đường GD99, phòng D992 có 55 chỗ, máy chiếu và điều hòa, rồi tạo môn Kiểm thử T61 có 80 sinh viên, yêu cầu máy chiếu. Giáo vụ đăng ký lớp T61 sĩ số 30, đổi tên thành T61B, giữ phòng D992 và thời gian thứ 3 tiết 2–4. Lưới, danh sách và popup đều khớp dữ liệu SQL. Phòng còn 25 chỗ.

**Các trường hợp biên.** Phòng thiếu một chỗ, thiếu thiết bị hoặc ngừng sử dụng đều bị loại. Sửa giữ nguyên lịch không tự báo trùng. Với cùng phòng, thứ, năm và kỳ, tiết 1–3 và 3–5 giao nhau tại tiết 3, còn tiết 1–3 và 4–5 là hai khoảng liền kề nên đều lưu được. Khi hai Giáo vụ cùng đặt một phòng vào cùng giờ, chỉ một người lưu thành công. Khi hai lớp 41 và 40 sinh viên cùng được đăng ký cho môn giới hạn 80, lượt thử ghi nhận một lớp với 41 sinh viên.

**Hồi quy và bằng chứng kế thừa.** [T4](../t4/checklist.md) đạt 33/33 mục. Sau khi Duy sửa No10, [Thắng kiểm tra #56](https://github.com/vuha410/team_13_no02/pull/56#issuecomment-8138502184) trên PHP 8.6.0 và MySQL 8.4.13, đạt 50/50 API/SQL và hoàn thành 240 vòng đồng thời. Với 30 sinh viên đã xếp, hệ thống chặn giảm giới hạn xuống 29, cho phép 30 hoặc 31 và chặn đổi năm hoặc kỳ gây giao tiết. Thay đổi yêu cầu thiết bị không làm mất lịch cũ. Khi xếp hoặc sửa lịch, phòng phải đáp ứng yêu cầu mới.

Lượt T5 dùng hộp thư thử nghiệm Mailpit. [Lượt Gmail thật ở T4](https://github.com/vuha410/team_13_no02/pull/55#issuecomment-8038285628) nhận bốn thư kích hoạt và một thư cấp lại mật khẩu. Lượt kiểm tra hướng dẫn tại [#76](https://github.com/vuha410/team_13_no02/pull/76) dùng Node 24.14.0, tách riêng khỏi nghiệm thu T5 trên Node 26.

## 5. Hạn chế

- Nhóm đã thử chạy tác vụ xóa tài khoản bằng lệnh và cron trên Linux. Chưa kiểm thử toàn bộ quá trình tự chạy theo lịch trên Windows Task Scheduler.
- Đổi mật khẩu chưa đăng xuất các phiên trên thiết bị khác.
- PHP 8.0.30 thiếu `mb_trim()`, gây [lỗi khi lưu lịch trên máy thử của Duy](https://github.com/vuha410/team_13_no02/issues/60#issuecomment-8153842295). Môi trường theo đề dùng PHP 8.6.x.

## 6. Kết luận

Team13 đã hoàn thành các chức năng BB và hai mục NC đã chọn. Kết quả rà chéo xác nhận luồng từ quản lý dữ liệu đến xếp, sửa và tra cứu lịch hoạt động trên bản tích hợp đã thử. Ba thành viên phụ trách các phần riêng và cùng kiểm tra các điểm giao nhau về quyền truy cập, thiết bị, sĩ số và lịch phòng.

Nhóm còn rà cách xử lý API mẫu `announcement.php` ngoài nghiệp vụ No2, diễn tập trên bản cuối và xác nhận gói nộp theo [#64](https://github.com/vuha410/team_13_no02/issues/64).
