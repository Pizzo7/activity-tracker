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
            ->success() // a green button
            ->subject($this->isNewAccount ? "Your {$app} account" : "Your new {$app} password")
            ->greeting("Hello {$user->name},")
            ->line($this->isNewAccount
                ? "An account has been made for you on {$app}. These are your login details:"
                : "An admin has made a new password for you on {$app}. Your old password no longer works. These are your login details:")
            ->line("**Email:** {$user->email}")
            ->line("**Temporary password:** {$this->password}")
            ->action('Sign in', route('login'))
            ->line('When you sign in, you will choose your own password. Only you will know it.')
            ->line('The temporary password works until '.$user->temporary_password_until?->format('l j F, H:i').'.')
            ->line('If you did not expect this email, tell your team lead.')
            ->salutation($app);
    }
}
