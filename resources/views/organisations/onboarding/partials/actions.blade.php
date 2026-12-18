{{-- Back / Skip / Continue row for the skippable organization steps. --}}
<div class="nw-ob-actions">
    <form method="POST" action="{{ route('organisations.onboarding.back') }}">
        @csrf
        <button type="submit" class="nw-ob-link"><x-icon name="arrow-left" /> {{ __('Back') }}</button>
    </form>
    <div class="nw-ob-actions__end">
        <form method="POST" action="{{ route('organisations.onboarding.skip', $skip) }}">
            @csrf
            <button type="submit" class="nw-ob-button nw-ob-button--quiet">{{ __('Skip') }}</button>
        </form>
        <button type="submit" form="{{ $form }}" class="nw-ob-button" data-onboarding-primary>
            {{ $submitLabel ?? __('Continue') }} <x-icon name="arrow-right" />
        </button>
    </div>
</div>
