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
            ->subject($this->success ? __('messages.product_import.notification.subject.success') : __('messages.product_import.notification.subject.failed'))
            ->greeting(__('messages.product_import.notification.greeting').$notifiable->name)
            ->line($this->message);

        if ($this->success && isset($this->data['data'])) {
            $data = $this->data['data'];
            
            $mailMessage
                ->line(__('messages.product_import_notification.details.total', ['total' => $data['total_rows']]))
                ->line(__('messages.product_import_notification.details.created', ['created' => $data['created']]))
                ->line(__('messages.product_import_notification.details.updated', ['updated' => $data['updated']]))
                ->line(__('messages.product_import_notification.details.failed', ['failed' => $data['failed']]));

            if (! empty($data['errors'])) {
                $mailMessage->line(__('messages.product_import_notification.details.errors', ['errors' => count($data['errors'])]));
            }
        }

        return $mailMessage->line(__('messages.product_import.notification.thanks'));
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
