<?php

namespace App\Notifications;

use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification as FirebaseNotification;

class FcmChannel
{
    public function send(object $notifiable, object $notification): void
    {
        $token = $notifiable->fcm_token ?? null;

        if (!$token) {
            return;
        }

        $data = $notification->toFcm($notifiable);

        if (empty($data)) {
            return;
        }

        $message = CloudMessage::new()
            ->withToken($token)
            ->withNotification(
                FirebaseNotification::create(
                    $data['title'] ?? 'MONISA',
                    $data['message'] ?? ''
                )
            )
            ->withData([
                'type' => (string) ($data['type'] ?? ''),
                'context' => json_encode($data['context'] ?? []),
                'action' => json_encode($data['action'] ?? []),
            ]);

        try {
            app('firebase.messaging')->send($message);

        } catch (\Throwable $e) {
            Log::error('FCM notification failed', [
                'user_id' => $notifiable->id ?? null,
                'error' => $e->getMessage(),
            ]);
        }
    }
}