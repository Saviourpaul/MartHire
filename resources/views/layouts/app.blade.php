@php
    $shellUser = auth()->user();
    // The users table is moving from `name` to first/last name columns, so accept any of those spellings.
    $shellFirst = $shellUser->getAttribute('firstname') ?? ($shellUser->getAttribute('firstName') ?? '');
    $shellLast = $shellUser->getAttribute('lastname') ?? ($shellUser->getAttribute('lastName') ?? '');
    $shellName = trim($shellFirst . ' ' . $shellLast) ?: ($shellUser->getAttribute('name') ?: $shellUser->email);
    $shellInitial = mb_strtoupper(mb_substr($shellName, 0, 1));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @php
        $pageTitle = html_entity_decode(
            trim((string) ($title ?? 'Hiring starts with a connection')),
            ENT_QUOTES | ENT_HTML5,
            'UTF-8',
        );
        $pageDescription =
            $description ??
            config('app.name').' brings organizations and job seekers together. Discover a more connected way to approach hiring and your next opportunity.';
    @endphp
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $pageDescription }}">
    <meta name="color-scheme" content="light dark">
    <meta name="application-name" content="{{ config('app.name') }}">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $pageTitle }} | {{ config('app.name') }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('asset/images/favicon.ico') }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="icon" type="image" href="{{ asset('asset/images/favicon.ico') }}">
    <title>{{ $pageTitle }} | {{ config('app.name') }}</title>

    <script>
        (() => {
            let preference = 'system';
            try {
                const themeKey = 'marthire-theme';
                const legacyThemeKeys = ['MartHire-theme', 'nearbyworks-theme'];
                let savedPreference = window.localStorage.getItem(themeKey);
                if (!['system', 'light', 'dark'].includes(savedPreference)) {
                    for (const legacyThemeKey of legacyThemeKeys) {
                        const legacyPreference = window.localStorage.getItem(legacyThemeKey);
                        if (['system', 'light', 'dark'].includes(legacyPreference)) {
                            savedPreference = legacyPreference;
                            window.localStorage.setItem(themeKey, legacyPreference);
                            break;
                        }
                    }
                }
                legacyThemeKeys.forEach(key => window.localStorage.removeItem(key));
                if (['system', 'light', 'dark'].includes(savedPreference)) {
                    preference = savedPreference;
                }
            } catch (_) {}

            const systemIsDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.dataset.themePreference = preference;
            document.documentElement.dataset.theme = preference === 'system' ?
                (systemIsDark ? 'dark' : 'light') :
                preference;
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'], 'asset/marthire/build')
</head>

<body class="nw-app"
    data-workspace-role="{{ $shellUser->isAdmin() ? 'admin' : ($shellUser->isOrganization() ? 'organization' : ($shellUser->isApplicant() ? 'applicant' : '')) }}"
    data-organization-id="{{ $shellUser->isOrganization() ? (int) (request()->attributes->get('organization')?->id ?? 0) : '' }}"
    data-workspace-user-id="{{ $shellUser->isApplicant() ? (int) $shellUser->id : '' }}"
    data-notification-count-url="{{ route('notifications.unread-count') }}"
    data-notification-sound-url="{{ asset('asset/marthire/sounds/notification.mp3') }}"
    data-notification-sound-update-url="{{ route('settings.notifications.sound.update') }}"
    data-notification-sound-enabled="{{ $notificationSoundEnabled ? 'true' : 'false' }}"
    data-notification-sound-preference-configured="{{ $notificationSoundPreferenceConfigured ? 'true' : 'false' }}"
    x-data="{
        sidebar: false,
        mobile: window.matchMedia('(max-width: 1023px)').matches,
        init() {
            window.matchMedia('(max-width: 1023px)').addEventListener('change', (event) => {
                this.mobile = event.matches;
                if (!event.matches) this.sidebar = false;
            });
        },
    }" x-on:keydown.escape.window="sidebar = false"
    x-on:keydown.window="if ($event.key === '/' && ! ['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) { $event.preventDefault(); $refs.search?.focus(); }">
    <a class="nw-skip-link" href="#main-content">{{ __('Skip to content') }}</a>

    <aside id="app-sidebar" class="nw-sidebar" x-bind:class="{ 'is-open': sidebar }" x-bind:inert="mobile && !sidebar"
        aria-label="{{ __('Account navigation') }}">
        <div class="nw-sidebar__brand">
            <a class="nw-brand" href="{{ url('/') }}" aria-label="{{ __('Marthire home') }}"><x-application-logo
                    :on-dark="true" /></a>
            <button type="button" class="nw-sidebar__close" x-on:click="sidebar = false"
                aria-label="{{ __('Close menu') }}"><x-icon name="close" /></button>
        </div>

        @include('layouts.navigation')

        <div class="nw-sidebar__user">
            <span class="nw-avatar" aria-hidden="true">{{ $shellInitial }}</span>
            <div class="nw-sidebar__who">
                <strong>{{ $shellName }}</strong>
                <small>{{ $shellUser->email }}</small>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="nw-sidebar__logout" title="{{ __('Log out') }}"><x-icon
                        name="logout" /><span class="nw-sr-only">{{ __('Log out') }}</span></button>
            </form>
        </div>
    </aside>
    <div class="nw-app__scrim" x-show="sidebar" x-cloak x-on:click="sidebar = false"></div>

    <div class="nw-app__main">
        <header class="nw-topbar">
            <button type="button" class="nw-topbar__menu" aria-controls="app-sidebar"
                x-bind:aria-expanded="sidebar.toString()" x-on:click="sidebar = true">
                <x-icon name="menu" /><span class="nw-sr-only">{{ __('Open menu') }}</span>
            </button>

            {{-- Job search is for job seekers; organization and admin users
                 work inside their own workspace. --}}
            @unless (auth()->user()?->isOrganization() || auth()->user()?->isAdmin())
            <form class="nw-topbar__search" role="search" method="get" action="{{ route('workable-jobs.index') }}">
                <x-icon name="search" />
                <label class="nw-sr-only" for="app-search">{{ __('Search jobs') }}</label>
                <input id="app-search" x-ref="search" type="search" name="q"
                    placeholder="{{ __('Search jobs') }}" autocomplete="off">
                <kbd aria-hidden="true">/</kbd>
            </form>
            @endunless

            <div class="nw-topbar__actions">
                @unless (auth()->user()?->isOrganization() || auth()->user()?->isAdmin())
                    <a class="nw-button nw-button--primary nw-button--small nw-topbar__cta"
                        href="{{ route('workable-jobs.index') }}">{{ __('Find jobs') }} <x-icon
                            name="arrow-up-right" /></a>
                @endunless

                <button type="button" class="nw-icon-button" data-theme-toggle
                    title="{{ __('Switch light or dark') }}">
                    <x-icon name="moon" class="nw-icon--to-dark" />
                    <x-icon name="sun" class="nw-icon--to-light" />
                    <span class="nw-sr-only">{{ __('Switch between light and dark') }}</span>
                </button>

                <div class="nw-notification-menu" x-data="notificationMenu"
                    x-on:keydown.escape.window="closeAndFocus()" x-on:click.outside="close()">
                    <button type="button"
                        class="nw-icon-button nw-topbar__notification{{ request()->routeIs('notifications.*') ? ' is-active' : '' }}"
                        aria-label="{{ $unreadNotificationCount > 10 ? __('10+ unread notifications') : ($unreadNotificationCount > 0 ? trans_choice(':count unread notification|:count unread notifications', $unreadNotificationCount, ['count' => $unreadNotificationCount]) : __('Notifications')) }}"
                        aria-controls="header-notifications" x-bind:aria-expanded="open.toString()"
                        x-ref="notificationToggle" data-notification-link
                        data-notification-label="{{ __('Notifications') }}" x-on:click.stop="toggle()"
                        @if (request()->routeIs('notifications.*')) aria-current="page" @endif>
                        <x-icon name="bell" />
                        <span class="nw-notification-count" data-notification-count
                            data-notification-count-value="{{ $unreadNotificationCount }}"
                            aria-label="{{ $unreadNotificationCount > 10 ? __('10+ unread notifications') : trans_choice(':count unread notification|:count unread notifications', $unreadNotificationCount, ['count' => $unreadNotificationCount]) }}"
                            @if ($unreadNotificationCount < 1) hidden @endif>{{ $unreadNotificationCount > 10 ? '10+' : ($unreadNotificationCount ?: '') }}</span>
                    </button>
                    <div id="header-notifications" class="nw-notification-dropdown" x-show="open"
                        x-transition.opacity.duration.150ms x-cloak>
                        @include('notifications.dropdown-content')
                    </div>
                </div>

                <div class="nw-user-menu" x-data="{ open: false }" x-on:keydown.escape="open = false"
                    x-on:click.outside="open = false">
                    <button type="button" class="nw-user-menu__button" aria-haspopup="true"
                        x-bind:aria-expanded="open.toString()" x-on:click="open = ! open">
                        <span class="nw-avatar" aria-hidden="true">{{ $shellInitial }}</span>
                        <x-icon name="chevron-down" />
                        <span class="nw-sr-only">{{ __('Your account menu') }}</span>
                    </button>
                    <div class="nw-user-menu__panel" x-show="open" x-cloak>
                        <div class="nw-user-menu__who">
                            <strong>{{ $shellName }}</strong><small>{{ $shellUser->email }}</small></div>
                        <a href="{{ route('dashboard') }}"><x-icon name="grid" /> {{ __('Dashboard') }}</a>
                        <a href="{{ route('profile.edit') }}"><x-icon name="user" /> {{ __('Profile') }}</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"><x-icon name="logout" /> {{ __('Log out') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main id="main-content" class="nw-app__content">
            @isset($header)
                <header class="nw-page-heading nw-page-heading--app">
                    <div>{{ $header }}</div>
                    @isset($actions)
                        <div class="nw-page-heading__actions">{{ $actions }}</div>
                    @endisset
                </header>
            @endisset

            {{ $slot }}
        </main>
    </div>
    <x-toast-notifications />
</body>

</html>
