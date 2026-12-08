<div {{ $attributes->class('empty-state') }}>
    @if(filled($icon))
        <x-orchid-icon :path="$icon"
                       width="1.75rem"
                       height="1.75rem"
                       class="empty-state-icon"/>
    @endif

    @if(filled($title))
        <h3 class="h5 empty-state-title">
            {{ $title }}
        </h3>
    @endif

    @if(filled($description))
        <p class="empty-state-description">
            {{ $description }}
        </p>
    @endif

    @if($slot->hasActualContent())
        <div class="empty-state-actions">
            {{ $slot }}
        </div>
    @endif
</div>
