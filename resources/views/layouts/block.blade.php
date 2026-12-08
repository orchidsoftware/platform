<fieldset class="layout-block mb-3">
    @if(!empty($title) || !empty($description))
    <div class="layout-block-heading px-3">
        <legend class="text-body-emphasis px-2 mt-2">
            {{ __($title ?? '') }}

            @if(!empty($description))
            <p class="small text-muted mt-2 mb-0 text-balance">
                {!! __($description  ?? '') !!}
            </p>
            @endif
        </legend>
    </div>
    @endif
    <div @class(['layout-block-side' => !$vertical, 'shadow-sm', 'h-100'])>

        <div class="bg-white d-flex flex-column layout-wrapper {{ empty($commandBar) ? 'rounded' : 'rounded-top' }}">
            @foreach($manyForms as $key => $layouts)
                @foreach($layouts as $layout)
                    {!! $layout ?? '' !!}
                @endforeach
            @endforeach
        </div>

        @empty(!$commandBar)
            <div class="bg-light px-4 py-3 d-flex flex-wrap justify-content-end rounded-bottom gap-2">
                @foreach($commandBar as $command)
                    <div>
                        {!! $command !!}
                    </div>
                @endforeach
            </div>
        @endempty
    </div>
</fieldset>

