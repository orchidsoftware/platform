<div class="chart-panel"
     data-controller="chart"
     data-action="load@window->chart#render"
     data-chart-type-value="{{ $chart['type'] }}"
     data-chart-labels-value="{{ json_encode($chart['data']['labels']) }}"
     data-chart-datasets-value="{{ json_encode($chart['data']['datasets']) }}"
     data-chart-markers-value="{{ json_encode($chart['data']['markers'] ?? []) }}"
     data-chart-regions-value="{{ json_encode($chart['data']['regions'] ?? []) }}"
     @foreach($chart['options'] as $option => $value)
         @if($option === 'gradient' && is_array($value))
             data-chart-gradient-value="true"
             @foreach($value as $endpoint => $opacity)
                 data-chart-gradient-{{ \Illuminate\Support\Str::kebab($endpoint) }}-value="{{ $opacity }}"
             @endforeach
         @else
             data-chart-{{ \Illuminate\Support\Str::kebab($option) }}-value="{{ json_encode($value) }}"
         @endif
     @endforeach
>
    <div class="chart-surface">

        <div class="chart-heading">
            <legend>
                <div class="chart-title">
                    <small>{{ __($title ?? '') }}</small>

                    @if($export)
                        <a href="#" class="chart-export" data-action="chart#export:prevent" title="{{ __('Export') }}">
                            <x-orchid-icon path="bs.cloud-arrow-down"/>
                        </a>
                    @endif
                </div>

                @empty(!$description)
                    <p class="small chart-description">
                        {!! __($description  ?? '') !!}
                    </p>
                @endempty
            </legend>

        </div>

        <div class="chart-plot">
            <figure data-chart-target="canvas" class="chart-canvas"
                    style="min-height: {{ $height }}px"></figure>
        </div>
    </div>
</div>
