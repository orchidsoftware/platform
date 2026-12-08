<dialog class="modal fade center-scale modal-animated"
     data-controller="modal"
     data-action="beforetoggle->modal#opening close->modal#closed"
     closedby="any"
     id="search-modal"
     aria-label="{{ __('Search') }}"
>
    <div class="modal-dialog modal-fullscreen-md-down">
        <div class="modal-content">

            <div class="modal-body search-dialog-body">
                <div class="search-dialog-content"
                     data-controller="search"
                     data-search-failed-message-value="{{ __('Search is temporarily unavailable.') }}"
                >
                    <div class="input-icon">
                        <div class="input-icon-addon">
                            <x-orchid-icon path="bs.search"/>
                        </div>
                        <input
                            data-action="input->search#query keydown->search#keydown"
                            data-search-target="query"
                            autocomplete="off"
                            autofocus
                            type="text"
                            value="@yield('search')"
                            class="form-control"
                            aria-label="{{ __('Search') }}"
                            placeholder="{{ __('What to search...') }}"
                        >
                        <div class="input-icon-addon">
                            <button type="button"
                                    class="btn-close"
                                    title="{{ __('Close') }}"
                                    commandfor="search-modal" command="close"
                                    aria-label="{{ __('Close') }}">
                            </button>
                        </div>
                    </div>

                    @include('orchid::partials.search.placeholder')

                    <div id="search-result"
                         data-search-target="result"
                         class="search-results list-group" hidden>
                    </div>

                </div>
            </div>
        </div>
    </div>
</dialog>
