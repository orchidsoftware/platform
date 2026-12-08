@forelse ($results as $group)

    @empty(!$group['label'])
        <div class="search-result-label">
            {{ $group['label'] }}
        </div>
    @endempty

    @foreach ($group['result'] as $item)
        <div
            tabindex="0"
            data-search-item
            data-action="keydown->search#keydown"
            class="search-result-item">

            @empty(!$item->image())
                <div class="thumbnail-sm search-result-image">
                    <img src="{{ $item->image() }}" alt="{{ $item->title() }}">
                </div>
            @endempty

            <div class="search-result-content">
                <div>
                    <a href="{{ $item->url() }}"
                       class="search-result-link">
                        {{ $item->title() }}
                    </a>
                </div>
                <div class="search-result-description">
                    {{ $item->subTitle() }}
                </div>
            </div>

            <div class="search-result-item-icon">
                <x-orchid-icon path="bs.arrow-return-left" width="1.25rem" height="1.25rem"/>
            </div>
        </div>
    @endforeach

@empty
    <x-orchid-empty-state
        icon="bs.search"
        :title="__('No results')"
        :description="__('Try a different search.')"
    />
@endforelse
