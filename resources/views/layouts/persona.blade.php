<a href="{{ $url }}" class="persona">
    @empty(!$image)
    <span class="thumbnail-sm avatar persona-image">
      <img src="{{ $image }}">
    </span>
    @endempty
    <div>
        <p>{{ $title }}</p>
        <small>{{ $subTitle }}</small>
    </div>
</a>
