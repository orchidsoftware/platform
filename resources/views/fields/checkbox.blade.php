<div data-controller="checkbox"
     data-checkbox-indeterminate="{{$indeterminate}}">
    @if($sendTrueOrFalse ?? false)
        <input type="hidden" value="{{$attributes['novalue']}}" {{ $attributes->only(['name', 'form', 'disabled']) }}>
        <div class="form-check">
            <input value="{{$attributes['yesvalue']}}"
                   {{ $attributes->except('value') }}
                   @if(isset($attributes['value']) && $attributes['value']) checked @endif
            >
            <label class="form-check-label" for="{{$id}}">{{$placeholder ?? ''}}</label>
        </div>
    @else
        <div class="form-check">
            <input {{ $attributes }}
                   @if(isset($attributes['value']) && $attributes['value'] && (!isset($attributes['checked']) || $attributes['checked'] !== false)) checked @endif
            >
            <label class="form-check-label" for="{{$id}}">{{$placeholder ?? ''}}</label>
        </div>
    @endif
</div>

