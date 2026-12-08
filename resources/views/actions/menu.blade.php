@php
    $isSideMenu = ($menuVariant ?? null) === 'side';
@endphp

@isset($title)
    <li class="nav-item menu-section" role="presentation">
        <small class="menu-section-label">{{ __($title) }}</small>
    </li>
@endisset

@if (!empty($name))
    @php
        $activeClass = (string) active($active);
        $hasChildren = collect($list)->isNotEmpty();
    @endphp

    <li @class(['nav-item', $activeClass, 'menu-item-expandable' => $hasChildren])>
        <a data-turbo="{{ var_export($turbo) }}"
            @if (!$hasChildren && $activeClass !== '') aria-current="page" @endif
            {{ $attributes->merge(['class' => $activeClass]) }}
        >
            @isset($icon)
                <x-orchid-icon :path="$icon"
                               :id="null"
                               :role="null"
                               aria-hidden="true"
                               focusable="false"
                               class="menu-icon"/>
            @endisset

            <span class="menu-label">{{ $name ?? '' }}</span>

            @isset($badge)
                <b class="badge menu-badge menu-badge-{{$badge['class']}}">{{$badge['data']()}}</b>
            @endisset

            @if($isSideMenu && $hasChildren)
                <x-orchid-icon path="bs.chevron-down"
                               :id="null"
                               :role="null"
                               class="menu-disclosure"
                               aria-hidden="true"
                               focusable="false"/>
            @endif
        </a>

        @if($hasChildren)
            <div class="collapse sub-menu {{ active($active, 'show') }}"
                 id="menu-{{$slug}}"
                 @isset($parent)
                    data-bs-parent="#menu-{{$parent}}"
                 @else
                    data-bs-parent="#headerMenuCollapse"
                 @endisset
            >
                <div class="sub-menu-rule" aria-hidden="true"></div>
                <ul class="nav nav-pills sub-menu-list">
                    @foreach($list as $item)
                        {!! $item->build($source) !!}
                    @endforeach
                </ul>
            </div>
        @endif
    </li>
@endif

@if($divider)
    @if($isSideMenu)
        <li class="menu-divider menu-divider-visible" role="separator"></li>
    @else
        <li class="menu-divider"></li>
    @endif
@endif
