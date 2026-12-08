<div
    data-controller="datetime"
    class="input-group datetime-control"
    @if($attributes['readonly'] ?? false) data-field-readonly @endif
    {{ $dataAttributes }}>
    <input type="text"
           placeholder="{{ __($placeholder ?? '') }}"
           {{ $attributes->except('placeholder') }}
           autocomplete="off"
           data-datetime-target="instance"
    >

    @if(true === $allowEmpty)
        <button type="button" class="btn btn-default"
                title="{{ __('Clear') }}" aria-label="{{ __('Clear') }}"
                data-action="datetime#clear"
                @disabled(($attributes['disabled'] ?? false) || ($attributes['readonly'] ?? false))>
            <x-orchid-icon path="bs.x-lg" class="datetime-clear-icon"/>
        </button>
    @endif

    @foreach($quickDates as $name => $value)
        <button type="button" class="btn btn-default" data-action="click->datetime#setValue" data-value="{{ $value }}"
                @disabled(($attributes['disabled'] ?? false) || ($attributes['readonly'] ?? false))>
            {{ $name }}
        </button>
    @endforeach
</div>
