<div class="filter-panel">
    <div class="filter-panel-row" data-controller="filter">
        @foreach ($filters as $filter)
            <div class="filter-panel-field">
                {!! $filter->render() !!}
            </div>
        @endforeach
        <div class="filter-panel-actions">
            <div class="btn-group" role="group">
                <button type="button" data-action="filter#clear" class="btn btn-default">
                    <x-orchid-icon class="filter-action-icon" path="bs.arrow-repeat"/> {{ __('Reset') }}
                </button>
                <button type="submit" form="filters" class="btn btn-default">
                    <x-orchid-icon class="filter-action-icon" path="bs.funnel"/> {{ __('Apply') }}
                </button>
            </div>
        </div>
    </div>
</div>

