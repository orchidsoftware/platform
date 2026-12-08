<th @empty(!$width) width="{{$width}}" @endempty class="table-cell table-cell-{{$align}}" data-column="{{ $slug }}">
    <div class="table-column-heading">
        @includeWhen($filter !== null, "orchid::partials.layouts.filter", ['filter' => $filter])

        @if($sort)
            <a href="{{ $sortUrl }}"
               class="table-sort-link @if(!is_sort($column)) table-sort-idle @endif">
                {!! $title !!}

                <x-orchid-popover :content="$popover"/>

                <span class="table-sort-indicator" aria-hidden="true">
                    @if(is_sort($column))
                        @php $sortIcon = get_sort($column) === 'desc' ? 'bs.sort-down' : 'bs.sort-up' @endphp
                        <x-orchid-icon :path="$sortIcon"/>
                    @endif
                </span>
            </a>
        @else
            {!! $title !!}

            <x-orchid-popover :content="$popover"/>
        @endif
    </div>

    @if($filterString)
        <div data-controller="filter" class="table-filter-value">
            <a href="#"
               data-action="filter#clearFilter"
               data-filter="{{$column}}"
               class="badge filter-chip">
                <span>{{ $filterString }}</span>
                <x-orchid-icon path="bs.x-lg"/>
            </a>
        </div>
    @endif
</th>
