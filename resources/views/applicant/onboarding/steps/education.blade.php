@php $entries = $applicantProfile->educations; @endphp
@if ($entries->isNotEmpty())
    <ul class="nw-ob-entries" aria-label="{{ __('Saved entries') }}">
        @foreach ($entries as $entry)
            <li class="nw-ob-entry">
                <span class="nw-ob-entry__icon" aria-hidden="true"><x-icon name="book" /></span>
                <span>
                        <strong>{{ $entry->qualification }}</strong>
                        <small>{{ $entry->institution }}@if ($entry->field_of_study) · {{ $entry->field_of_study }}@endif</small>
                </span>
            </li>
        @endforeach
    </ul>
@endif

<details class="nw-ob-disclosure" @if ($entries->isEmpty()) open @endif>
    <summary><x-icon name="plus" /> {{ $entries->isEmpty() ? __('Add education') : __('Add more education') }}</summary>
    <form id="applicant-onboarding-education-form" method="POST" action="{{ route('profile.education.store') }}"
        class="nw-ob-form" data-onboarding-async @if ($entries->isNotEmpty()) data-onboarding-stay @endif>
        @csrf
        @include('profile.partials.education-fields', ['education' => null])
        @if ($entries->isNotEmpty())
            <div><button type="submit" class="nw-ob-button nw-ob-button--quiet nw-ob-button--small"><x-icon name="plus" /> {{ __('Save education') }}</button></div>
        @endif
    </form>
</details>

@if ($entries->isEmpty())
    @include('applicant.onboarding.partials.actions', ['form' => 'applicant-onboarding-education-form'])
@else
    @include('applicant.onboarding.partials.actions', ['skippable' => false])
@endif
