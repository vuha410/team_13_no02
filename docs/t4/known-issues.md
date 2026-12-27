# Lỗi còn lại tại T4

Hai lỗi dưới đây có mức ảnh hưởng cao và đã tái hiện trên MySQL 8.4.13. Cả hai đang chờ quyết định xử lý. Xem [kết quả từng ca](checklist.md#hồi-quy-khi-sửa-dữ-liệu-đã-có-lịch) và [quy tắc chung của đề No2](https://github.com/vuha410/team_13_no02/blob/fb1f6e4fc24a7b816a0af5958b0ca3d72a01354b/docs/No2_quan_ly_giang_duong.md#L185-L193).

<a id="loi-1"></a>
## 1. No10 cho giảm giới hạn dưới tổng sĩ số đã xếp

Từ dữ liệu mẫu, sửa số sinh viên môn 1 từ 60 xuống 29. Xác nhận và cập nhật đều trả 200. MySQL lưu 29 dù WEB-01 đã có 30 người. Tổng sĩ số vượt giới hạn của môn ngay sau khi lưu.

<a id="loi-2"></a>
## 2. No10 cho đổi kỳ hoặc năm gây trùng phòng

WEB-01 của môn 1 dùng A101 thứ 2 tiết 1–3, HK1 năm 2026–2027. Tạo lớp của môn khác tại A101 thứ 2 tiết 3–5 ở HK2 cùng năm, rồi chuyển môn 1 sang HK2. Thử riêng với HK1 năm 2027–2028 và đổi năm của môn 1. Cả hai lần xác nhận và cập nhật đều trả 200. Lớp lấy kỳ và năm từ môn nên hai lớp cùng dùng A101 ở tiết 3.

## Vị trí cần kiểm tra

[Controller No10](../../final-api/app/controller/subject.php#L420-L426) kiểm tra dữ liệu nhập. [update_subject()](../../final-api/app/model/subject.php#L292-L330) khóa môn rồi ghi giới hạn, năm và kỳ mà chưa đối chiếu tổng sĩ số và lịch tại kỳ, năm đích. Các kiểm tra lúc xếp lịch ở No16–17 không chạy khi sửa môn.
