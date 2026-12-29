{{-- Logging out changes something, so it must be a protected form and not a plain link. The button goes inside. --}}
<form method="POST" action="{{ route('logout') }}" data-loading-text="Signing you out" {{ $attributes }}>
    @csrf
    {{ $slot }}
</form>
