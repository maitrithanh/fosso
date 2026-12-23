type Tone = 'ok' | 'info' | 'warn' | 'bad';

/** Nhãn cho AuditLog::EVENTS. */
export const events: Record<string, [label: string, tone: Tone]> = {
    login: ['Đăng nhập', 'ok'],
    login_failed: ['Đăng nhập sai mật khẩu', 'bad'],
    login_blocked: ['Chặn đăng nhập vì tài khoản bị khoá', 'bad'],
    login_throttled: ['Tạm chặn vì đăng nhập sai nhiều lần', 'bad'],
    logout: ['Đăng xuất', 'info'],
    registered: ['Đăng ký tài khoản', 'ok'],
    email_verified: ['Xác minh email', 'ok'],
    password_changed: ['Đổi mật khẩu', 'warn'],
    password_reset: ['Đặt lại mật khẩu qua email', 'warn'],
    profile_updated: ['Cập nhật hồ sơ', 'info'],
    email_changed: ['Đổi email', 'warn'],
    two_factor_enabled: ['Bật xác thực 2 bước', 'ok'],
    two_factor_disabled: ['Tắt xác thực 2 bước', 'warn'],
    two_factor_failed: ['Nhập sai mã xác thực', 'bad'],
    recovery_code_used: ['Dùng mã khôi phục', 'warn'],
    app_login: ['Vào ứng dụng', 'info'],
    app_disconnected: ['Ngắt ứng dụng', 'info'],
    session_revoked: ['Đăng xuất một phiên từ xa', 'info'],
    sessions_revoked: ['Đăng xuất hàng loạt', 'warn'],
    user_created: ['Tạo tài khoản', 'info'],
    user_locked: ['Khoá tài khoản', 'bad'],
    user_unlocked: ['Mở khoá tài khoản', 'ok'],
    admin_granted: ['Cấp quyền quản trị', 'warn'],
    admin_revoked: ['Gỡ quyền quản trị', 'warn'],
    two_factor_reset: ['Đặt lại xác thực 2 bước', 'warn'],
    app_created: ['Tạo ứng dụng', 'info'],
    app_updated: ['Sửa ứng dụng', 'info'],
    app_secret_rotated: ['Đổi secret của ứng dụng', 'warn'],
    app_deleted: ['Xoá ứng dụng', 'warn'],
};

export const eventLabel = (event: string) => events[event]?.[0] ?? event;
export const eventTone = (event: string): Tone => events[event]?.[1] ?? 'info';
