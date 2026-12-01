<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Password reset e-mail in Russian.
 */
class ResetPasswordNotification extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $url = $this->resetUrl($notifiable);
        $expire = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire');

        return (new MailMessage)
            ->subject('Восстановление пароля — МОЛОД07')
            ->greeting('Здравствуйте!')
            ->line('Вы получили это письмо, потому что был запрошен сброс пароля для вашего аккаунта на платформе МОЛОД07.')
            ->action('Сбросить пароль', $url)
            ->line("Ссылка действительна {$expire} минут.")
            ->line('Если вы не запрашивали сброс пароля, просто проигнорируйте это письмо — ваш пароль останется прежним.')
            ->salutation("С уважением,\nкоманда МОЛОД07");
    }
}
