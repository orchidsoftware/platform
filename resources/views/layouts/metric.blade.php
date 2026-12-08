<div class="layout-section metrics-panel">
    @isset($title)
        <legend>
            {{ __($title) }}
        </legend>
    @endisset
    <div class="layout-metrics">
        @foreach($metrics as $key => $metric)
            <div class="layout-metric">
                <div class="metric-card">
                    <small class="metric-label">{{ __($key) }}</small>
                    <p class="h3 metric-value">
                        {{ is_array($metric) ? $metric['value'] : $metric }}

                        @if(isset($metric['diff']) && (float)$metric['diff'] !== 0.0)
                            <small class="small {{ (float)$metric['diff'] < 0 ? 'text-danger': 'text-success' }}">
                                {{ $metric['formattedDiff'] }}&nbsp;%
                            </small>
                        @endif
                    </p>
                </div>
            </div>
        @endforeach
    </div>
</div>
