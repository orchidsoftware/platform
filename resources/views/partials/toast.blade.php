<div class="toast-wrapper" data-controller="toast">
    <template id="toast">
        <div class="toast"
             role="status"
             aria-live="polite"
             aria-atomic="true"
             data-bs-delay="5000"
             data-bs-autohide="true">
            <div class="toast-body">
                <p>
                    <span class="text-{type}">
                        <x-orchid-icon path="bs.circle-fill" class="toast-icon"/>
                    </span>
                    {message}
                </p>
                <button type="button" class="btn-close" data-bs-dismiss="toast"
                        aria-label="{{ __('Close') }}"></button>
            </div>
        </div>
    </template>


    @if (session()->has(\Orchid\Alert\Toast::SESSION_MESSAGE))
        <div class="toast"
             role="status"
             aria-live="polite"
             aria-atomic="true"
             data-bs-delay="{{ session(\Orchid\Alert\Toast::SESSION_DELAY) }}"
             data-bs-autohide="{{ session(\Orchid\Alert\Toast::SESSION_AUTO_HIDE) }}"
             data-turbo-temporary
        >
            <div class="toast-body">
                <p>
                    <span class="text-{{ session(\Orchid\Alert\Toast::SESSION_LEVEL) }}">
                        <x-orchid-icon path="bs.circle-fill" class="toast-icon"/>
                    </span>

                    {!! session(\Orchid\Alert\Toast::SESSION_MESSAGE) !!}
                </p>
                <button type="button" class="btn-close" data-bs-dismiss="toast"
                        aria-label="{{ __('Close') }}"></button>
            </div>
        </div>
    @endif

</div>
