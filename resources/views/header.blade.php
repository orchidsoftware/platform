@push('head')
    <meta name="robots" content="noindex"/>
    <meta name="google" content="notranslate">
    <link
          href="{{ asset('/vendor/orchid/favicon.svg') }}"
          sizes="any"
          type="image/svg+xml"
          id="favicon"
          rel="icon"
    >

    <!-- For Safari on iOS -->
    <meta name="theme-color" content="#21252a">
@endpush

<div class="h2 brand-title">
    @auth
        <x-orchid-icon path="bs.house" class="brand-home-icon"/>
    @endauth

    <p class="brand-name {{ auth()->check() ? 'brand-name-wide' : '' }}">
        {{ config('app.name') }}
    </p>
</div>
