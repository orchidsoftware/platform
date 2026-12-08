<a
    data-turbo="{{ var_export($turbo) }}"
    {{ $attributes }}
>
    @isset($icon)
        <x-orchid-icon :path="$icon" class="action-icon"/>
    @endisset

    {{ $name ?? '' }}
</a>
