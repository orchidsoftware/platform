@push('modals-container')
    <dialog class="modal fade center-scale {{$type}}"
         id="screen-modal-{{$key}}"
         closedby="{{ $staticBackdrop ? 'closerequest' : 'any' }}"
         aria-labelledby="screen-modal-title-{{$key}}"
         data-controller="modal"
         data-action="beforetoggle->modal#opening close->modal#closed"
         data-modal-slug-value="{{ $templateSlug }}"
         data-modal-url-value="{{ $deferredRoute }}"
         @if(!empty($deferrerParams))
            data-modal-parameters-value='@json($deferrerParams)'
         @endif
         data-modal-open-value="{{ var_export($open) }}"
    >
        <div @class([
                 'modal-dialog',
                 'modal-fullscreen-md-down',
                 'modal-dialog-scrollable' => $scrollable,
                 $size,
             ])
             id="screen-modal-type-{{$key}}"
        >
            <form class="modal-content"
                  action="{{ $method }}"
                  id="screen-modal-form-{{$key}}"
                  method="post"
                  enctype="multipart/form-data"
                  data-controller="form"
                  data-action="form#submit"
            >
                <div class="modal-placeholder">
                    <div class="placeholder-glow modal-placeholder-heading">
                        <span class="placeholder placeholder-line h5" style="--placeholder-width: 50%"></span>
                        <button type="button"
                                class="btn-close"
                                title="{{ __('Close') }}"
                                commandfor="screen-modal-{{$key}}" command="close"
                                aria-label="{{ __('Close') }}"></button>
                    </div>

                    @foreach ([
                        [58.3333, 33.3333, 33.3333, 50, 66.6667, 58.3333, 33.3333, 33.3333, 50, 66.6667, 25, 58.3333],
                        [25, 58.3333, 58.3333, 33.3333, 33.3333, 50, 66.6667, 33.3333],
                    ] as $widths)
                        <p class="placeholder-glow">
                            @foreach ($widths as $width)
                                <span class="placeholder placeholder-line" style="--placeholder-width: {{ $width }}%"></span>
                            @endforeach
                        </p>
                    @endforeach
                </div>
                <div class="modal-header modal-heading">
                    <h4 class="modal-title modal-wrapped-title"
                        id="screen-modal-title-{{$key}}"
                        data-modal-target="title">{{$title}}</h4>
                    <button type="button"
                            class="btn-close"
                            title="{{ __('Close') }}"
                            commandfor="screen-modal-{{$key}}" command="close"
                            aria-label="{{ __('Close') }}">
                    </button>
                </div>
                <div class="modal-body layout-wrapper">
                    <x-orchid-stream target="{{$templateSlug}}">
                        <div id="{{ $templateSlug }}">
                            @if(!empty($deferrerParams) == \Orchid\Support\Facades\Orchid::isPartialRequest())
                                @foreach($manyForms as $formKey => $modal)
                                    @foreach($modal as $item)
                                        {!! $item ?? '' !!}
                                    @endforeach
                                @endforeach
                            @endif
                            @csrf
                        </div>
                    </x-orchid-stream>
                </div>
                <div class="modal-footer">
                    @if(!$withoutCloseButton)
                        <button type="button" class="btn btn-link" commandfor="screen-modal-{{$key}}" command="close">
                            {{ $close }}
                        </button>
                    @endif

                    @empty($commandBar)
                        @if(!$withoutApplyButton)
                            <button type="submit"
                                    id="submit-modal-{{$key}}"
                                    data-turbo="{{ var_export($turbo) }}"
                                    class="btn btn-default">
                                {{ $apply }}
                            </button>
                        @endif
                    @else
                        {!! $commandBar !!}
                    @endempty
                </div>
            </form>
        </div>
    </dialog>
@endpush
