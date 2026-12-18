<div class="nw-ob-done">
    <span class="nw-ob-done__badge" aria-hidden="true"><x-icon name="check" /></span>
    <p class="nw-ob-hint">{{ __(':done of :total profile sections complete', ['done' => $checklist['completed'], 'total' => $checklist['total']]) }}</p>
    <ul class="nw-ob-summary" aria-label="{{ __('Profile sections') }}">
        @foreach ($checklist['items'] as $item)
            <li @class(['is-complete' => $item['complete']])>
                <x-icon :name="$item['complete'] ? 'check-circle' : 'clock'" />
                <span>{{ $item['label'] }}</span>
                @unless ($item['complete'])
                    <a href="{{ $item['url'] }}">{{ __('Finish') }}</a>
                @endunless
            </li>
        @endforeach
    </ul>
</div>

<div class="nw-ob-actions">
    <a class="nw-ob-link" href="{{ $previousUrl }}"><x-icon name="arrow-left" /> {{ __('Back') }}</a>
    <div class="nw-ob-actions__end">
        <a class="nw-ob-button nw-ob-button--quiet" href="{{ route('client.dashboard') }}">{{ __('Go to dashboard') }}</a>
        <a class="nw-ob-button" href="{{ route('jobs.index') }}" data-onboarding-primary>{{ __('Browse jobs') }} <x-icon name="arrow-right" /></a>
    </div>
</div>
