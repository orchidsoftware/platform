<dialog class="modal fade center-scale"
     id="confirm-dialog"
     data-controller="confirm"
     role="dialog"
     aria-labelledby="confirm-dialog-title"
>
    <div class="modal-dialog modal-compact">
        <div class="modal-content">
            <div class="modal-header modal-heading">
                <h4 class="modal-title modal-wrapped-title"
                    id="confirm-dialog-title">
                    {{ __('Are you sure?') }}
                </h4>
                <button type="button"
                        class="btn-close"
                        title="{{ __('Close') }}"
                        data-bs-dismiss="modal"
                        aria-label="{{ __('Close') }}">
                </button>
            </div>
            <div class="modal-body">
                <div class="confirm-message" data-confirm-target="message">

                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-link" data-bs-dismiss="modal">
                    {{ __('Cancel') }}
                </button>

                <div data-confirm-target="button">

                </div>
            </div>
        </div>
    </div>
</dialog>
