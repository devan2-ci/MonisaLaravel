<?php

namespace App\Notifications;

use App\Notifications\FcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MonisaNotification extends Notification
{
    use Queueable;

    protected array $notificationData;

    /**
     * Create a new notification instance.
     */
    public function __construct(array $data)
    {
        $this->notificationData = $data;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if (!empty($notifiable->fcm_token)) {
            $channels[] = FcmChannel::class;
        }

        return $channels;
    }

    /**
     * Get the database representation of the notification.
     */
    public function toDatabase(object $notifiable): array
    {
        return $this->notificationData;
    }

    /**
     * Payload push notification Firebase.
     */
    public function toFcm(object $notifiable): array
    {
        return [
            'title' => $this->notificationData['title'] ?? 'MONISA',
            'message' => $this->notificationData['message'] ?? '',
            'type' => $this->notificationData['type'] ?? '',
            'context' => $this->notificationData['context'] ?? [],
            'action' => $this->notificationData['action'] ?? [],
        ];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return $this->notificationData;
    }
}
