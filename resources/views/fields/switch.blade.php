@php
    $input = $attributes->except('checked')->merge(['id' => $id, 'checked' => ! empty($attributes['value']) || ($attributes['checked'] ?? false)]);

    if (isset($sendTrueOrFalse)) {
        $input = $input->except('value')->merge(['value' => $attributes['yesvalue']]);
    }
@endphp

@if(isset($sendTrueOrFalse) && ! ($attributes['disabled'] ?? false))
    <input type="hidden" {{ $attributes->only(['name', 'form']) }} value="{{ $attributes['novalue'] }}">
@endif

<div class="form-check form-switch">
    @include('orchid::partials.fields.nativeInput', ['input' => $input])
    <label class="form-check-label" for="{{$id}}">{{$placeholder ?? ''}}</label>
</div>
