<fieldset class="layout-group layout-group-list">

    @empty(!$title)
        <legend>{{ $title }}</legend>
    @endempty

    <dl class="layout-group-body">
        @foreach($columns as $column)
            <div class="legend-row">
                <dt>
                    {!! $column->buildDt($repository) !!}
                </dt>
                <dd>
                    {!! $column->buildDd($repository) !!}
                </dd>
            </div>
        @endforeach
    </dl>
</fieldset>
