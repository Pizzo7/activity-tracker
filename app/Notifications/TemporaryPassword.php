<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The email with a person's login details: for a new account, or after an admin made a new password.
 */
class TemporaryPassword extends Notification
{
    public function __construct(
        private readonly string $password,
        private readonly bool $isNewAccount,
    ) {}

    /**
     * @return list<string>
     */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(User $user): MailMessage
    {
        $app = config('app.name');

        return (new MailMessage)
            ->subject($this->isNewAccount ? "Your {$app} account" : "Your new {$app} password")
            ->markdown('emails.temporary-password', [
                'user' => $user,
                'password' => $this->password,
                'isNewAccount' => $this->isNewAccount,
            ]);
    }
}
