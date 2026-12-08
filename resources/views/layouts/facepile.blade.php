<div class="avatar-group">
    @foreach($users as $user)
        <a href="{{ $user->url() }}" class="avatar thumbnail-xs"
           data-controller="tooltip"
           data-toggle="tooltip"
           data-placement="top"
           title="{{ $user->title() }}">
            <img src="{{ $user->image() }}"
                 class="avatar-group-image"
                 alt="{{ $user->title() }}">
        </a>
    @endforeach
</div>

