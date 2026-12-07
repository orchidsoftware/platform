@php
    $inputType = strtolower($input['type'] ?? 'text');
    $locked = ($input['readonly'] ?? false) && ! ($input['disabled'] ?? false)
        && in_array($inputType, ['checkbox', 'color', 'file', 'radio', 'range'], true);
@endphp

<input {{ $locked ? $input->except(['disabled', 'readonly'])->merge(['disabled' => true, 'data-field-readonly' => true]) : $input }}>

@if($locked && isset($input['name']))
    @if(in_array($inputType, ['color', 'range'], true))
        {{-- Keep the browser's value normalization for color and range. --}}
        <input hidden {{ $input->only(['type', 'name', 'form', 'value', 'min', 'max', 'step']) }}>
    @elseif(in_array($inputType, ['radio', 'checkbox'], true) && ($input['checked'] ?? false))
        <input type="hidden" {{ $input->only(['name', 'form']) }} value="{{ $input['value'] ?? 'on' }}">
    @endif
@endif
