<fieldset class="layout-group layout-group-list">

    @empty(!$title)
        <legend>{{ $title }}</legend>
    @endempty

    <dl class="layout-group-body">
        @foreach($columns as $column)
            <div class="d2-grid py-3 {{ $loop->first ? '' : 'border-top' }}">
                <dt class="text-muted fw-normal me-3">
                    {!! $column->buildDt($repository) !!}
                </dt>
                <dd class="text-body-emphasis">
                    {!! $column->buildDd($repository) !!}
                </dd>
            </div>
        @endforeach
    </dl>
</fieldset>
