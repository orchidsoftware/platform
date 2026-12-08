@extends('orchid::dashboard')

@section('title', '404')
@section('description', __("You requested a page that doesn't exist."))

@section('content')

    <div class="content-frame error-content">
            <h1 class="h2 error-title">
                {{ __("Sorry, we don't have anything to show you on this page") }}
            </h1>


            <p>{{ __("This could be because:") }}</p>
            <ul>
                <li>{{ __("The item you're looking for has been deleted") }}</li>
                <li>{{ __("You don't have access to it") }}</li>
                <li>{{ __("You clicked a broken link") }}</li>
            </ul>

            <p class="error-description">{{ __("If you think you should have access to this page, ask the person who manages the project (or the account) to add you to it.") }}</p>
    </div>

@endsection
