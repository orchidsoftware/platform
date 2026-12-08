@extends(config('orchid.workspace', 'orchid::workspace.compact'))

@section('aside')
    <div class="aside"
         data-controller="menu"
         data-action="keydown.esc->menu#close">
        <header class="aside-header">
            <button type="button"
                    class="header-toggler"
                    data-menu-target="toggle"
                    data-action="menu#toggle"
                    aria-controls="headerMenuCollapse"
                    aria-expanded="false">
                <x-orchid-icon path="bs.three-dots-vertical" class="icon-menu" aria-hidden="true"/>

                <span>@yield('title')</span>
                <span class="visually-hidden">{{ __('Navigation') }}</span>
            </button>

            <a class="header-brand" href="{{ route(config('orchid.index')) }}">
                @includeFirst([config('orchid.template.header'), 'orchid::header'])
            </a>
        </header>

        <nav class="aside-collapse" id="headerMenuCollapse">

            @include('orchid::partials.search.trigger')

            <ul class="nav nav-pills aside-menu">
                {!! Orchid::renderMenu() !!}
            </ul>

            <div class="scroll-to-top-region"
                 data-action="click->html-load#goToTop"
                 title="{{ __('Scroll to top') }}">
                <div class="scroll-to-top-position">
                    <button type="button"
                            class="scroll-to-top"
                            data-controller="viewport-entrance-toggle"
                            data-viewport-entrance-toggle-class="scroll-to-top-visible">
                        <x-orchid-icon path="bs.chevron-up"/>
                        {{ __('Scroll to top') }}
                    </button>
                </div>
            </div>

            <footer class="aside-footer">
                <div class="aside-footer-content">
                    @includeWhen(Auth::check(), 'orchid::partials.profile')
                </div>
            </footer>
        </nav>
    </div>
@endsection

@section('workspace')
    <x-orchid-breadcrumbs/>

    <div class="command-bar-wrapper">
        <div class="layout command-bar-panel @sectionMissing('navbar') command-bar-panel-empty @endif">
            <header class="command-bar-heading">
                <h1 class="m-0 fw-light h3 text-body-emphasis">@yield('title')</h1>
                <small class="text-muted" title="@yield('description')">@yield('description')</small>
            </header>
            <nav class="command-bar-navigation">
                <ul class="nav command-bar command-bar-actions">
                    @yield('navbar')
                </ul>
            </nav>
        </div>
    </div>

    @include('orchid::partials.alert')
    @yield('content')
@endsection
