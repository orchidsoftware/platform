<button type="button"
        commandfor="notification-modal"
        command="show-modal"
        aria-label="{{ __('Notifications') }}"
        class="btn btn-link notification-trigger"
        data-controller="notification"
        data-action="click->notification#fetch"
        data-notification-count-value="{{ $unreadCount }}"
        data-notification-url-value="{{ route('orchid.notifications.unreadCount') }}"
        data-notification-method-value="post"
        data-notification-interval-value="{{ config('orchid.notifications.interval') }}"
>
    <x-orchid-icon path="bs.bell" />

    <template id="notification-circle">
        <x-orchid-icon path="bs.circle-fill" width="0.4em" height="0.4em" />
    </template>

    <span class="badge notification-count"
          data-notification-target="badge" hidden></span>
</button>
