@empty(!$title)
    <fieldset class="listing-heading">
        <div>
            <legend class="listing-title">
                {{ $title }}
            </legend>
        </div>
    </fieldset>
@endempty

<div class="layout-section sortable-list">
    @if($rows->isNotEmpty())
        <ol
            data-controller="sortable"
            data-sortable-selector-value=".reorder-handle"
            data-sortable-model-value="{{ get_class($rows->first()) }}"
            data-sortable-action-value="{{ route('orchid.sorting') }}"
            data-sortable-success-message-value="{{ $successSortMessage }}"
            data-sortable-failure-message-value="{{ $failureSortMessage }}"
            class="list-group">

            @foreach($rows as $model)
                <li
                    data-model-id="{{ $model->getKey() }}"
                    class="list-group-item sortable-row">
                    <button
                        type="button"
                        class="reorder-handle btn btn-link"
                        data-action="keydown.up->sortable#moveUp keydown.down->sortable#moveDown"
                        aria-label="{{ __('Reorder') }}"
                        title="{{ __('Drag to reorder. Use arrow keys for precise movement.') }}"
                    >
                        <x-orchid-icon path="bs.arrow-down-up"/>
                    </button>

                    @foreach($columns as $column)
                        <div class="sortable-column">
                            @if($showBlockHeaders)
                                <div class="sortable-column-label">
                                    {!! $column->buildDt($model) !!}
                                </div>
                            @endif

                            {!! $column->buildDd($model) !!}
                        </div>
                    @endforeach
                </li>
            @endforeach
        </ol>
    @else
        <x-orchid-empty-state
            class="sortable-empty-state"
            :icon="$iconNotFound"
            :title="$textNotFound"
            :description="$subNotFound"
        >
            {{ $actionNotFound }}
        </x-orchid-empty-state>
    @endif
</div>
