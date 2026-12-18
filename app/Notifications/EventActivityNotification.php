<?php

namespace App\Notifications;

use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class EventActivityNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected Event $event,
        protected string $title,
        protected string $message
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'event_id'   => $this->event->id,
            'event_name' => $this->event->event_name,
            'title'      => $this->title,
            'message'    => $this->message,
        ];
    }
}
