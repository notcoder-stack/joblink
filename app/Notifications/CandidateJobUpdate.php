<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class CandidateJobUpdate extends Notification
{
    public function __construct(private string $message, private string $tab) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['message' => $this->message, 'tab' => $this->tab];
    }
}
