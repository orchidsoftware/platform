<div class="filter-selection" data-controller="filter">
    <div class="btn-group filter-selection-control" role="group">
        <button class="btn btn-link dropdown-toggle filter-selection-toggle"
                data-bs-toggle="dropdown"
                aria-haspopup="true"
                aria-expanded="false">
            <x-orchid-icon path="bs.funnel"/>
            <span>{{__('Filters')}}</span>
        </button>

        <div class="dropdown-menu dropdown-menu-left dropdown-menu-arrow filter-popover"
             aria-labelledby="navbarDropdownMenuLink"
             data-turbo-permanent
             data-action="click->filter#onMenuClick"
        >
            <div class="dropdown-toggle" data-action="click->filter#onMenuClick"
                 data-filter-target="filterItem">
                <div class="filter-selection-fields">
                    @foreach($filters as $filter)
                        {!! $filter->render() !!}
                    @endforeach
                </div>

                <div class="filter-selection-actions">
                    <button type="submit"
                            form="filters"
                            class="btn btn-link btn-sm filter-apply"
                            data-action="click->filter#submit">
                        <span>{{__('Apply')}}</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    @foreach($filters as $filter)
        @if($filter->isApply())
            <a href="{{ $filter->resetLink() }}"
               class="badge filter-chip">
                <span>{{$filter->value()}}</span>
                <x-orchid-icon path="bs.x-lg"/>
            </a>
        @endif
    @endforeach
</div>

