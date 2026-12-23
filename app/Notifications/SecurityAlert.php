<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email báo thay đổi quan trọng, để chủ tài khoản kịp phản ứng nếu không phải họ làm. */
class SecurityAlert extends Notification implements ShouldQueue
{
    use Queueable;

    public string $time;

    public function __construct(public string $title, public string $body)
    {
        $this->time = now('Asia/Ho_Chi_Minh')->format('H:i d/m/Y');
    }

    /** @return string[] */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title)
            ->line($this->body)
            ->line("Thời gian: {$this->time} (giờ Việt Nam).")
            ->line('Nếu không phải bạn, hãy đổi mật khẩu và đăng xuất các phiên lạ ngay.')
            ->action('Kiểm tra bảo mật', route('account.security'));
    }
}
