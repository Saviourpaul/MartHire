@php $entries = $applicantProfile->employments; @endphp
@if ($entries->isNotEmpty())
    <ul class="nw-ob-entries" aria-label="{{ __('Saved entries') }}">
        @foreach ($entries as $entry)
            <li class="nw-ob-entry">
                <span class="nw-ob-entry__icon" aria-hidden="true"><x-icon name="briefcase" /></span>
                <span>
                        <strong>{{ $entry->title }}</strong>
                        <small>{{ $entry->company }} · {{ $entry->start_date?->format('M Y') }} – {{ $entry->is_current ? __('Present') : ($entry->end_date?->format('M Y') ?? __('Present')) }}</small>
                </span>
            </li>
        @endforeach
    </ul>
@endif

<details class="nw-ob-disclosure" @if ($entries->isEmpty()) open @endif>
    <summary><x-icon name="plus" /> {{ $entries->isEmpty() ? __('Add a job') : __('Add another job') }}</summary>
    <form id="applicant-onboarding-experience-form" method="POST" action="{{ route('profile.employments.store') }}"
        class="nw-ob-form" data-onboarding-async @if ($entries->isNotEmpty()) data-onboarding-stay @endif>
        @csrf
        @include('profile.partials.employment-fields', ['employment' => null])
        @if ($entries->isNotEmpty())
            <div><button type="submit" class="nw-ob-button nw-ob-button--quiet nw-ob-button--small"><x-icon name="plus" /> {{ __('Save job') }}</button></div>
        @endif
    </form>
</details>

@if ($entries->isEmpty())
    @include('applicant.onboarding.partials.actions', ['form' => 'applicant-onboarding-experience-form'])
@else
    @include('applicant.onboarding.partials.actions', ['skippable' => false])
@endif
