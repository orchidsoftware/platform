<footer class="pagination-footer">
        <div class="pagination-summary">
            @if(isset($columns) && \Orchid\Screen\TD::isShowVisibleColumns($columns))
                <div class="btn-group dropup pagination-column-menu">
                    <button type="button"
                            class="btn btn-sm btn-link dropdown-toggle pagination-column-toggle"
                            data-bs-toggle="dropdown"
                            data-bs-auto-close="outside"
                            aria-haspopup="true"
                            data-bs-boundary="viewport"
                            data-bs-popper-config='{"strategy": "fixed"}'
                            aria-expanded="false">
                        {{ __('Configure columns') }}
                    </button>
                    <div class="dropdown-menu">
                        @foreach($columns as $column)
                            {!! $column->buildItemMenu() !!}
                        @endforeach
                    </div>
                </div>
            @endif

            @if($paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
                <small class="pagination-count">
                    {{ __('Displayed records: :from-:to of :total',[
                        'from' => ($paginator->currentPage() -1 ) * $paginator->perPage() + 1,
                        'to' => ($paginator->currentPage() -1 ) * $paginator->perPage() + count($paginator->items()),
                        'total' => $paginator->total(),
                    ]) }}
                </small>
            @endif

        </div>
        <div class="pagination-links">
            @if($paginator instanceof \Illuminate\Contracts\Pagination\CursorPaginator)
                {!!
                    $paginator->appends(request()
                        ->except(['page','_token']))
                        ->links('orchid::partials.pagination')
                !!}
            @elseif($paginator instanceof \Illuminate\Contracts\Pagination\Paginator)
                {!!
                    $paginator->appends(request()
                        ->except(['page','_token']))
                        ->onEachSide($onEachSide ?? 3)
                        ->links('orchid::partials.pagination')
                !!}
            @endif
        </div>
</footer>
