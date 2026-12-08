<div data-controller="attach"
     class="attach"
     data-attach-name-value="{{ $name }}"
     data-attach-size-value="{{ $maxSize }}"
     data-attach-count-value="{{ $maxCount }}"
     data-attach-loading-value="0"
     data-attach-attachment-value='@json($value ?? [])'

     data-attach-storage-value="{{ $storage ?? 'public' }}"
     data-attach-path-value="{{ $path }}"
     data-attach-group-value="{{ $group }}"

     data-attach-upload-url-value="{{ $uploadUrl ?? route('orchid.files.upload') }}"
     data-attach-sort-url-value="{{ $sortUrl ?? route('orchid.files.sort') }}"

     data-attach-error-size-value="{{ $errorMaxSizeMessage }}"
     data-attach-error-type-value="{{ $errorTypeMessage }}"

     data-action="
         drop->attach#dropFiles:prevent
         dragenter->attach#preventDefaults
         dragover->attach#preventDefaults
         dragleave->attach#preventDefaults
     "
>
    <div data-attach-target="preview" class="attach-grid">
        <div class="attach-file-uploader" data-attach-target="container">
            <label for="{{$id}}" class="attach-image-placeholder">
                <input class="visually-hidden"
                       type="file"
                       data-attach-target="files"
                       data-action="change->attach#selectFiles"
                       disabled
                    {{ $attributes }}
                >

                <span class="attach-prompt">
                <span class="attach-prompt-content">
                        <x-orchid-icon path="bs.cloud-arrow-up" class="h3"/>
                        <small>{{ __($placeholder) }}</small>
                </span>

                <span class="spinner-border" role="status">
                    <span class="visually-hidden">{{ __('Loading…') }}</span>
                </span>
            </span>
            </label>
            <input type="hidden" name="{{ $name }}" data-attach-target="nullable" value="0" @if($form ?? null) form="{{ $form }}" @endif>
        </div>
    </div>


    <template data-attach-target="template">
        <div class="attach-tile">
            <input type="hidden" name="{name}" value="{id}" @if($form ?? null) form="{{ $form }}" @endif>


            <img class="attach-image" src="{url}" title="{original_name}"/>

            <button class="btn-close attach-remove"
                    type="button" data-action="click->attach#remove" data-index="{id}"></button>
        </div>
    </template>

</div>

