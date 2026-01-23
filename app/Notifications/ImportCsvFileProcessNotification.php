<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ImportCsvFileProcessNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private string $message,
        private bool $success,
        private array $data
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        // Create Arabic / English mail message
        $mailMessage = (new MailMessage)
            ->subject($this->success ? 'نجاح استيراد المنتجات' : 'فشل استيراد المنتجات')
            ->greeting('مرحباً '.$notifiable->name)
            ->line($this->message);

        if ($this->success && isset($this->data['data'])) {
            $data = $this->data['data'];
            $mailMessage
                ->line('تفاصيل العملية:')
                ->line("- الإجمالي: {$data['total_rows']} صف")
                ->line("- تم إنشاؤه: {$data['created']} منتج")
                ->line("- تم تحديثه: {$data['updated']} منتج")
                ->line("- فشل: {$data['failed']} صف");

            if (! empty($data['errors'])) {
                $mailMessage->line('- عدد الأخطاء: '.count($data['errors']));
            }
        }

        return $mailMessage->line('شكراً لاستخدامك تطبيقنا!');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'message' => $this->message,
            'success' => $this->success,
            'data' => $this->data,
        ];
    }
}
