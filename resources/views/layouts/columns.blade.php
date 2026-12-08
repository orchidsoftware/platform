<div class="layout-columns">
    @foreach($manyForms as $column)
        <div>
            @foreach($column as $item)
                {!! $item ?? '' !!}
            @endforeach
        </div>
    @endforeach
</div>
