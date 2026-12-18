@extends('layouts.app')
@section('title', 'Notifications')
@section('content')
<header>
    <div><small>ICT MANAGEMENT</small><h1>Notifications</h1></div>
    <span class="user">👤 {{ auth()->user()->full_name ?? auth()->user()->name }}</span>
</header>
<section class="panel notification-inbox">
    <div class="head">
        <div>
            <h2>System activity</h2>
            <p>Important inventory, import, and maintenance updates are saved here.</p>
        </div>
        @if ($unreadNotificationCount > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button class="btn" type="submit">Mark all as read</button>
            </form>
        @endif
    </div>
    @if ($notifications->count() > 0)
        <div class="notification-selection-controls">
            <label class="notification-select-all">
                <input type="checkbox" data-notification-select-all aria-label="Select all unread notifications">
                <span>Select all unread</span>
            </label>
            <form id="mark-selected-notifications" method="POST" action="{{ route('notifications.read-selected') }}">
                @csrf
                <button class="btn primary" type="submit" data-mark-selected disabled>Mark selected as read</button>
            </form>
        </div>
    @endif
    <div class="notification-list">
        @forelse ($notifications as $notification)
            <article class="notification-item {{ $notification->read_at ? '' : 'is-unread' }}">
                <div class="notification-item-main">
                    <label class="notification-select">
                        <input
                            type="checkbox"
                            name="notifications[]"
                            value="{{ $notification->id }}"
                            form="mark-selected-notifications"
                            data-notification-checkbox
                            aria-label="Select notification: {{ $notification->data['title'] ?? 'System notification' }}"
                            @disabled($notification->read_at)
                        >
                    </label>
                    <div class="notification-copy">
                        <div class="notification-item-heading">
                            <h3>{{ $notification->data['title'] ?? 'System notification' }}</h3>
                            <span class="notification-status">{{ $notification->read_at ? 'Read' : 'Unread' }}</span>
                        </div>
                        <p>{{ $notification->data['message'] ?? '' }}</p>
                        <time datetime="{{ $notification->created_at->toIso8601String() }}">
                            {{ $notification->created_at->format('M j, Y g:i A') }}
                        </time>
                    </div>
                </div>
                <div class="notification-actions">
                    <form method="POST" action="{{ route('notifications.open', $notification->id) }}">
                        @csrf
                        <button class="btn" type="submit">View activity</button>
                    </form>
                    <form
                        method="POST"
                        action="{{ route('notifications.destroy', $notification->id) }}"
                        data-confirm-title="Delete notification?"
                        data-confirm-message="Delete this notification? This action cannot be undone."
                        data-confirm-label="Delete"
                    >
                        @csrf
                        @method('DELETE')
                        <button class="btn danger" type="submit">Delete</button>
                    </form>
                </div>
            </article>
        @empty
            <p class="notification-empty">No notifications yet. Important system activity will appear here.</p>
        @endforelse
    </div>
    {{ $notifications->links() }}
</section>
<script src="{{ asset('js/notifications.js') }}" defer></script>
@endsection
