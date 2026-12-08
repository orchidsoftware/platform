<div @class(['layout-split', 'layout-split-reverse' => $reverseOnPhone])
     style="--split-first: {{ $columnSpans[0] }}; --split-second: {{ $columnSpans[1] }};">
    @foreach($manyForms as $column)
        <div>
            @foreach($column as $item)
                {!! $item ?? '' !!}
            @endforeach
        </div>
    @endforeach
</div>
