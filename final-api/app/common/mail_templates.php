<?php
declare(strict_types=1);

// Email texts from the No2 specification. Each function returns [subject, body] for send_mail().

/** No11, 2.4: the new password after an admin reset. */
function new_password_mail(string $name, #[\SensitiveParameter] string $password): array
{
    return ['[Quản lý giảng đường] Mật khẩu mới của bạn', <<<TEXT
        Xin chào $name,
        Theo yêu cầu của bạn, quản trị viên đã cấp lại mật khẩu.
        Mật khẩu mới: $password
        Hãy đăng nhập và đổi mật khẩu ngay tại màn hình Hồ sơ.
        Nếu bạn không yêu cầu, hãy liên hệ quản trị viên.
        TEXT];
}

/** No12, 2.1: the activation link after registration. */
function activation_mail(string $name, #[\SensitiveParameter] string $link): array
{
    return ['[Quản lý giảng đường] Kích hoạt tài khoản', <<<TEXT
        Xin chào $name,
        Bạn vừa đăng ký tài khoản bằng email này. Bấm vào liên kết sau để kích hoạt (hiệu lực 24 giờ; quá hạn tài khoản sẽ bị xóa):
        $link
        Nếu bạn không đăng ký, hãy bỏ qua email này.
        TEXT];
}
