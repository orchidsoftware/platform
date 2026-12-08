<div class="layout-panel">
    <div class="layout-card">

            @empty(!$image)
                <div class="layout-card-image">
                    <div class="layout-card-media">
                        <img src="{{ $image }}">
                    </div>
                </div>
            @endempty

            <div class="layout-card-content">
                <div class="card-body layout-card-body">
                    <div class="layout-card-heading">
                        <div>
                            <h5 class="card-title">
                                @empty(!$color)<i class="text-{{ $color }}">●</i>@endempty
                                {{ $title ?? '' }}
                            </h5>
                        </div>

                        @if(count($commandBar) > 0)
                            <div class="layout-card-actions">
                                <div class="btn-group command-bar">
                                    <button class="btn btn-link btn-sm dropdown-toggle dropdown-item layout-card-toggle" type="button"
                                            data-bs-toggle="dropdown"
                                            aria-haspopup="true" aria-expanded="false">
                                        <x-orchid-icon path="options-vertical"/>

                                    </button>
                                    <div class="dropdown-menu dropdown-menu-end dropdown-menu-arrow layout-card-menu"
                                         data-dropdown-actions>
                                        @foreach ($commandBar as $command)
                                            {!! $command !!}
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                    <div class="card-text layout-wrapper layout-card-description">
                        {!! $description ?? '' !!}
                    </div>
                </div>
            </div>
    </div>
</div>
