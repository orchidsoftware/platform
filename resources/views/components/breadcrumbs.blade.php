<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        @foreach ($items as $item)
            <li
                @class([
                    'breadcrumb-item',
                    'active' => $item['current'] ?? false,
                ])
            >
                @isset($item['breadcrumbs'])
                    <button
                        class="btn btn-sm breadcrumb-more"
                        type="button"
                        data-bs-toggle="dropdown"
                        data-bs-boundary="viewport"
                        aria-expanded="false"
                    >
                        <x-orchid-icon path="bs.three-dots" aria-hidden="true"/>
                    </button>

                    <ul class="dropdown-menu dropdown-menu-arrow breadcrumb-menu">
                        @foreach ($item['breadcrumbs'] as $breadcrumb)
                            <li>
                                @if ($breadcrumb->url())
                                    <a class="dropdown-item"
                                       href="{{ $breadcrumb->url() }}"
                                    >
                                        {{ $breadcrumb->title() }}
                                    </a>
                                @else
                                    <span class="dropdown-item-text">
                                        {{ $breadcrumb->title() }}
                                    </span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @else
                    @if ($item['breadcrumb']->url() && ! $item['current'])
                        <a class="breadcrumb-link"
                           href="{{ $item['breadcrumb']->url() }}"
                        >
                            {{ $item['breadcrumb']->title() }}
                        </a>
                    @else
                        {{ $item['breadcrumb']->title() }}
                    @endif
                @endif
            </li>
        @endforeach
    </ol>
</nav>
