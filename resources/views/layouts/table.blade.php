@empty(!$title)
    <fieldset class="listing-heading">
            <div>
                <legend class="listing-title">
                    {{ $title }}
                </legend>
            </div>
    </fieldset>
@endempty

<div class="layout-panel table-panel"
     data-controller="table"
     data-table-slug="{{$slug}}"
>

    <div class="table-responsive"
         data-controller="table-scroll"
         data-action="keydown.left->table-scroll#scroll keydown.right->table-scroll#scroll"
         data-table-scroll-label-value="{{ ($title ?? null) ?: __('Table') }}">
        <table @class([
                    'table',
                    'table-empty'    => $rows->isEmpty(),
                    'table-compact'  => $compact,
                    'table-striped'  => $striped,
                    'table-bordered' => $bordered,
                    'table-hover'    => $hoverable,
               ])>

            @if($showHeader)
                <thead>
                    <tr>
                        @foreach($columns as $column)
                            {!! $column->buildTh() !!}
                        @endforeach
                    </tr>
                </thead>
            @endif

            <tbody>

            @foreach($rows as $source)
                <tr>
                    @foreach($columns as $column)
                        {!! $column->buildTd($source, $loop->parent) !!}
                    @endforeach
                </tr>
            @endforeach

            @if($total->isNotEmpty() && $rows->isNotEmpty())
                <tr>
                    @foreach($total as $column)
                        {!! $column->buildTd($repository, $loop) !!}
                    @endforeach
                </tr>
            @endif

            </tbody>
        </table>
    </div>

    @if($rows->isEmpty())
        <x-orchid-empty-state
            class="table-empty-state"
            :icon="$iconNotFound"
            :title="$textNotFound"
            :description="$subNotFound"
        >
            {{ $actionNotFound }}
        </x-orchid-empty-state>
    @else

        @include('orchid::layouts.pagination',[
                'paginator' => $rows,
                'columns' => $columns,
                'onEachSide' => $onEachSide,
        ])

    @endif
</div>
