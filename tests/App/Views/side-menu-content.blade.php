<style>
    .test-side-menu-tiles {
        display: grid;
        gap: calc(4 * var(--step));

        @media (width >= 576px) {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }
</style>

<section class="layout" aria-labelledby="side-menu-demo-heading">
    <h2 class="h4 mb-3" id="side-menu-demo-heading">{{ $page['title'] }}</h2>
    <p class="text-muted mb-4">
        {{ $page['description'] }}
    </p>

    <div class="test-side-menu-tiles">
        @foreach (['Projects', 'Members', 'Updates'] as $label)
            <div>
                <div class="border rounded p-3 h-100">
                    <div class="small text-muted">{{ $label }}</div>
                    <strong class="fs-4">{{ $loop->iteration * 8 }}</strong>
                </div>
            </div>
        @endforeach
    </div>

    <div style="min-height: 32rem"></div>
</section>
