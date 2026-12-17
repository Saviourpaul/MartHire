{{--
    Back / Skip / primary row for applicant steps.
    $form: id of the form the primary button submits; omit to render $primaryUrl as a link.
--}}
<div class="nw-ob-actions">
    @if ($previousUrl)
        <a class="nw-ob-link" href="{{ $previousUrl }}"><x-icon name="arrow-left" /> {{ __('Back') }}</a>
    @endif
    <div class="nw-ob-actions__end">
        @if ($skippable ?? true)
            <a class="nw-ob-button nw-ob-button--quiet" href="{{ $nextUrl }}">{{ $skipLabel ?? __('Skip for now') }}</a>
        @endif
        @if (isset($form))
            <button type="submit" form="{{ $form }}" class="nw-ob-button" data-onboarding-primary>
                {{ $primaryLabel ?? __('Save and continue') }} <x-icon name="arrow-right" />
            </button>
        @else
            <a class="nw-ob-button" href="{{ $primaryUrl ?? $nextUrl }}" data-onboarding-primary>
                {{ $primaryLabel ?? __('Continue') }} <x-icon name="arrow-right" />
            </a>
        @endif
    </div>
</div>
