# Theo dõi lỗi T4

Hai lỗi No10 dưới đây đã được xử lý qua [PR #56](https://github.com/vuha410/team_13_no02/pull/56), merge SHA [`cb1324f9513a519f72c9a0447a48474044edc175`](https://github.com/vuha410/team_13_no02/commit/cb1324f9513a519f72c9a0447a48474044edc175). Chưa ghi nhận lỗi còn chặn trong [33 mục nghiệm thu](checklist.md).

<a id="loi-1"></a>
## 1. No10 cho giảm giới hạn dưới tổng sĩ số đã xếp

Trước #56, từ dữ liệu mẫu, sửa số sinh viên môn 1 từ 60 xuống 29. Xác nhận và cập nhật đều trả 200. MySQL lưu 29 dù WEB-01 đã có 30 người. Tổng sĩ số vượt giới hạn của môn ngay sau khi lưu.

Sau #56, cả xác nhận và cập nhật trả 422 tại `student_count`. Hà xác minh trên Vue và MySQL, giới hạn trong DB vẫn là 60.

<a id="loi-2"></a>
## 2. No10 cho đổi kỳ hoặc năm gây trùng phòng

Trước #56, WEB-01 của môn 1 dùng A101 thứ 2 tiết 1–3, HK1 năm 2026–2027. Tạo lớp của môn khác tại A101 thứ 2 tiết 3–5 ở HK2 cùng năm, rồi chuyển môn 1 sang HK2. Thử riêng với HK1 năm 2027–2028 và đổi năm của môn 1. Cả hai lần xác nhận và cập nhật đều trả 200. Lớp lấy kỳ và năm từ môn nên hai lớp cùng dùng A101 ở tiết 3.

Sau #56, xác nhận và cập nhật đều trả 422 tại `semester_code` hoặc `school_year_code`. Khi đổi cả hai và gây trùng, API báo lỗi ở cả hai trường. Hà kiểm tra Vue giữ dữ liệu nhập và DB giữ nguyên năm/kỳ cũ.

Theo [quyết định nghiệp vụ thiết bị](https://github.com/vuha410/team_13_no02/pull/55#issuecomment-8123890741), đổi thiết bị yêu cầu giữ lịch đã xếp. No16/No17 dùng yêu cầu mới khi tìm, xác nhận và lưu lịch. Ca tích hợp đã kiểm tra trên MySQL.

[Bảng kiểm thử](checklist.md#đối-chiếu-sau-pr-56) · [Bằng chứng MySQL của Thắng](https://github.com/vuha410/team_13_no02/pull/56#issuecomment-8138502184) · [Formal approval #56](https://github.com/vuha410/team_13_no02/pull/56#pullrequestreview-6530709502).
