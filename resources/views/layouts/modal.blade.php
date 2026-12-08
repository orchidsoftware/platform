@push('modals-container')
    <dialog class="modal fade center-scale {{$type}}"
         id="screen-modal-{{$key}}"
         role="dialog"
         aria-labelledby="screen-modal-title-{{$key}}"
         data-controller="modal"
         data-modal-slug-value="{{ $templateSlug }}"
         data-modal-url-value="{{ $deferredRoute }}"
         @if(!empty($deferrerParams))
            data-modal-parameters-value='@json($deferrerParams)'
         @endif
         data-modal-open-value="{{ var_export($open) }}"
        {{$staticBackdrop ? "data-bs-backdrop=static" : ''}}
    >
        <div @class([
                 'modal-dialog',
                 'modal-fullscreen-md-down',
                 'modal-dialog-scrollable' => $scrollable,
                 $size,
             ])
             role="document"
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
                <div class="p-4 modal-placeholder">
                    <div class="placeholder-glow mb-3 mt-1 d-flex align-items-center">
                        <span class="placeholder placeholder-line h5 me-auto rounded-1" style="--placeholder-width: 50%"></span>
                        <button type="button"
                                class="btn-close"
                                title="{{ __('Close') }}"
                                data-bs-dismiss="modal"
                                aria-label="{{ __('Close') }}"></button>
                    </div>

                    @foreach ([
                        [58.3333, 33.3333, 33.3333, 50, 66.6667, 58.3333, 33.3333, 33.3333, 50, 66.6667, 25, 58.3333],
                        [25, 58.3333, 58.3333, 33.3333, 33.3333, 50, 66.6667, 33.3333],
                    ] as $widths)
                        <p @class(['placeholder-glow', 'mb-0' => $loop->last])>
                            @foreach ($widths as $width)
                                <span class="placeholder placeholder-line rounded-1" style="--placeholder-width: {{ $width }}%"></span>
                            @endforeach
                        </p>
                    @endforeach
                </div>
                <div class="modal-header align-items-baseline gap-3">
                    <h4 class="modal-title text-body-emphasis fw-light text-balance text-break"
                        id="screen-modal-title-{{$key}}"
                        data-modal-target="title">{{$title}}</h4>
                    <button type="button"
                            class="btn-close"
                            title="{{ __('Close') }}"
                            data-bs-dismiss="modal"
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
                        <button type="button" class="btn btn-link" data-bs-dismiss="modal">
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
