<div data-controller="input"
     data-input-mask="{{$mask ?? ''}}"
>
    @include('orchid::partials.fields.nativeInput', ['input' => $attributes])
</div>

@empty(!$datalist)
    <datalist id="datalist-{{$name}}">
        @foreach($datalist as $item)
            <option value="{{ $item }}">
        @endforeach
    </datalist>
@endempty
