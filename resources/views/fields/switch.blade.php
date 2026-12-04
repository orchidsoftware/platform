@if($sendTrueOrFalse ?? false)
    <input type="hidden" value="{{$attributes['novalue']}}" {{ $attributes->only(['name', 'form', 'disabled']) }}>
    <div class="form-check form-switch">
        <input value="{{$attributes['yesvalue']}}"
               {{ $attributes->except('value') }}
               @if(isset($attributes['value']) && $attributes['value']) checked @endif
        >
        <label class="form-check-label" for="{{$id}}">{{$placeholder ?? ''}}</label>
    </div>
@else
    <div class="form-check form-switch">
        <input {{ $attributes }}
               @if(isset($attributes['value']) && $attributes['value']) checked @endif
        >
        <label class="form-check-label" for="{{$id}}">{{$placeholder ?? ''}}</label>
    </div>
@endif
