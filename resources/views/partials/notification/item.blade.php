<div @class(['notification-item', 'notification-read' => $notification->read()])>
    <button
        formmethod="POST"
        formaction="{{ route('orchid.notifications.markAsRead', $notification) }}"
        type="submit"
        class="notification-mark-read">
    </button>

    <small class="notification-status text-{{ $notification->data['type'] }}">
        <x-orchid-icon path="bs.circle-fill"/>
    </small>

    <span class="notification-message">
        <span>{{ $notification->data['title'] ?? '' }}</span>
        <small class="notification-time-inline">
            / {{ $notification->created_at->diffForHumans() }}
        </small>
        <br>
        <small class="notification-details">
            {!! $notification->data['message'] ?? '' !!}
        </small>
    </span>

    <small class="notification-time">
        {{ $notification->created_at->diffForHumans() }}
    </small>
</div>
