# Phần B · Quản lý phòng học và môn học

Người thực hiện: **Trần Văn Duy** (@duy-tranvan). Người rà: Vũ Thị Hà ([phân công #63](https://github.com/vuha410/team_13_no02/issues/63#issuecomment-8152011437)).

Phần B phụ trách hai nhóm danh mục chính của phía admin: phòng học (No5–No7) và môn học kèm thiết bị yêu cầu (No8–No10). Dữ liệu của phần B được các màn xếp lịch học ở phần C sử dụng trực tiếp để gợi ý phòng, kiểm tra sức chứa, thiết bị và trùng lịch.

## 1. Kết quả theo phân công

| Mục | Mức | Mốc | Trạng thái | PR |
|---|---|---|---|---|
| No5 · Tìm kiếm và xóa phòng học | Bắt buộc | T2 | Xong | #19 |
| No6 · Đăng ký phòng học và thiết bị | Bắt buộc | T2 | Xong | #24 |
| No7 · Sửa thông tin phòng học và thiết bị | Bắt buộc | T4 | Xong | #48 |
| No8 · Tìm kiếm và xóa môn học | Bắt buộc | T4 | Xong | #49 |
| No9 · Đăng ký môn học và thiết bị yêu cầu | Bắt buộc | T4 | Xong | #50 |
| No10 · Sửa thông tin môn học và thiết bị yêu cầu | Bắt buộc | T4 | Xong | #54, #56 |
| Sửa guard điều hướng cho route phòng học (#60) | Hỗ trợ | T5 | Xong | #66 |

## 2. Cách hoạt động

### 2.1. Quản lý phòng học (No5–No7)

Admin tìm kiếm phòng theo giảng đường, số phòng, số chỗ ngồi tối thiểu và trạng thái khả dụng; kết quả phân trang 10 hoặc 20 dòng mỗi trang. Khi xóa phòng, hệ thống chặn với mã `422` nếu phòng còn lớp học trong bảng `timetables`.

Màn đăng ký (No6) và sửa phòng (No7) dùng chung luồng nhập liệu và xác nhận lại trước khi ghi vào MySQL. Khi sửa giảm sức chứa, bỏ cờ khả dụng hoặc bỏ thiết bị của một phòng đã có lịch, hệ thống vẫn giữ nguyên lịch cũ và tự động loại phòng đó khỏi danh sách đề xuất của No16/No17 nếu không còn đáp ứng điều kiện.

### 2.2. Quản lý môn học và thiết bị yêu cầu (No8–No10)

Môn học được quản lý theo từ khóa, năm học và kỳ học; phân trang hỗ trợ 10 hoặc 20 dòng mỗi trang. Xóa môn học cũng bị chặn với mã `422` nếu còn lịch học liên kết.

Khi thêm hoặc sửa môn (No9, No10), admin chọn danh sách thiết bị yêu cầu (như Máy chiếu, Điều hòa, Micro). Theo quyết định nghiệp vụ thiết bị ở #55, việc thêm thiết bị yêu cầu cho môn vẫn giữ nguyên các lớp đã xếp và vẫn hiển thị ở No15; nhưng khi tìm phòng mới hoặc lưu thay đổi ở No16/No17, hệ thống áp dụng bộ thiết bị mới để lọc và kiểm tra.

### 2.3. Kiểm soát phân quyền và điều hướng

Các API quản trị phòng học và môn học thuộc No5–No10 yêu cầu quyền admin qua `require_admin()`. Giáo vụ được xem chi tiết môn ở No15 nhưng không có quyền quản trị. Ở phía Vue Router (`final-frontend/src/router/routes.js`), các route `/admin/classrooms`, `/admin/classrooms/register` và `/admin/classrooms/edit/:id?` đều gắn `meta: { loginOnDenied: true }` (bổ sung cho danh sách và đăng ký ở PR #66, commit `fb79de5` / merge `0e03f9f`) để chuyển hướng thẳng về trang đăng nhập khi người dùng bị từ chối truy cập.

## 3. Kiểm thử

Kết quả kiểm thử tích hợp được tổng hợp từ đợt nghiệm thu T4 (#55), đợt xác minh bản sửa No10 (#56), lượt rà soát hồi quy (#60) và kiểm tra route/build của PR #66:

| Hạng mục / Nguồn | Nội dung kiểm tra | Kết quả | Bản kiểm thử |
|---|---|---|---|
| Nghiệm thu T4 (#55) | No5–7 tạo/sửa/lọc/xóa phòng và thiết bị; No8–10 tạo/sửa/tìm/xóa môn; chặn xóa khi còn lịch; xác nhận trống và phân trang 10/20 dòng | 4/4 nhóm PASS | `a0bb54b` |
| Hồi quy No7 (#55, Hà tổng hợp) | Sửa A101 từ 60 xuống 29 chỗ, bỏ Khả dụng, bỏ Máy chiếu; giữ lịch cũ và loại khỏi đề xuất No16 | 3/3 PASS | `636db72` |
| Sửa lỗi No10 (#56, [Thắng kiểm thử](https://github.com/vuha410/team_13_no02/pull/56#issuecomment-8138502184)) | Chặn `student_count < SUM` đã xếp; chặn đổi `school_year_code`/`semester_code` gây trùng phòng; giữ lịch cũ khi thêm thiết bị (PHP 8.6.0, MySQL 8.4.13; chỉ chạy API/SQL, không chạy Vue) | API/SQL 50/50, 240 vòng đồng thời không lỗi | `f7cfe6b` (merge: `cb1324f`) |
| Chạy lại No10 sau #56 (#55, [checklist T4](../t4/checklist.md), Hà kiểm thử) | Xác minh 3 ca No10 qua HTTP và Vue (Playwright Chromium) cùng đối chiếu thiết bị yêu cầu sau merge | 3/3 PASS | `cb1324f` |
| Rà soát bổ sung (#60, [kết quả Duy đăng](https://github.com/vuha410/team_13_no02/issues/60#issuecomment-8153842295)) | 14/14 endpoint phân quyền, đồng bộ thiết bị, rollback transaction, lọc/phân trang/xóa và kiểm tra tĩnh Vue `Classroom*`/`Subject*` (chưa chạy trình duyệt) | PASS | `cb1324f` |
| Route guard & build ([#66](https://github.com/vuha410/team_13_no02/pull/66)) | Kiểm thử `installGuards()` trên 6 route phòng học/môn học và build frontend | Guard `18/18 PASS`, `npm run build` `72 modules` | `fb79de5` |

Chi tiết các ca hồi quy giữa No7/No10 và phần C được ghi lại trong [checklist T4](../t4/checklist.md) và [hồ sơ xử lý lỗi T4](../t4/known-issues.md).

## 4. Lỗi đáng chú ý đã xử lý

**Deadlock `1213` khi sửa đồng thời nhiều môn học (PR #54, `17bb2c0`).** Khi review #54, Thắng phát hiện việc nhiều admin cùng sửa các môn khác nhau có thể dẫn đến deadlock do gap lock của mức cô lập mặc định. Bản sửa chỉ thêm `SET TRANSACTION ISOLATION LEVEL READ COMMITTED` trước transaction trong `update_subject()` ([ghi chú sửa #54](https://github.com/vuha410/team_13_no02/pull/54#issuecomment-7960064975)), đồng thời giữ nguyên khóa dòng `SELECT id FROM subjects WHERE id = :id FOR UPDATE` đã có từ trước.

**Hai lỗi kiểm tra lịch khi sửa môn ở No10 (PR #56, `f7cfe6b`).** Sau phản hồi nghiệm thu ở #55, xác nhận hai lỗi: (1) cho giảm `student_count` xuống dưới tổng sĩ số các lớp đã xếp, và (2) cho đổi `school_year_code` hoặc `semester_code` làm lớp của môn giao tiết với lớp của môn khác cùng phòng. Bản sửa bổ sung `collect_subject_schedule_errors()` trong `final-api/app/model/subject.php`, khóa theo thứ tự nhất quán `subjects` → `classrooms` (sắp xếp `id ASC`) khi kiểm tra và cập nhật; đồng thời giữ nguyên lịch đã xếp khi chỉ thêm thiết bị yêu cầu. Qua kiểm thử chéo của Thắng tại `f7cfe6b` (PHP 8.6.0, MySQL 8.4.13; chỉ API/SQL, không chạy Vue; `cb1324f` là bản sau merge) đạt 50/50 ca API/SQL và 240 vòng đồng thời không ghi nhận sai sĩ số, trùng phòng, deadlock hay lỗi HTTP 500 ([bằng chứng #56](https://github.com/vuha410/team_13_no02/pull/56#issuecomment-8138502184)).

**Route phòng học chưa chuyển về đăng nhập khi bị từ chối (PR #66, `fb79de5` / `0e03f9f`).** Khi rà lỗi #60, phát hiện hai route `/admin/classrooms` và `/admin/classrooms/register` trong `final-frontend/src/router/routes.js` thiếu `meta: { loginOnDenied: true }`. Đã bổ sung cờ này cho cả hai route để thống nhất hành vi điều hướng với các màn admin khác.

## 5. Hạn chế

- Môi trường thử bổ sung cục bộ của Duy dùng MariaDB 10.4.32, cần ánh xạ collation sang `utf8mb4_unicode_ci` trên bản SQL thử riêng để import thay cho collation của MySQL 8.4.
- Ở lượt rà soát bổ sung [#60](https://github.com/vuha410/team_13_no02/issues/60#issuecomment-8153842295) trên `cb1324f`, máy cục bộ của Duy chưa cài Playwright/Chromium nên phần giao diện Vue chỉ được kiểm tra tĩnh bằng cách đọc mã và đối chiếu build (`npm run build` 72 modules, guard `18/18` ở #66); các ca trình duyệt Chromium đầy đủ dựa trên kết quả của Hà ở #55.
- Ghi nhận tương thích PHP 8.0: hàm `mb_trim()` xuất hiện ở hai tệp thuộc phần C (`timetable_registration.php` và `building.php`), cần lưu ý nếu triển khai trên PHP 8.0 thay vì PHP 8.6 của môi trường nghiệm thu chính.

## 6. Đóng góp của Trần Văn Duy

| PR | Nội dung | Ngày gộp |
|---|---|---|
| [#19](https://github.com/vuha410/team_13_no02/pull/19) | No5 · Tìm kiếm và xóa phòng học | 12/12/2026 |
| [#24](https://github.com/vuha410/team_13_no02/pull/24) | No6 · Đăng ký phòng học và thiết bị | 12/12/2026 |
| [#48](https://github.com/vuha410/team_13_no02/pull/48) | No7 · Sửa thông tin phòng học và thiết bị | 20/12/2026 |
| [#49](https://github.com/vuha410/team_13_no02/pull/49) | No8 · Tìm kiếm và xóa môn học | 21/12/2026 |
| [#50](https://github.com/vuha410/team_13_no02/pull/50) | No9 · Đăng ký môn học và thiết bị yêu cầu | 21/12/2026 |
| [#54](https://github.com/vuha410/team_13_no02/pull/54) | No10 · Sửa thông tin môn học, phòng deadlock `1213` | 23/12/2026 |
| [#56](https://github.com/vuha410/team_13_no02/pull/56) | Sửa kiểm tra sĩ số đã xếp và trùng lịch năm/kỳ ở No10 | 28/12/2026 |
| [#66](https://github.com/vuha410/team_13_no02/pull/66) | Thêm `loginOnDenied` cho route danh sách và đăng ký phòng học (#60) | 29/12/2026 |

**Review và kiểm thử chéo.** Duy đã approve 12 PR trên GitHub: [#13](https://github.com/vuha410/team_13_no02/pull/13), [#14](https://github.com/vuha410/team_13_no02/pull/14), [#21](https://github.com/vuha410/team_13_no02/pull/21), [#43](https://github.com/vuha410/team_13_no02/pull/43), [#44](https://github.com/vuha410/team_13_no02/pull/44), [#45](https://github.com/vuha410/team_13_no02/pull/45), [#52](https://github.com/vuha410/team_13_no02/pull/52), [#53](https://github.com/vuha410/team_13_no02/pull/53), [#55](https://github.com/vuha410/team_13_no02/pull/55), [#65](https://github.com/vuha410/team_13_no02/pull/65), [#67](https://github.com/vuha410/team_13_no02/pull/67) và [#70](https://github.com/vuha410/team_13_no02/pull/70). Trong đó, việc xác nhận bốn nhóm kiểm thử phần B cùng quyết định nghiệp vụ thiết bị ở #55 là cơ sở để chốt bản sửa #56 và đóng nghiệm thu T4.
