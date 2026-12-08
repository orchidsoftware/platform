@extends(config('orchid.workspace', 'orchid::workspace.compact'))

@section('aside')
    <div class="aside col-xs-12 col-lg-3 col-xl-2 bg-dark d-flex flex-column"
         data-controller="menu"
         data-action="keydown.esc->menu#close">
        <header class="p-3 mt-lg-4 w-100 d-flex align-items-center">
            <button type="button"
                    class="header-toggler d-lg-none me-auto order-first d-flex align-items-center lh-1 link-body-emphasis"
                    data-menu-target="toggle"
                    data-action="menu#toggle"
                    aria-controls="headerMenuCollapse"
                    aria-expanded="false">
                <x-orchid-icon path="bs.three-dots-vertical" class="icon-menu" aria-hidden="true"/>

                <span class="ms-2">@yield('title')</span>
                <span class="visually-hidden">{{ __('Navigation') }}</span>
            </button>

            <a class="header-brand order-last link-body-emphasis" href="{{ route(config('orchid.index')) }}">
                @includeFirst([config('orchid.template.header'), 'orchid::header'])
            </a>
        </header>

        <nav class="aside-collapse w-100 d-lg-flex flex-column collapse-horizontal text-body-emphasis" id="headerMenuCollapse">

            @include('orchid::partials.search.trigger')

            <ul class="nav nav-pills flex-column mb-md-1 mb-auto ps-0 gap-1">
                {!! Orchid::renderMenu() !!}
            </ul>

            <div class="h-100 w-100 position-relative to-top cursor d-none d-md-flex mt-md-5"
                 data-action="click->html-load#goToTop"
                 title="{{ __('Scroll to top') }}">
                <div class="bottom-left w-100 mb-2 ps-3 overflow-hidden">
                    <small data-controller="viewport-entrance-toggle"
                           class="scroll-to-top d-flex align-items-center gap-3"
                           data-viewport-entrance-toggle-class="show">
                        <x-orchid-icon path="bs.chevron-up"/>
                        {{ __('Scroll to top') }}
                    </small>
                </div>
            </div>

            <footer class="position-sticky bottom-0">
                <div class="bg-dark position-relative overflow-hidden" style="padding-bottom: 10px;">
                    @includeWhen(Auth::check(), 'orchid::partials.profile')
                </div>
            </footer>
        </nav>
    </div>
@endsection

@section('workspace')
    <x-orchid-breadcrumbs/>

    <div class="order-last order-md-0 command-bar-wrapper">
        <div class="@hasSection('navbar') @else d-none d-md-block @endif layout command-bar-panel d-md-flex align-items-center">
            <header class="d-none d-md-block col-xs-12 col-md p-0 me-3">
                <h1 class="m-0 fw-light h3 text-body-emphasis">@yield('title')</h1>
                <small class="text-muted" title="@yield('description')">@yield('description')</small>
            </header>
            <nav class="col-xs-12 col-md-auto ms-md-auto p-0">
                <ul class="nav command-bar command-bar-actions">
                    @yield('navbar')
                </ul>
            </nav>
        </div>
    </div>

    @include('orchid::partials.alert')
    @yield('content')
@endsection
