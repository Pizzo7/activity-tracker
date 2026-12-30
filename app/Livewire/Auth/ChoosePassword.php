<?php

namespace App\Livewire\Auth;

use App\Concerns\PasswordValidationRules;
use App\Models\LogEntry;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The first page after signing in with a temporary password.
 * EnsurePasswordIsOwn keeps every other page closed until this is done.
 */
#[Title('Choose your password')]
#[Layout('layouts::auth')]
class ChoosePassword extends Component
{
    use PasswordValidationRules;

    public string $password = '';

    public string $password_confirmation = '';

    /**
     * This page is only for a temporary password. The boot step also runs before every action.
     */
    public function boot(): void
    {
        if (! Auth::user()->hasTemporaryPassword()) {
            $this->redirectRoute('dashboard');
        }
    }

    /**
     * Save the new password and open the page the person wanted.
     */
    public function save(): void
    {
        $user = Auth::user();

        // Changing any other password happens in Settings, which asks for the current one first.
        abort_unless($user->hasTemporaryPassword(), 403);

        $this->validate(['password' => [
            ...$this->passwordRules(),
            function (string $attribute, string $value, Closure $fail) use ($user) {
                if (Hash::check($value, $user->password)) {
                    $fail('Choose a different password from the temporary one.');
                }
            },
        ]]);

        $user->useOwnPassword($this->password);
        $user->save();
        LogEntry::record('accounts', 'Chose their own password');

        session()->regenerate();

        // The next page shows this message (see the sidebar layout).
        session()->flash('success', [
            'heading' => 'Welcome, your account is ready',
            'text' => 'Use your new password the next time you sign in.',
        ]);

        $this->redirectIntended(route('dashboard'));
    }
}
