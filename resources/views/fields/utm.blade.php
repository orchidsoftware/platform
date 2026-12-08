<div data-controller="utm">
    <div class="input-group utm-input">
        <input {{ $attributes }} data-utm-target="url">
        <div class="input-group-append">
            <button type="button" class="btn btn-default" commandfor="utm-{{$id}}" command="show-modal">{{__('Generate UTM')}}</button>
        </div>
    </div>

    <dialog class="modal fade" id="utm-{{$id}}" closedby="any" aria-labelledby="utm-title-{{$id}}">
        <div class="modal-dialog modal-fullscreen-md-down modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title"
                        id="utm-title-{{$id}}">{{__('UTM Generator')}}</h4>
                    <button type="button" class="btn-close" commandfor="utm-{{$id}}" command="close"
                            aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body utm-dialog-body">
                    <div class="utm-fields">

                        <div>
                            <div>
                                <label>{{__('Campaign Source')}} - <span class="font-weight-bold">utm_source</span></label>
                                <input type="text" data-utm-target="source" placeholder="google"
                                       class="form-control">
                                <small
                                    class="form-text utm-help">{{__('Original referrer: (e.g. google, newsletter)')}}</small>
                            </div>

                            <div>
                                <label>{{__('Campaign medium')}} - <span class="font-weight-bold">utm_medium</span></label>
                                <input type="text" data-utm-target="medium" placeholder="cpc"
                                       class="form-control">
                                <small class="form-text utm-help">{{__('Marketing medium: (e.g. cpc, ppc, banner, email)')}}</small>
                            </div>

                            <div>
                                <label>{{__('Campaign name')}} - <span class="font-weight-bold">utm_campaign</span></label>
                                <input type="text" data-utm-target="campaign" pattern="[a-zA-Z0-9]+"
                                       placeholder="sleeping_beds"
                                       class="form-control">
                                <small class="form-text utm-help">{{__('Product, promo code, or slogan (e.g. spring_sale)')}}</small>
                            </div>
                        </div>

                        <div>
                            <div>
                                <label>{{__('Campaign term')}} - <span class="font-weight-bold">utm_term</span></label>
                                <input type="text" data-utm-target="term" placeholder="Golf ball"
                                       class="form-control">
                                <small class="form-text utm-help">{{__('Paid keywords: (e.g. running+shoes)')}}</small>
                            </div>

                            <div>
                                <label>{{__('Campaign content')}} - <span
                                            class="font-weight-bold">utm_content</span></label>
                                <input type="text" data-utm-target="content" placeholder="cpc"
                                       class="form-control">
                                <small class="form-text utm-help">{{__('Ad-specific content used to differentiate ads')}}
                                </small>
                            </div>
                        </div>

                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" commandfor="utm-{{$id}}" command="close">{{__('Close')}}</button>
                    <button type="button" data-action="utm#generate" commandfor="utm-{{$id}}" command="close"
                            class="btn btn-default">{{__('Generate URL')}}</button>
                </div>
            </div>
        </div>
    </dialog>
</div>
