@extends('orchid::app')

@section('body')
    <div class="content-frame form-signin">
        <a class="auth-brand" href="{{ Orchid::prefix() }}">
            @includeFirst([config('orchid.template.header'), 'orchid::header'])
        </a>

        <div class="auth-panel-row">
            <div class="auth-panel-column">
                <div class="auth-panel">
                    @yield('content')
                </div>
            </div>
        </div>

        @includeFirst([config('orchid.template.footer'), 'orchid::footer'])
    </div>
@endsection
