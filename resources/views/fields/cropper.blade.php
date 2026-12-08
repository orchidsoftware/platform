<div data-controller="cropper"
     data-cropper-value="{{ $attributes['value'] }}"
     data-cropper-storage="{{ $storage ?? config('orchid.attachment.disk', 'public') }}"
     data-cropper-width="{{ $width }}"
     data-cropper-height="{{ $height }}"
     data-cropper-min-width="{{ $minWidth }}"
     data-cropper-min-height="{{ $minHeight }}"
     data-cropper-max-width="{{ $maxWidth }}"
     data-cropper-max-height="{{ $maxHeight }}"
     data-cropper-target="{{ $target }}"
     data-cropper-url="{{ $url }}"
     data-cropper-accepted-files="{{ $acceptedFiles }}"
     data-cropper-max-file-size="{{ $maxFileSize }}"
     data-cropper-groups="{{ $attributes['groups'] }}"
     data-cropper-path="{{ $attributes['path'] ?? '' }}"
     data-cropper-keep-original-type-value="{{ $keepOriginalType }}"
     data-cropper-max-size-message-value="{{ __($maxSizeValidateMessage) }}"
     data-cropper-image-smoothing-enabled="{{ $imageSmoothingEnabled }}"
     data-cropper-image-smoothing-quality="{{ $imageSmoothingQuality }}"
     data-cropper-fill-color="{{ $fillColor }}"
>
    <div class="image-upload">

        <div class="fields-cropper-container">
            <img src="#" class="cropper-preview image-upload-preview" alt="" style="--cropper-width: {{ $width }}; --cropper-height: {{ $height }};">
        </div>

        <span class="image-upload-label">{{ __('Upload image from your computer:') }}</span>

        <div class="btn-group">
            <label class="btn btn-default image-upload-browse">
                <x-orchid-icon path="bs.cloud-arrow-up" class="image-upload-icon"/>

                {{ __('Browse') }}
                <input type="file"
                       accept="{{ $acceptedFiles }}"
                       data-cropper-target="upload"
                       data-action="change->cropper#upload click->cropper#openModal"
                       hidden>
            </label>

            <button type="button" class="btn btn-outline-danger cropper-remove"
                    data-action="cropper#clear">{{ __('Remove') }}</button>
        </div>

        <input type="file"
               accept="{{ $acceptedFiles }}"
               hidden>
    </div>

    <input class="cropper-path" hidden
           type="text"
           data-cropper-target="source"
        {{ $attributes }}
    >

    <dialog class="modal" id="cropper-dialog-{{$id}}"
            closedby="{{ $staticBackdrop ? 'closerequest' : 'any' }}"
            aria-label="{{ __('Crop') }}">
        <div class="modal-dialog modal-fullscreen-md-down modal-lg">
            <div class="modal-content-wrapper">
                <div class="modal-content">
                    <div class="cropper-canvas">
                        <img class="upload-panel">
                    </div>

                    <div class="modal-footer">

                        <button type="button"
                                class="btn btn-link"
                                commandfor="cropper-dialog-{{$id}}" command="close">
                            {{ __('Close') }}
                        </button>

                        <button type="button"
                                class="btn btn-default"
                                data-action="cropper#crop">
                            {{ __('Crop') }}
                        </button>

                    </div>
                </div>

            </div>
        </div>
    </dialog>
</div>
