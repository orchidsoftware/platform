@php
    $repeaterPlaceholder = '__repeater_'.hash('sha256', $name).'__';
    $repeaterNumericKeys = array_filter(array_keys($value), 'is_numeric');
    $repeaterIndex = $repeaterNumericKeys === [] ? 0 : max($repeaterNumericKeys) + 1;
@endphp
<div class="repeater"
     data-controller="repeater"
     data-repeater-index="{{ $repeaterIndex }}"
     data-repeater-rows="{{ $maxRows }}"
     data-repeater-placeholder="{{ $repeaterPlaceholder }}"
     data-repeater-name="{{ $name }}"
     data-repeater-readonly="{{ $readonly ? 'true' : 'false' }}"
     data-repeater-disabled="{{ $disabled ? 'true' : 'false' }}"
>
    @unless($disabled)
    <input type="hidden" name="{{ $name }}" value="" data-repeater-target="empty" @if($form ?? null) form="{{ $form }}" @endif>
    @endunless
    <fieldset @disabled($disabled || $readonly) @if($readonly && !$disabled) data-repeater-readonly-fieldset @endif>
    <div class="repeater-rows" data-repeater-target="rows">
        @foreach($value as $key => $row)
            @include('orchid::partials.fields.repeaterRow', ['row' => $row, 'key' => $key])
        @endforeach
    </div>

    <div class="repeater-add" data-repeater-target="addRow">
        <button type="button" class="btn btn-outline-secondary" data-action="repeater#addRow">
            <x-orchid-icon :id="null" path="bs.plus" class="field-add-icon"/>
            {{ __($addRowLabel) }}
        </button>
    </div>

    <template data-repeater-target="template">
        @include('orchid::partials.fields.repeaterRow', ['row' => [], 'key' => $repeaterPlaceholder])
    </template>
    </fieldset>
</div>
