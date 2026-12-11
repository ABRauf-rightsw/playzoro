<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LoginCode extends Notification
{
    public function __construct(public string $code) {}

    public function via($user): array
    {
        return ['mail'];
    }

    public function toMail($user): MailMessage
    {
        return (new MailMessage)->subject('Play Zoro sign-in code')->line("Your sign-in code is {$this->code}. It expires in five minutes.")->line('If you did not request this code, change your password.');
    }
}
