@props([
    'id',
    'eyebrow' => null,
    'heading',
    'lead' => null,
    'icon' => 'spark',
    'panelTitle',
    'panelText',
])

{{-- One onboarding step: the form column plus the explanatory side panel. --}}
<div {{ $attributes->class('nw-ob-step') }}>
    <section class="nw-ob-step__main" aria-labelledby="{{ $id }}-title">
        @if ($eyebrow)
            <p class="nw-ob-step__eyebrow">{{ $eyebrow }}</p>
        @endif
        <h1 id="{{ $id }}-title" class="nw-ob-step__title" tabindex="-1" data-onboarding-heading>{{ $heading }}</h1>
        @if ($lead)
            <p class="nw-ob-step__lead">{{ $lead }}</p>
        @endif

        <div class="nw-ob-feedback" data-onboarding-feedback role="alert" tabindex="-1" hidden>
            <strong data-onboarding-feedback-title></strong>
            <ul data-onboarding-feedback-list></ul>
        </div>
        <p class="nw-sr-only" data-onboarding-pending role="status" aria-live="polite"></p>

        {{ $slot }}
    </section>

    <aside class="nw-ob-panel" aria-label="{{ __('About this step') }}">
        <div class="nw-ob-panel__body">
            <span class="nw-ob-panel__tile" aria-hidden="true"><x-icon :name="$icon" /></span>
            <h2 class="nw-ob-panel__title">{{ $panelTitle }}</h2>
            <p class="nw-ob-panel__text">{{ $panelText }}</p>
            {{ $panel ?? '' }}
        </div>
    </aside>
</div>
