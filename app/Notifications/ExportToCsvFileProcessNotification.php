<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ExportToCsvFileProcessNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private bool $success,
        private string $message,
        private ?string $downloadUrl,
        private int $totalExported,
        private string $locale = 'ar'
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = $this->locale === 'ar'
            ? ($this->success ? 'نجاح تصدير المنتجات' : 'فشل تصدير المنتجات')
            : ($this->success ? 'Products Export Successful' : 'Products Export Failed');

        $greeting = $this->locale === 'ar'
            ? 'مرحباً '.$notifiable->name
            : 'Hello '.$notifiable->name;

        $mailMessage = (new MailMessage)
            ->subject($subject)
            ->greeting($greeting)
            ->line($this->message);

        if ($this->success && $this->downloadUrl) {
            $actionText = $this->locale === 'ar' ? 'تحميل الملف' : 'Download File';
            $mailMessage->action($actionText, url($this->downloadUrl));

            $detailsText = $this->locale === 'ar'
                ? "تم تصدير {$this->totalExported} منتج بنجاح"
                : "Successfully exported {$this->totalExported} products";
            $mailMessage->line($detailsText);
        }

        $thankYouText = $this->locale === 'ar'
            ? 'شكراً لاستخدامك تطبيقنا!'
            : 'Thank you for using our application!';

        return $mailMessage->line($thankYouText);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'success' => $this->success,
            'message' => $this->message,
            'download_url' => $this->downloadUrl,
            'total_exported' => $this->totalExported,
            'locale' => $this->locale,
        ];
    }
}
