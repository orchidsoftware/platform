@if(Orchid::getSearch()->isNotEmpty())
    <div class="aside-search" data-controller="search">
        <div class="aside-search-control">
            <div class="input-icon">
                <button type="button"
                        data-bs-toggle="modal"
                        data-bs-target="#search-modal"
                        aria-label="{{ __('Search') }}"
                        class="search-trigger form-control">
                    <span>{{ __('What to search...') }}</span>
                </button>
                <div class="input-icon-addon">
                    <x-orchid-icon path="bs.search"/>
                </div>
            </div>
        </div>
    </div>
@else
    <div class="aside-search-divider"></div>
@endif
