<dialog class="modal fade center-scale"
     data-controller="modal"
     role="dialog"
     id="notification-modal"
     aria-labelledby="notification-modal-title"
>
    <div class="modal-dialog modal-fullscreen-md-down modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header notification-header">
                <h4 class="modal-title notification-title"
                    id="notification-modal-title"
                    data-modal-target="title">
                    {{ __('Notification') }}
                </h4>
                <button type="button"
                        class="btn-close"
                        title="{{ __('Close') }}"
                        data-bs-dismiss="modal"
                        aria-label="{{ __('Close') }}">
                </button>
            </div>
            <div class="modal-body notification-body">
                <div class="notification-list" id="orchid-notifications">
                    @include('orchid::partials.result-placeholder')
                </div>
            </div>
            <div class="modal-footer">
                <div id="orchid-notifications-footer" hidden>
                </div>
            </div>
        </div>
    </div>
</dialog>
