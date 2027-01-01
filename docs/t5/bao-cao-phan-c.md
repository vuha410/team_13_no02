# Phần C · Giảng đường, danh mục và thời khóa biểu

Người thực hiện: **Vũ Thị Hà** (@vuha410). Người rà: Nguyễn Văn Thắng (@nguyenthangdev) theo [phân công #63](https://github.com/vuha410/team_13_no02/issues/63#issuecomment-8152011437).

Phần C kết nối dữ liệu giảng đường, phòng và môn học để Giáo vụ xếp lịch. Khi nhiều người cùng thao tác, hệ thống phải giữ đúng sức chứa, giới hạn sinh viên của môn và lịch sử dụng từng phòng.

## 1. Kết quả theo phân công

| Mục | Mức | Mốc | Trạng thái | PR |
|---|---|---|---|---|
| No2 · Tìm kiếm và xóa giảng đường | Bắt buộc | T2 | Xong | #20 |
| No3 · Đăng ký giảng đường | Bắt buộc | T2 | Xong | #22 |
| No4 · Sửa giảng đường | Bắt buộc | T4 | Xong | #42 |
| Dữ liệu mẫu và danh mục dùng chung | Bắt buộc | T2 | Xong | #9, #10 |
| No15 · Tìm kiếm, quản lý lịch và xem chi tiết | Bắt buộc | T4 | Xong, hoàn thiện chi tiết ở T5 | #46, #68 |
| No16 · Đăng ký lịch và đề xuất phòng | Bắt buộc | T4 | Xong | #47 |
| No17 · Sửa lịch | Bắt buộc | T4 | Xong | #51 |
| No15 · Popup chi tiết lớp và môn | Nâng cao | T5 | Xong | #68 |

Theo [bảng phân công](https://github.com/vuha410/team_13_no02/blob/fb1f6e4fc24a7b816a0af5958b0ca3d72a01354b/docs/assigne_list.md#L114-L125), phần C có **12 điểm bắt buộc (BB) và 1 điểm nâng cao (NC)**. Theo [đặc tả No15](https://github.com/vuha410/team_13_no02/blob/fb1f6e4fc24a7b816a0af5958b0ca3d72a01354b/docs/No2_quan_ly_giang_duong.md#L1371-L1502), xem chi tiết là yêu cầu BB. Điểm NC dành cho cách hiển thị bằng popup ngay trên thời khóa biểu.

## 2. Cách hoạt động

### 2.1. Giảng đường (No2–No4)

Vue giới hạn các màn giảng đường cho Admin. PHP kiểm tra lại quyền ở API. Một từ khóa tìm gần đúng theo mã, tên hoặc ghi chú. Kết quả xếp theo ID giảm dần, mặc định 10 dòng mỗi trang và có thể chuyển sang 20. Admin phải xác nhận trước khi xóa. Giảng đường còn phòng học được giữ lại.

Đăng ký và sửa đều qua ba bước nhập, xác nhận và hoàn tất. Người dùng có thể quay lại sửa trước khi ghi dữ liệu. Mã gồm chữ in hoa và số, tối đa 10 ký tự. Tên tối đa 100 ký tự, số tầng từ 1 đến 30 và ghi chú tối đa 500 ký tự. Mã và tên phải duy nhất. Khi sửa, hệ thống bỏ qua chính bản ghi đang xét.

### 2.2. Cơ sở dữ liệu và danh mục

[Schema](../../database/schema.sql) và [dữ liệu mẫu](../../database/seed.sql) tạo nền chung cho ba phần. Các danh sách chọn lấy năm học, học kỳ và thiết bị từ `school_years`, `semesters` và `devices`. Nhãn “Tên môn (kỳ học, năm học)” giúp phân biệt các môn cùng tên. Khi tra cứu, hệ thống dùng ID môn.

### 2.3. Tra cứu thời khóa biểu (No15)

Giáo vụ chọn năm học và học kỳ, có thể lọc thêm theo giảng đường, phòng và môn. Cùng một kết quả có thể xem trên lưới theo thứ và tiết hoặc theo danh sách lớp có phân trang. Từ cả hai dạng, Giáo vụ có thể sửa lịch, xác nhận xóa hoặc chọn tên lớp và tên môn để xem chi tiết.

Popup lớp có 11 mục, gồm cả giờ học, chỗ trống, thiết bị phòng và thiết bị môn yêu cầu, người xếp lịch và lần cập nhật cuối. Popup môn có 8 mục, trong đó bảng lớp lấy toàn bộ lớp của môn và tổng sĩ số, kể cả các lớp nằm ngoài bộ lọc. PHP cho Giáo vụ đọc chi tiết môn theo ID. Tìm kiếm quản trị, thêm, sửa và xóa môn vẫn dành cho Admin.

### 2.4. Đăng ký lịch (No16)

Tên lớp không được trùng trong cùng môn. Tổng sĩ số các lớp không được vượt số sinh viên của môn. Hệ thống chỉ đề xuất phòng đang sử dụng được, đủ chỗ, đủ thiết bị và thuộc giảng đường đã chọn nếu có. Phòng phải trống trong toàn bộ khoảng tiết của cùng thứ, kỳ và năm học.

Phòng được xếp theo sức chứa tăng dần rồi theo số phòng. Dư 0–10 chỗ là “Vừa khít”, 11–30 là “Dư ít”, từ 31 là “Dư nhiều”. Khi đầu vào thay đổi, Giáo vụ tìm lại phòng. Bước xác nhận chưa ghi dữ liệu. Khi lưu, máy chủ kiểm tra lại các điều kiện.

![Đề xuất phòng D992 cho lớp T61](images/c-de-xuat-phong.png)

*Lớp T61 có 30 sinh viên. Phòng D992 có máy chiếu và còn 25 chỗ nên được xếp mức “Dư ít”.*

### 2.5. Sửa lịch (No17)

Màn sửa nạp lớp và sĩ số cũ, tự tìm phòng và chọn lại phòng cũ nếu còn phù hợp. Khi kiểm tra tên lớp, tổng sĩ số và giao tiết, hệ thống loại trừ ID lịch đang sửa. Cập nhật thành công giữ nguyên ID và `created`, lấy `user_id` từ phiên Giáo vụ. Nếu lưu thất bại, lịch cũ vẫn còn.

![Chi tiết lớp T61B sau khi sửa](images/c-chi-tiet-lop.png)

*Sau khi đổi tên thành T61B, lớp vẫn học tại D992 vào thứ 3, tiết 2–4.*

### 2.6. Kiểm tra khi nhiều người cùng xếp lịch

Trong [hàm lưu lịch](../../final-api/app/model/timetable_registration.php), PHP mở giao dịch và dùng `SELECT ... FOR UPDATE` để khóa lần lượt môn, phòng rồi đến bản ghi lịch nếu đang sửa. Sau khi có khóa, hệ thống kiểm tra lại dữ liệu, ghi và commit nếu hợp lệ, rollback khi có lỗi. Việc đặt mức cô lập `READ COMMITTED` trong [update_subject()](../../final-api/app/model/subject.php) thuộc nghiệp vụ sửa môn của phần B.

Theo [thống nhất ở #55](https://github.com/vuha410/team_13_no02/pull/55#issuecomment-8123890741), thay đổi thiết bị yêu cầu của môn vẫn giữ các lịch đã xếp. Khi đăng ký hoặc sửa lịch, phòng phải đáp ứng yêu cầu mới.

## 3. Kiểm thử

Ngày 01/01/2027, Hà [nghiệm thu phần C và luồng tích hợp](https://github.com/vuha410/team_13_no02/issues/61#issuecomment-8284788634) trên [`cb1a4ba`](https://github.com/vuha410/team_13_no02/commit/cb1a4ba92cf7690d5dd2fed33bfb6fc6dfe7ddc3), dùng Windows 11, PHP 8.6.1, MySQL 8.4.13, Node.js 26.15.1, npm 11.21.3, Vue 3.5.47, Playwright 1.66.1 và Edge 159.0.4402.78. Bản `ae4b932` chỉ bổ sung báo cáo A, B và ảnh so với bản đã thử.

| Nhóm | Kết quả |
|---|---:|
| No2–No4 | 24/24 |
| Danh mục | 4/4 |
| No15 và dữ liệu chi tiết | 11/11 |
| No16–No17 | 35/35 |
| Đối chiếu SQL và hồi quy #56 | 8/8 |
| Đồng thời và toàn vẹn dữ liệu | 6/6 |
| Phân quyền API | 12/12 |
| Giao diện Edge | 18/18 nhóm |

Tổng cộng **100 ID API/SQL và 18 nhóm giao diện** cho kết quả **118 PASS, 0 FAIL, 0 BLOCKED, 0 NOT RUN** trong phạm vi trên. Mỗi ID chạy lại chỉ tính kết quả cuối. Một nhóm giao diện có thể gồm nhiều thao tác.

**Luồng tích hợp.** Admin tạo GD99, phòng D992 có 55 chỗ, máy chiếu và điều hòa, rồi tạo môn Kiểm thử T61 có 80 sinh viên, yêu cầu máy chiếu. Sau khi Admin đăng xuất, Giáo vụ đăng ký lớp T61 sĩ số 30 vào thứ 3 tiết 2–4 rồi đổi tên thành T61B. Lưới, danh sách và popup khớp truy vấn SQL. Lịch giữ ID 3 và `user_id = 1` đúng phiên Giáo vụ. Với 30 sinh viên đã xếp, No10 chặn giảm giới hạn xuống 29, cho phép 30 và 31, đồng thời chặn đổi năm hoặc kỳ gây giao tiết.

**Đồng thời.** Hai tài khoản Giáo vụ dùng hai phiên và hai tiến trình PHP cùng truy cập một cơ sở dữ liệu. Ở cả năm cặp, hai luồng MySQL cùng ở trạng thái `WAITING` trước khi nhả khóa.

| Tình huống | HTTP và kết quả SQL |
|---|---|
| Cùng phòng, cùng giờ | 201/422, chỉ một lịch được ghi |
| Tiết 1–3 và 3–5 | 201/422, chặn giao tiết 3 |
| Tiết 1–3 và 4–5 | 201/201, lưu cả hai |
| Hai phòng, 41 + 40 sinh viên trên giới hạn 80 | 201/422, tổng đã lưu là 41 |
| Phòng bị chiếm khi sửa | 201/422, giữ nguyên lịch cũ |
| Kiểm tra sau tranh chấp | Không còn lịch giao tiết, môn vượt giới hạn hay giao dịch treo |

**Bằng chứng đối chiếu riêng**, không cộng vào 118 kết quả trên.

- Cả nhóm đạt [33/33 mục T4](../t4/checklist.md). Hà diễn tập lại trên `0e03f9f` ngày 29/12/2026 [ở #70](https://github.com/vuha410/team_13_no02/pull/70) và kiểm tra cài đặt sạch bằng PowerShell và Bash [ở #69](https://github.com/vuha410/team_13_no02/pull/69).
- [Thắng kiểm tra #56](https://github.com/vuha410/team_13_no02/pull/56#issuecomment-8138502184) trên MySQL 8.4.13, đạt 50/50 API/SQL và 240 vòng đồng thời. [Duy tổng hợp #60](https://github.com/vuha410/team_13_no02/issues/60#issuecomment-8285077400) với 14/14 endpoint phân quyền và 18/18 kiểm tra điều hướng ở #66. Phần rà tĩnh Vue và mô phỏng điều hướng được tách khỏi chạy trình duyệt.
- [Thắng kiểm tra lại #68](https://github.com/vuha410/team_13_no02/pull/68#pullrequestreview-6580680284) đạt 43/43 API/SQL và 52/52, 56/56 giao diện ở hai kích thước màn hình. [#73](https://github.com/vuha410/team_13_no02/pull/73) kiểm tra chuyển về đăng nhập khi truy cập sai vai trò.
- Trên cùng `cb1a4ba`, [Thắng kiểm thử phần A](https://github.com/vuha410/team_13_no02/issues/61#issuecomment-8284247807) đạt 140/140 API/SQL và 61/61 giao diện với Mailpit. Thắng cũng [rà độc lập phần C](https://github.com/vuha410/team_13_no02/issues/61#issuecomment-8285078253), đạt 110/110 API/SQL và 57/57 giao diện, xác nhận phần C đạt.

## 4. Lỗi đáng chú ý đã xử lý

Thắng phát hiện hai lỗi khi [rà #68](https://github.com/vuha410/team_13_no02/pull/68#pullrequestreview-6559037195). Hà sửa cả hai trong [`d14bc5d`](https://github.com/vuha410/team_13_no02/commit/d14bc5d8431d2b40527e878258d5f50c1e11d480).

**F01 · Đổi vai trò giữa hai tab.** Khi tab thứ hai đăng nhập Admin, API môn trả dữ liệu quản trị thiếu mảng `classes`. Popup ở tab Giáo vụ đọc độ dài mảng nên bị treo. Popup kiểm tra mảng trước khi nhận dữ liệu và đồng bộ lại phiên khi cấu trúc sai. Thử lại cho thấy tab cũ về trang đăng nhập và phiên Admin vẫn hoạt động.

**F02 · Kéo chọn chữ ra ngoài popup.** Sự kiện click có thể nhận vùng nền làm đích dù thao tác bắt đầu trong nội dung. Popup kiểm tra cả nơi nhấn và nơi thả. Khi thử lại trên cả hai popup, kéo chọn chữ giữ cửa sổ mở, bấm nền ngoài vẫn đóng được.

## 5. Hạn chế

[Duy ghi nhận trên XAMPP dùng PHP 8.0.30](https://github.com/vuha410/team_13_no02/issues/60#issuecomment-8153842295) lỗi HTTP 500 khi xác nhận và lưu lịch do thiếu `mb_trim()`. Duy cũng chỉ ra hai chỗ gọi hàm này trong `building.php`. Đợt nghiệm thu của Hà dùng PHP 8.6.1 theo đề. Một số kiểm tra riêng của Duy dùng MariaDB 10.4.32 với bản SQL thử đã đổi collation. Kết quả phần C chỉ xác nhận phạm vi đã thử trên phiên bản nêu ở mục 3. Việc chốt [#61](https://github.com/vuha410/team_13_no02/issues/61) còn phụ thuộc xác nhận chung của nhóm.

## 6. Đóng góp của Vũ Thị Hà

Hà tạo 15 PR đã gộp trước báo cáo này. Ngày gộp tính theo giờ Việt Nam (UTC+7).

| PR | Nội dung | Ngày gộp |
|---|---|---|
| [#9](https://github.com/vuha410/team_13_no02/pull/9) | Thiết kế schema và dữ liệu mẫu | 09/12/2026 |
| [#10](https://github.com/vuha410/team_13_no02/pull/10) | API danh mục dùng chung | 10/12/2026 |
| [#12](https://github.com/vuha410/team_13_no02/pull/12) | Chuyển hướng dẫn cài đặt Vue về đúng module | 09/12/2026 |
| [#20](https://github.com/vuha410/team_13_no02/pull/20) | No2 · Tìm kiếm và xóa giảng đường | 12/12/2026 |
| [#22](https://github.com/vuha410/team_13_no02/pull/22) | No3 · Đăng ký giảng đường | 12/12/2026 |
| [#23](https://github.com/vuha410/team_13_no02/pull/23) | README, phân công và hướng dẫn demo | 13/12/2026 |
| [#25](https://github.com/vuha410/team_13_no02/pull/25) | Tích hợp No6 do Duy triển khai | 13/12/2026 |
| [#42](https://github.com/vuha410/team_13_no02/pull/42) | No4 · Sửa giảng đường | 19/12/2026 |
| [#46](https://github.com/vuha410/team_13_no02/pull/46) | No15 · Tra cứu và quản lý thời khóa biểu | 19/12/2026 |
| [#47](https://github.com/vuha410/team_13_no02/pull/47) | No16 · Đăng ký lịch và đề xuất phòng | 21/12/2026 |
| [#51](https://github.com/vuha410/team_13_no02/pull/51) | No17 · Sửa lịch | 22/12/2026 |
| [#55](https://github.com/vuha410/team_13_no02/pull/55) | Tích hợp, kiểm thử và hồ sơ T4 | 28/12/2026 |
| [#68](https://github.com/vuha410/team_13_no02/pull/68) | No15 · Chi tiết lớp, môn và popup | 01/01/2027 |
| [#69](https://github.com/vuha410/team_13_no02/pull/69) | Kiểm chứng SQL và hoàn thiện hướng dẫn cài đặt, giữ nguyên schema và seed | 01/01/2027 |
| [#70](https://github.com/vuha410/team_13_no02/pull/70) | Xác nhận diễn tập và nghiệm thu T4 | 01/01/2027 |

**Review và kiểm thử chéo.** Hà đã duyệt 13 PR của hai thành viên còn lại gồm [#8](https://github.com/vuha410/team_13_no02/pull/8), [#11](https://github.com/vuha410/team_13_no02/pull/11), [#19](https://github.com/vuha410/team_13_no02/pull/19), [#48](https://github.com/vuha410/team_13_no02/pull/48), [#49](https://github.com/vuha410/team_13_no02/pull/49), [#50](https://github.com/vuha410/team_13_no02/pull/50), [#52](https://github.com/vuha410/team_13_no02/pull/52), [#53](https://github.com/vuha410/team_13_no02/pull/53), [#54](https://github.com/vuha410/team_13_no02/pull/54), [#56](https://github.com/vuha410/team_13_no02/pull/56), [#66](https://github.com/vuha410/team_13_no02/pull/66), [#71](https://github.com/vuha410/team_13_no02/pull/71), [#73](https://github.com/vuha410/team_13_no02/pull/73). Ở #50, Hà hỗ trợ đồng bộ nhánh và xử lý xung đột. Duy thực hiện nghiệp vụ sửa môn ở #54 và #56, bổ sung kiểm tra quyền trên các tuyến phòng học ở #66. Thắng sửa điều hướng ở #73. Hà rà soát và kiểm thử lại các luồng liên quan phần C.

**Điều phối và tích hợp.** Ngoài thiết kế cơ sở dữ liệu và lập trình PHP, Vue cho phần C, Hà phân công công việc, theo dõi issue và PR, ghép các phần, tổng hợp nghiệm thu T4, kiểm tra cài đặt và chủ trì [luồng nghiệm thu tích hợp T5](https://github.com/vuha410/team_13_no02/issues/61#issuecomment-8284390430).
