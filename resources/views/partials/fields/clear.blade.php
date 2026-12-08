<div class="form-group field-without-label">
    {!! $slot !!}

    @if($field->has('help'))
        <small class="form-text text-muted">
            {!! $field->get('help') !!}
        </small>
    @endif
</div>
