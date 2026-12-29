{{-- The email with login details. App\Notifications\TemporaryPassword sends it. --}}
<x-mail::message>
# Hello {{ $user->name }},

@if ($isNewAccount)
You now have an account on {{ config('app.name') }}. These are your login details:
@else
An admin made a new password for you on {{ config('app.name') }}. Your old password no longer works. These are your login details:
@endif

<x-mail::panel>
**Email address**<br>
{{ $user->email }}

**Temporary password**<br>
{{ $password }}
</x-mail::panel>

<x-mail::button :url="route('login')">
Sign in
</x-mail::button>

When you sign in, you choose your own password. Only you will know it.

The temporary password works until **{{ $user->temporary_password_until?->format('l j F, H:i') }}**.

If you did not expect this email, tell your team lead.
</x-mail::message>
