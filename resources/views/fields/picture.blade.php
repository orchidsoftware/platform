<div data-controller="picture"
     data-picture-value="{{ $attributes['value'] }}"
     data-picture-storage="{{ $storage ?? config('orchid.attachment.disk', 'public') }}"
     data-picture-target="{{ $target }}"
     data-picture-url="{{ $url }}"
     data-picture-max-file-size="{{ $maxFileSize }}"
     data-picture-accepted-files="{{ $acceptedFiles }}"
     data-picture-groups="{{$attributes['groups'] ?? ''}}"
     data-picture-path="{{ $attributes['path'] ?? '' }}"
>
    <div class="image-upload">

        <div class="fields-picture-container">
            <img src="#" class="picture-preview image-upload-preview" alt="">
        </div>

        <span class="image-upload-label">{{ __('Upload image from your computer:') }}</span>

        <div class="btn-group">
            <label class="btn btn-default image-upload-browse">
                <x-orchid-icon path="bs.cloud-arrow-up" class="image-upload-icon"/>

                {{ __('Browse') }}
                <input type="file"
                       accept="{{ $acceptedFiles }}"
                       data-picture-target="upload"
                       data-action="change->picture#upload"
                       class="picture-input" hidden>
            </label>

            <button type="button" class="btn btn-outline-danger picture-remove"
                    data-action="picture#clear">{{ __('Remove') }}</button>
        </div>

        <input type="file"
               accept="image/*"
               hidden>
    </div>

    <input class="picture-path" hidden
           type="text"
           data-picture-target="source"
           {{ $attributes }}
    >
</div>
