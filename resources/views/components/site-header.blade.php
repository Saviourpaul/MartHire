@props(['account' => false])

<header class="nw-header{{ $account ? ' nw-header--account' : '' }}" x-data="{ open: false }" x-on:keydown.escape.window="if (open) { open = false; $refs.navigationToggle.focus(); }">
    <div class="nw-container nw-header__inner">
        <a class="nw-brand" href="{{ url('/') }}" aria-label="{{ __('Marthire home') }}">
            <x-application-logo />
        </a>

        <nav class="nw-desktop-nav" aria-label="{{ __('Main navigation') }}">
            <a href="{{ route('workable-jobs.index') }}" @if (request()->routeIs('workable-jobs.*')) aria-current="page" @endif>{{ __('Browse jobs') }}</a>
            <a href="{{ route('services') }}" @if (request()->routeIs('services')) aria-current="page" @endif>{{ __('Services') }}</a>
            <a href="{{ route('how-it-works') }}" @if (request()->routeIs('how-it-works')) aria-current="page" @endif>{{ __('How it works') }}</a>
            <a href="{{ url('/') }}#for-organizations">{{ __('For organizations') }}</a>
            <a href="{{ route('organization-demo.create') }}" @if (request()->routeIs('organization-demo.*')) aria-current="page" @endif>{{ __('Request a demo') }}</a>
            <a href="{{ url('/') }}#for-job-seekers">{{ __('For job seekers') }}</a>
            <a href="{{ url('/About') }}" @if (request()->is('About')) aria-current="page" @endif>{{ __('About') }}</a>
            <a href="{{ url('/ContactUs') }}" @if (request()->is('ContactUs')) aria-current="page" @endif>{{ __('Contact') }}</a>
        </nav>

        <div class="nw-header__actions">
            @auth
                <a class="nw-button nw-button--primary nw-button--small" href="{{ route('dashboard') }}">
                    {{ __('Your workspace') }} <x-icon name="arrow-up-right" />
                </a>
            @else
                <a class="nw-button nw-button--primary nw-button--small nw-header__cta" href="{{ route('organization-demo.create') }}">
                    {{ __('Request Demo') }} <x-icon name="arrow-up-right" />
                </a>
                <a class="nw-button nw-button--secondary nw-button--small" href="{{ route('login') }}">
                    {{ __('Log in') }}
                </a>
            @endauth
        </div>


        <button x-ref="navigationToggle" class="nw-menu-toggle" type="button" x-on:click="open = ! open" aria-controls="site-mobile-navigation" aria-expanded="false" x-bind:aria-expanded="open.toString()" aria-label="{{ __('Open navigation') }}" x-bind:aria-label="open ? '{{ __('Close navigation') }}' : '{{ __('Open navigation') }}'">
            <span x-show="! open"><x-icon name="menu" /></span>
            <span x-show="open" x-cloak><x-icon name="close" /></span>
        </button>
    </div>

    <nav id="site-mobile-navigation" class="nw-mobile-nav" aria-label="{{ __('Mobile navigation') }}" x-show="open" x-cloak x-on:click="if ($event.target.closest('a')) open = false">
        <div class="nw-container">
            <a href="{{ route('workable-jobs.index') }}">{{ __('Browse jobs') }}</a>
            <a href="{{ route('services') }}" @if (request()->routeIs('services')) aria-current="page" @endif>{{ __('Services') }}</a>
            <a href="{{ route('how-it-works') }}" @if (request()->routeIs('how-it-works')) aria-current="page" @endif>{{ __('How it works') }}</a>
            <a href="{{ url('/') }}#for-organizations">{{ __('For organizations') }}</a>
            <a href="{{ route('organization-demo.create') }}">{{ __('Request a demo') }}</a>
            <a href="{{ url('/') }}#for-job-seekers">{{ __('For job seekers') }}</a>
            <a href="{{ url('/About') }}">{{ __('About') }}</a>
            <a href="{{ url('/ContactUs') }}">{{ __('Contact') }}</a>
            @auth
                <a class="nw-button nw-button--primary" href="{{ route('dashboard') }}">{{ __('Your workspace') }} <x-icon name="arrow-up-right" /></a>
            @else
                <a href="{{ route('login') }}">{{ __('Log in') }}</a>
                <a class="nw-button nw-button--primary" href="{{ route('organization-demo.create') }}">Request Demo<x-icon name="arrow-up-right" /></a>
            @endauth
        </div>
    </nav>
</header>
