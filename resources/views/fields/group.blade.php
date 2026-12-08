<div class="field-group form-group {{ $align }}"
    @style([
        '--field-group-columns: '.count($group),
        'grid-template-columns: '. $widthColumns => $widthColumns !== null,
    ])>
    @foreach($group as $field)
        <div class="{{ $class }}
                    {{ $loop->first && $itemToEnd ? 'ms-auto': '' }}
            ">
            {!! $field !!}
        </div>
    @endforeach
</div>
