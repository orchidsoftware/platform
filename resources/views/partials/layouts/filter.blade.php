<div class="dropdown column-filter" data-controller="filter" data-action="click->filter#onMenuClick">
    <button class="btn btn-sm btn-link dropdown-toggle column-filter-toggle"
            type="button"
            data-bs-toggle="dropdown"
            data-bs-auto-close="outside"
            aria-haspopup="true"
            data-bs-boundary="viewport"
            aria-expanded="false">
        <x-orchid-icon path="bs.funnel"/>
    </button>
    <div class="dropdown-menu dropdown-menu-left dropdown-menu-arrow filter-popover">
        <div class="column-filter-fields">
            {!! $filter !!}
        </div>

        <div class="column-filter-actions">
            <button type="submit" form="filters" class="btn btn-link btn-sm dropdown-action-accent filter-apply">
                <span>{{__('Apply')}}</span>
            </button>
        </div>
    </div>
</div>
