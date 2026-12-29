<?php

namespace App\Listeners;

use App\Models\LogEntry;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Auth\Authenticatable;
use Laravel\Fortify\Events\RecoveryCodeReplaced;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;

/**
 * Writes sign-ins in the logs. Laravel announces these moments itself, and calls the method
 * here that asks for that announcement.
 */
class LogSignIns
{
    public function handleLogin(Login $event): void
    {
        $this->log($event->user, 'Signed in');
    }

    public function handleLogout(Logout $event): void
    {
        $this->log($event->user, 'Signed out');
    }

    public function handleWrongPassword(Failed $event): void
    {
        $this->log($event->user, 'Tried to sign in, but the password was wrong');
    }

    public function handleWrongCode(TwoFactorAuthenticationFailed $event): void
    {
        $this->log($event->user, 'Tried to sign in, but the two-factor code was wrong');
    }

    public function handleRecoveryCode(RecoveryCodeReplaced $event): void
    {
        $this->log($event->user, 'Used a recovery code to sign in');
    }

    public function handlePasswordReset(PasswordReset $event): void
    {
        $this->log($event->user, 'Chose a new password with "Forgot password"');
    }

    /**
     * There is no person when someone types an email address without an account. Then nothing is written.
     */
    private function log(?Authenticatable $person, string $description): void
    {
        if ($person instanceof User) {
            LogEntry::record('accounts', $description, $person);
        }
    }
}
