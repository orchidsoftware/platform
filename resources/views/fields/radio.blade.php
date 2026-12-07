<div class="form-check">
    @include('orchid::partials.fields.nativeInput', ['input' => $attributes->merge(['id' => $id])])
    <label class="form-check-label" for="{{$id}}">{{$placeholder ?? ''}}</label>
</div>
