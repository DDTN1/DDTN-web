<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNb extends ResetPassword
{
    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject('Nytt passord til DDTN')
            ->greeting('Hei!')
            ->line('Vi har fått en forespørsel om nytt passord for kontoen din.')
            ->action('Velg nytt passord', $url)
            ->line('Lenken varer i 60 minutter. Hvis du ikke ba om dette, kan du se bort fra e-posten.')
            ->salutation('Hilsen DDTN');
    }
}
