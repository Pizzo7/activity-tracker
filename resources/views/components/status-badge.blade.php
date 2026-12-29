{{-- "Done" in green or "Pending" in amber. --}}
@props(['status'])

<flux:badge size="sm" :color="$status === \App\Enums\ActivityStatus::Done ? 'green' : 'amber'">{{ $status->label() }}</flux:badge>
