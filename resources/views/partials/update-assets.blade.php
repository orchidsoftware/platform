@if(!Orchid::assetsAreCurrent())
    <div class="alert alert-warning asset-alert" data-turbo-temporary>
        <div class="asset-alert-heading">
            <x-orchid-icon path="bs.exclamation-triangle" width="2em" height="2em" class="asset-alert-icon"/>
            <h4>{{ __("Complete the update.") }}</h4>
        </div>

        <p>{{ __("The published Orchid assets are not up-to-date with the installed version. To update, run:") }}</p>
        <code>php artisan orchid:publish</code>
    </div>
@endif
