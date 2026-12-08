<nav class="layout-section side-menu" aria-label="{{ __($label) }}" data-side-menu>
    <button class="btn btn-block collapsed side-menu-toggle"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#{{ $domId }}-collapse"
            data-side-menu-toggle
            aria-expanded="false"
            aria-controls="{{ $domId }}-collapse"
    >
        <span>{{ __($label) }}</span>
        <x-orchid-icon path="bs.list"
                       :id="null"
                       :role="null"
                       aria-hidden="true"
                       focusable="false"/>
    </button>

    <div class="collapse side-menu-panel" id="{{ $domId }}-collapse" data-side-menu-collapse>
        <ul class="nav nav-pills side-menu-list"
            id="menu-{{ $domId }}"
            data-side-menu-list
        >
            {!! $navigations !!}
        </ul>
    </div>
</nav>
