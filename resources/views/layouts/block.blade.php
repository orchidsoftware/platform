<fieldset class="layout-section layout-block">
    @if(!empty($title) || !empty($description))
    <div class="layout-block-heading">
        <legend>
            {{ __($title ?? '') }}

            @if(!empty($description))
            <p class="small layout-block-description">
                {!! __($description  ?? '') !!}
            </p>
            @endif
        </legend>
    </div>
    @endif
    <div @class(['layout-block-side' => !$vertical, 'layout-block-panel'])>

        <div class="layout-wrapper layout-block-content">
            @foreach($manyForms as $key => $layouts)
                @foreach($layouts as $layout)
                    {!! $layout ?? '' !!}
                @endforeach
            @endforeach
        </div>

        @empty(!$commandBar)
            <div class="layout-block-actions">
                @foreach($commandBar as $command)
                    <div>
                        {!! $command !!}
                    </div>
                @endforeach
            </div>
        @endempty
    </div>
</fieldset>

