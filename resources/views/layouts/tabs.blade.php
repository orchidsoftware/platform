@php
    $requestedTab = $activeTab !== null && array_key_exists($activeTab, $manyForms) ? $activeTab : null;
    $initialTab = (string) ($requestedTab ?? array_key_first($manyForms));
@endphp

<div
    class="layout-section"
    data-controller="tabs"
    data-action="keydown->tabs#navigate"
    data-tabs-slug="{{$templateSlug}}"
    data-tabs-active-tab="{{$requestedTab}}"
>
    <nav class="tab-strip">
        <div class="tab-strip-surface">
            <ul class="nav nav-pills nav-justified nav-scroll-bar" role="tablist">
                @foreach($manyForms as $name => $tab)
                    @php($selected = (string) $name === $initialTab)
                    <li class="nav-item" role="presentation">
                        <a
                            @class([
                                'nav-link',
                                'active' => $selected
                            ])
                            data-action="tabs#setActiveTab"
                            href="#tab-{{sha1($templateSlug.$name)}}"
                            data-bs-target="#tab-{{sha1($templateSlug.$name)}}"
                            id="button-tab-{{sha1($templateSlug.$name)}}"
                            aria-selected="{{ $selected ? 'true' : 'false' }}"
                            tabindex="{{ $selected ? 0 : -1 }}"
                            aria-controls="tab-{{sha1($templateSlug.$name)}}"
                            role="tab"
                            data-bs-toggle="tab">
                            {!! $name !!}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </nav>


    <section class="tab-content">
        @foreach($manyForms as $name => $forms)
            <div role="tabpanel"
                 id="tab-{{sha1($templateSlug.$name)}}"
                 aria-labelledby="button-tab-{{sha1($templateSlug.$name)}}"
                 @class([
                    'tab-pane',
                    'active' => (string) $name === $initialTab
                 ])
            >
                @foreach($forms as $form)
                    {!! $form !!}
                @endforeach
            </div>
        @endforeach
    </section>
</div>
