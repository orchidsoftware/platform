<div class="auth-account">
    <div class="thumbnail-md avatar">
        <img src="{{ $lockUser->presenter()->image() }}"
             alt="{{ $lockUser->presenter()->title() }}"
        >
    </div>
    <div class="auth-account-label">
        <span class="auth-account-name">
            {{ $lockUser->presenter()->title() }}
        </span>
        <span class="auth-account-description">
            {{ $lockUser->presenter()->subTitle() }}
        </span>
    </div>
    <input type="hidden" name="email" required value="{{ $lockUser->email }}">
</div>

<div>
    <input type="hidden" name="remember" value="true">

    {!!
        \Orchid\Screen\Fields\Password::make('password')
            ->required()
            ->autocomplete('current-password')
            ->autofocus()
            ->placeholder(__('Enter your password'))
    !!}

    @error('email')
        <span class="invalid-feedback auth-feedback">
            {{ $errors->first('email') }}
        </span>
    @enderror
</div>

<div class="auth-account-actions">
    <button id="button-login" type="submit" class="btn btn-dark btn-block">
        <x-orchid-icon path="bs.box-arrow-in-right"
                       width="1.25em"
                       height="1.25em"
                       class="auth-action-icon"/>
        {{ __('Login') }}
    </button>

    <a href="{{ route('orchid.login.lock') }}"
       class="btn btn-link auth-account-switch"
       data-turbo-prefetch="false"
    >
        {{ __('Use another account') }}
    </a>
</div>
