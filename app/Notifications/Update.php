<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class Update extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $message, public bool $mail)
    {
        $this->afterCommit();
    }

    public function via($user)
    {
        return $this->mail ? ['database', 'mail'] : ['database'];
    }

    public function toArray($user)
    {
        return ['message' => $this->message];
    }

    public function toMail($user)
    {
        return (new MailMessage)->subject('Play Zoro update')->line($this->message);
    }
}
