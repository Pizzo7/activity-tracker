{{-- What a notification says. A green dot and bold words mean that it is unread. "short" is for the bell. --}}
@props(['notification', 'short' => false])

@php($isUnread = $notification->read_at === null)

<span class="flex min-w-0 gap-3 text-sm text-zinc-600 dark:text-zinc-300">
    <span @class(['mt-1.5 size-2 shrink-0 rounded-full', 'bg-done' => $isUnread]) aria-hidden="true"></span>
    <span class="min-w-0">
        <span @class(['block wrap-break-word text-zinc-900 dark:text-white', 'font-semibold' => $isUnread])>
            {{ $notification->data['title'] }}
            @if ($isUnread)
                <span class="sr-only">(unread)</span>
            @endif
        </span>
        <span class="mt-0.5 block">{{ $notification->data['heading'] }}, {{ $notification->created_at->isToday() ? $notification->created_at->format('H:i') : $notification->created_at->format('j M, H:i') }}</span>
        @if ($notification->data['remark'])
            <span @class(['mt-0.5 wrap-break-word', 'line-clamp-1' => $short, 'block' => ! $short])>{{ $notification->data['remark'] }}</span>
        @endif
    </span>
</span>
