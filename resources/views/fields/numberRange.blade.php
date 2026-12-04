<div class="row g-2">
    <div class="col-md-6">
        <label class="form-label small" for="min_{{ $attributes['id'] }}">{{ __($fromLabel ?? 'Minimum') }}</label>
        <input name="{{ $attributes['name'] }}[min]"
               id="min_{{ $attributes['id'] }}"
               value="{{ $value['min'] ?? null }}"
               placeholder="{{ __('Minimum') }}"
               {{ $attributes->except(['name', 'id', 'value', 'placeholder']) }}>
    </div>
    <div class="col-md-6">
        <label class="form-label small" for="max_{{ $attributes['id'] }}">{{ __($toLabel ?? 'Maximum') }}</label>
        <input name="{{ $attributes['name'] }}[max]"
               id="max_{{ $attributes['id'] }}"
               value="{{ $value['max'] ?? null }}"
               placeholder="{{ __('Maximum') }}"
               {{ $attributes->except(['name', 'id', 'value', 'placeholder']) }}>
    </div>
</div>
