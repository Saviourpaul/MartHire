@props(['open' => false, 'summary', 'summaryIcon' => true])

@php
    $id = $id ?? 'disclosure-' . uniqid();
@endphp

<div {{ $attributes->class('nw-disclosure') }} x-data="{ open: @js($open) }" x-init="open = @js($open)">
    <button
        type="button"
        class="nw-disclosure__summary"
        @click="open = !open"
        :aria-expanded="open"
        aria-controls="{{ $id }}-content"
        id="{{ $id }}-trigger"
    >
        {!! $summary !!}

        @if ($summaryIcon)
            <svg
                class="nw-disclosure__icon"
                :class="{ 'is-rotated': open }"
                xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 24 24"
                width="18"
                height="18"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
                focusable="false"
            >
                <path d="m6 9 6 6 6-6"></path>
            </svg>
        @endif
    </button>

    <div
        id="{{ $id }}-content"
        class="nw-disclosure__content"
        x-show="open"
        x-collapse
        x-cloak
        role="region"
        aria-labelledby="{{ $id }}-trigger"
    >
        {{ $slot }}
    </div>
</div>