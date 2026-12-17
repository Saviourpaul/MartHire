@props([
    'title',
    'homeUrl',
    'homeLabel',
    'progressLabel' => null,
    'stepNumber' => 1,
    'stepCount' => 1,
    'progressName' => __('Setup progress'),
])

{{-- Standalone page frame shared by applicant and organization onboarding. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="application-name" content="Marthire">
    <meta name="theme-color" content="#f7f8fd">
    <link rel="icon" type="image" href="{{ asset('asset/images/favicon.ico') }}">
    <title>{{ $title }} | Marthire</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'], 'asset/marthire/build')
</head>

<body class="nw-ob-page">
    <a class="nw-skip-link" href="#main-content">{{ __('Skip to setup') }}</a>

    <header class="nw-ob-header">
        <a class="nw-ob-header__brand" href="{{ $homeUrl }}" aria-label="{{ $homeLabel }}">
            <x-application-logo />
        </a>

        @if ($stepCount > 0)
            <div class="nw-ob-progress" data-onboarding-progress role="progressbar"
                aria-label="{{ $progressName }}" aria-valuemin="1" aria-valuemax="{{ $stepCount }}"
                aria-valuenow="{{ $stepNumber }}" @if ($progressLabel) aria-valuetext="{{ $progressLabel }}" @endif>
                <ol class="nw-ob-progress__segments" aria-hidden="true" data-onboarding-progress-segments>
                    @for ($segment = 1; $segment <= $stepCount; $segment++)
                        <li @class(['is-complete' => $segment < $stepNumber, 'is-current' => $segment === $stepNumber])></li>
                    @endfor
                </ol>
                @if ($progressLabel)
                    <span class="nw-ob-progress__label" data-onboarding-progress-label>{{ $progressLabel }}</span>
                @endif
            </div>
        @endif

        <form method="POST" action="{{ route('logout') }}" class="nw-ob-header__signout">
            @csrf
            <button type="submit" class="nw-ob-link">{{ __('Sign out') }}</button>
        </form>
    </header>

    <main id="main-content" class="nw-ob-main">
        {{ $slot }}
    </main>

    <x-toast-notifications />
</body>

</html>
