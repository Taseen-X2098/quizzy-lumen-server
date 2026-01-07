<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class ForgotPassword extends Mailable
{
    public string $link;
    public string $toPerson;

    public function __construct(string $link, string $toPerson)
    {
        $this->link = $link;
        $this->toPerson = $toPerson;
    }

    public function build()
    {
        return $this
            ->from('support@quizmade.com', 'QuizMade')
            ->markdown('forgotPassword')
            ->subject('Reset your password in QuizMade')
            ->to($this->toPerson);
    }
}
