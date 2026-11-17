<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;

class PasswordResetMail extends Notification
{
    use Queueable, SerializesModels;

    public $token;

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        return (new \Illuminate\Mail\Mailable)
            ->to($notifiable->email)
            ->subject('بازیابی کلمه عبور')
            ->view('emails.password-reset')
            ->with([
                'token' => $this->token,
            ]);
    }

    public function __construct($token)
    {
        $this->token = $token;
    }
}
