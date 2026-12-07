@php
    $checked = ($attributes['checked'] ?? false)
        || (! empty($attributes['value']) && (isset($sendTrueOrFalse) || ($attributes['checked'] ?? true) !== false));
    $input = $attributes->except('checked')->merge(['checked' => $checked]);

    if (isset($sendTrueOrFalse)) {
        $input = $input->except('value')->merge(['value' => $attributes['yesvalue']]);
    }
@endphp

<div data-controller="checkbox"
     data-checkbox-indeterminate="{{$indeterminate}}">
    @if(isset($sendTrueOrFalse) && ! ($attributes['disabled'] ?? false))
        <input type="hidden" {{ $attributes->only(['name', 'form']) }} value="{{ $attributes['novalue'] }}">
    @endif
    <div class="form-check">
        @include('orchid::partials.fields.nativeInput', ['input' => $input])
        <label class="form-check-label" for="{{$id}}">{{$placeholder ?? ''}}</label>
    </div>
</div>
