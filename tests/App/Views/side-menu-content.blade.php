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
    <h2 class="h4" style="margin-block-end: 1rem" id="side-menu-demo-heading">{{ $page['title'] }}</h2>
    <p class="text-muted" style="margin-block-end: var(--inset)">
        {{ $page['description'] }}
    </p>

    <div class="test-side-menu-tiles">
        @foreach (['Projects', 'Members', 'Updates'] as $label)
            <div>
                <div style="border: 1px solid var(--rule); border-radius: var(--radius); padding: 1rem; block-size: 100%">
                    <div class="small text-muted">{{ $label }}</div>
                    <strong class="fs-4">{{ $loop->iteration * 8 }}</strong>
                </div>
            </div>
        @endforeach
    </div>

    <div style="min-height: 32rem"></div>
</section>
