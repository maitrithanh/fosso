const absolute = new Intl.DateTimeFormat('vi-VN', { dateStyle: 'short', timeStyle: 'short' });
const relative = new Intl.RelativeTimeFormat('vi-VN', { numeric: 'auto' });

export const dateTime = (iso: string) => absolute.format(new Date(iso));

export function ago(iso: string): string {
    const seconds = (new Date(iso).getTime() - Date.now()) / 1000;
    if (seconds > -60) return 'vừa xong';
    if (seconds > -3600) return relative.format(Math.round(seconds / 60), 'minute');
    if (seconds > -86400) return relative.format(Math.round(seconds / 3600), 'hour');
    if (seconds > -86400 * 7) return relative.format(Math.round(seconds / 86400), 'day');
    return dateTime(iso);
}

/** Đoán tên trình duyệt để người dùng nhận ra thiết bị; không dùng cho việc gì khác. */
export function device(agent: string | null): string {
    if (!agent) return 'Không rõ thiết bị';
    const browser =
        [
            ['Edg/', 'Edge'],
            ['OPR/', 'Opera'],
            ['Firefox/', 'Firefox'],
            ['Chrome/', 'Chrome'],
            ['CriOS/', 'Chrome'],
            ['Safari/', 'Safari'],
        ].find(([token]) => agent.includes(token))?.[1] ?? 'Trình duyệt khác';
    const system = [
        ['iPhone', 'iPhone'],
        ['iPad', 'iPad'],
        ['Android', 'Android'],
        ['Windows', 'Windows'],
        ['Mac OS', 'macOS'],
        ['Linux', 'Linux'],
    ].find(([token]) => agent.includes(token))?.[1];
    return system ? `${browser} trên ${system}` : browser;
}

export const isMobile = (agent: string | null) => /iPhone|Android|iPad/.test(agent ?? '');
