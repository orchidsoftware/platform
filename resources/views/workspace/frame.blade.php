<div @class(['workspace-frame', 'workspace-frame-compact' => $compact])>
    <div @class(['workspace', 'workspace-limit' => $compact])>
        @yield('workspace')

        @includeFirst([config('orchid.template.footer'), 'orchid::footer'])
    </div>
</div>
