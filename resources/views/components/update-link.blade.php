{{-- The title of an updated activity. It opens the details page at this update. --}}
@props(['update'])

<a href="{{ route('activities.show', ['activity' => $update->activity_id, 'update' => $update->id]) }}#update-{{ $update->id }}" class="row-link">{{ $update->activity->title }}</a>
