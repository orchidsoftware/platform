@extends('orchid::auth')
@section('title', $isLockUser ? __('Welcome back') : __('Sign in to your account'))

@section('content')
    <h1 id="auth-heading" class="h4 auth-heading">
        {{ $isLockUser ? __('Welcome back') : __('Sign in to your account') }}
    </h1>

    <form class="auth-form"
          aria-labelledby="auth-heading"
          method="POST"
          data-controller="form"
          data-form-need-prevents-form-abandonment-value="false"
          data-action="form#submit"
          action="{{ route('orchid.login.auth') }}">
        @csrf

        @includeWhen($isLockUser, 'orchid::auth.lockme')
        @includeWhen(!$isLockUser, 'orchid::auth.signin')
    </form>
@endsection
