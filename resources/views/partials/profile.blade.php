<div class="profile-container">

    <a href="{{ route(config('orchid.profile', 'orchid.profile')) }}" class="profile-link">
        @if($image = Auth::user()->presenter()->image())
            <img src="{{$image}}"  alt="{{ Auth::user()->presenter()->title()}}" class="thumbnail-sm avatar b" type="image/*">
        @endif

        <small class="profile-label">
            <span class="profile-name">{{Auth::user()->presenter()->title()}}</span>
            <span class="profile-description">{{Auth::user()->presenter()->subTitle()}}</span>
        </small>
    </a>

    <x-orchid-notification/>

</div>
