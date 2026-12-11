<x-app-layout>
    <x-slot name="title">{{ $user->isApplicant() ? __('Profile') : __('Profile & settings') }}</x-slot>

    <x-slot name="header">
        <h1>{{ $user->isApplicant() ? __('Profile') : __('Profile & settings') }}</h1>
    </x-slot>

    @if ($user->isApplicant())
        <main class="nw-applicant-profile-main">
            @include('profile.partials.applicant-profile-sections')
            <section id="password" class="nw-panel nw-profile-card">
                @include('profile.partials.update-password-form')
            </section>
            <section id="delete-account" class="nw-panel nw-panel--danger nw-profile-card">
                @include('profile.partials.delete-user-form')
            </section>
c            <p class="nw-form-hint">{{ __('Need a hand?') }} <a class="nw-link" href="{{ url('/ContactUs') }}">{{ __('Get in touch') }}</a></p>
        </main>
    @else
        <div class="nw-account-grid" x-data="{
            sidebarOpen: false,
            mobile: window.matchMedia('(max-width: 1023px)').matches,
            init() {
                window.matchMedia('(max-width: 1023px)').addEventListener('change', (event) => {
                    this.mobile = event.matches;
                    if (!event.matches) this.sidebarOpen = false;
                });
            },
        }" x-on:keydown.escape.window="sidebarOpen = false">
            <aside class="nw-account-sidebar" :class="{ 'is-open': sidebarOpen }" :inert="mobile && !sidebarOpen" aria-label="{{ __('Settings sections') }}">
                <div class="nw-account-sidebar__header" x-show="mobile" x-cloak>
                    <span class="nw-eyebrow">{{ __('On this page') }}</span>
                    <button type="button" class="nw-account-sidebar__close" @click="sidebarOpen = false" aria-label="{{ __('Close settings') }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" class="nw-icon">
                            <path d="m6 6 12 12M6 18 18 6"></path>
                        </svg>
                    </button>
                </div>
                <nav class="nw-settings-nav">
                    <a href="#profile-information" @click="mobile && (sidebarOpen = false)">{{ __('Personal details') }}</a>
                    <a href="#password" @click="mobile && (sidebarOpen = false)">{{ __('Password') }}</a>
                    <a href="#delete-account" @click="mobile && (sidebarOpen = false)">{{ __('Delete account') }}</a>
                </nav>
                <p class="nw-form-hint">{{ __('Need a hand?') }} <a class="nw-link" href="{{ url('/ContactUs') }}">{{ __('Get in touch') }}</a></p>
            </aside>

            <button type="button" class="nw-account-sidebar__toggle" @click="sidebarOpen = !sidebarOpen" x-show="mobile" x-cloak aria-label="{{ __('Open settings') }}" aria-expanded="false" :aria-expanded="sidebarOpen.toString()">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" class="nw-icon">
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <line x1="3" y1="12" x2="21" y2="12"></line>
                    <line x1="3" y1="18" x2="21" y2="18"></line>
                </svg>
                <span>{{ __('Settings') }}</span>
            </button>

            <div class="nw-settings-panels">
                <div id="profile-information" class="nw-panel">
                    @include('profile.partials.update-profile-information-form')
                </div>
                <div id="password" class="nw-panel">
                    @include('profile.partials.update-password-form')
                </div>
                <div id="delete-account" class="nw-panel nw-panel--danger">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    @endif
</x-app-layout>
