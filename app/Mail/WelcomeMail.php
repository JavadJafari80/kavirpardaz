<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class WelcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;

    public $subject;

    public function __construct(User $user, $subject = null)
    {
        $this->user = $user;
        $this->subject = $subject ?? 'خوش آمدید به '.config('app.name');
    }

    public function build()
    {
        return $this
            ->subject($this->subject)
            ->view('emails.welcome-user')
            ->with([
                'user' => $this->user,
            ]);
    }
}
