<div class="layout-panel">
    <div class="layout-card">

            @empty(!$image)
                <div class="layout-card-image">
                    <div class="h-100" style="display: contents">
                        <img src="{{ $image }}" class="img-fluid img-card">
                    </div>
                </div>
            @endempty

            <div class="layout-card-content">
                <div class="card-body h-full p-4">
                    <div class="layout-card-heading">
                        <div>
                            <h5 class="card-title">
                                @empty(!$color)<i class="text-{{ $color }}">●</i>@endempty
                                {{ $title ?? '' }}
                            </h5>
                        </div>

                        @if(count($commandBar) > 0)
                            <div class="ms-auto text-end">
                                <div class="btn-group command-bar">
                                    <button class="btn btn-link btn-sm dropdown-toggle dropdown-item p-2" type="button"
                                            data-bs-toggle="dropdown"
                                            aria-haspopup="true" aria-expanded="false">
                                        <x-orchid-icon path="options-vertical"/>

                                    </button>
                                    <div class="dropdown-menu dropdown-menu-end dropdown-menu-arrow bg-white"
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
