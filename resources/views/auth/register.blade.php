<x-guest-layout>
    <x-slot name="title">{{ __('Create an account') }}</x-slot>

    <header class="nw-auth-heading">
        <h1 id="auth-heading">{{ __('Your possibilities start here.') }}</h1>
        <p>{{ __('Create your applicant account to explore opportunities and manage your applications.') }}</p>
    </header>

    <form method="POST" action="{{ route('register') }}" class="nw-form-stack">
        @csrf
        <x-input-error :messages="$errors->get('throttle')" />

        <div class="nw-form-row nw-form-row--fields">
            <div>
                <x-input-label for="first_name" :value="__('First name')" />
                <x-text-input id="first_name" type="text" name="first_name" :value="old('first_name')" required autofocus autocomplete="given-name" />
                <x-input-error id="first_name-error" :messages="$errors->get('first_name')" />
            </div>
            <div>
                <x-input-label for="last_name" :value="__('Last name')" />
                <x-text-input id="last_name" type="text" name="last_name" :value="old('last_name')" required autocomplete="family-name" />
                <x-input-error id="last_name-error" :messages="$errors->get('last_name')" />
            </div>
        </div>

        <div>
            <x-input-label for="email" :value="__('Email address')" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>

        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" type="password" name="password" required autocomplete="new-password" />
            <x-input-error id="password-error" :messages="$errors->get('password')" />
        </div>

        <div>
            <x-input-label for="password_confirmation" :value="__('Confirm password')" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error id="password_confirmation-error" :messages="$errors->get('password_confirmation')" />
        </div>

        <p class="nw-form-hint">
            {{ __('By creating an account, you agree to our') }}
            <a href="{{ route('terms-of-service') }}">{{ __('Terms of Service') }}</a>
            {{ __('and acknowledge our') }}
            <a href="{{ route('privacy-policy') }}">{{ __('Privacy Policy') }}</a>.
        </p>

        <x-primary-button>{{ __('Create account') }} </x-primary-button>
    </form>

   <br> 
   
    <div class="nw-auth-google-options">
        <a href="{{ route('auth.google') }}" class="nw-button nw-button--outline nw-button--block" data-google-signup>
            <img src="{{ asset('asset/images/google.svg') }}" width="20" height="20" alt="" aria-hidden="true">
            <span>{{ __('Continue with Google') }}</span>
        </a>
    </div>

    <p class="nw-form-footer">
        {{ __('Already have an account?') }}
        <a class="nw-link" href="{{ route('login') }}">{{ __('Log in') }}</a>
    </p>

   
</x-guest-layout>
