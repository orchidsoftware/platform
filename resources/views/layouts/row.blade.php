<fieldset class="layout-group">

    @empty(!$title)
        <legend>{{ $title }}</legend>
    @endempty

    <div class="layout-group-body layout-group-fields">
        {!! $form ?? '' !!}
    </div>
</fieldset>
