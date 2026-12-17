@php
    $alert = $jobPreferences->job_alert_frequency?->value ?? $jobPreferences->job_alert_frequency;
@endphp
<form id="applicant-onboarding-preferences-form" method="POST" action="{{ route('settings.job-preferences.update') }}"
    class="nw-ob-form" data-onboarding-async>
    @csrf
    @method('PATCH')
    <input type="hidden" name="version" value="{{ $jobPreferences->version ?? 0 }}">
    <input type="hidden" name="return_to" value="profile">
    <input type="hidden" name="profile_visible_to_employers" value="0">

    <fieldset>
        <legend class="nw-label">{{ __('Preferred work style') }}</legend>
        <div class="nw-ob-chips">
            @foreach (['' => __('Any'), 'on_site' => __('On-site'), 'hybrid' => __('Hybrid'), 'remote' => __('Remote')] as $value => $label)
                <label class="nw-ob-chip">
                    <input type="radio" name="preferred_workplace" value="{{ $value }}" @checked((string) $jobPreferences->preferred_workplace === (string) $value)>
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </div>
    </fieldset>

    <fieldset>
        <legend class="nw-label">{{ __('Employment type') }}</legend>
        <div class="nw-ob-chips">
            <label class="nw-ob-chip">
                <input type="radio" name="preferred_job_type" value="" @checked(blank($jobPreferences->preferred_job_type))>
                <span>{{ __('Any') }}</span>
            </label>
            @foreach ($jobTypes as $value => $label)
                <label class="nw-ob-chip">
                    <input type="radio" name="preferred_job_type" value="{{ $value }}" @checked($jobPreferences->preferred_job_type === $value)>
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </div>
    </fieldset>

    <div class="nw-ob-grid">
        <div class="nw-field">
            <label class="nw-label" for="preferred_roles">{{ __('Preferred roles') }}</label>
            <input class="nw-input" id="preferred_roles" name="preferred_roles" value="{{ implode(', ', $jobPreferences->preferred_roles ?? []) }}"
                placeholder="{{ __('e.g. Product Designer, Analyst') }}" aria-describedby="preferred_roles_hint">
            <p class="nw-ob-hint" id="preferred_roles_hint">{{ __('Separate roles with commas.') }}</p>
        </div>
        <div class="nw-field">
            <label class="nw-label" for="preferred_locations">{{ __('Preferred locations') }}</label>
            <input class="nw-input" id="preferred_locations" name="preferred_locations" value="{{ implode(', ', $jobPreferences->preferred_locations ?? []) }}"
                placeholder="{{ __('e.g. Lagos, Remote') }}" aria-describedby="preferred_locations_hint">
            <p class="nw-ob-hint" id="preferred_locations_hint">{{ __('Separate locations with commas.') }}</p>
        </div>
        <div class="nw-field">
            <label class="nw-label" for="salary_min">{{ __('Minimum salary') }}</label>
            <input class="nw-input" id="salary_min" name="salary_min" type="number" min="0" max="100000000" inputmode="numeric" value="{{ $jobPreferences->salary_min }}">
        </div>
        <div class="nw-field">
            <label class="nw-label" for="salary_max">{{ __('Maximum salary') }}</label>
            <input class="nw-input" id="salary_max" name="salary_max" type="number" min="0" max="100000000" inputmode="numeric" value="{{ $jobPreferences->salary_max }}">
        </div>
        <div class="nw-field">
            <label class="nw-label" for="job_alert_frequency">{{ __('Job alert frequency') }}</label>
            <select class="nw-input" id="job_alert_frequency" name="job_alert_frequency" required>
                @foreach ($jobAlertFrequencies as $frequency)
                    <option value="{{ $frequency->value }}" @selected($alert === $frequency->value)>{{ $frequency->label() }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <label class="nw-ob-switch" for="profile_visible_to_employers">
        <input id="profile_visible_to_employers" type="checkbox" name="profile_visible_to_employers" value="1" @checked($jobPreferences->profile_visible_to_employers)>
        <span>
            <strong>{{ __('Let employers discover my profile') }}</strong>
            <small>{{ __('You can change this at any time in Settings.') }}</small>
        </span>
    </label>
</form>

@include('applicant.onboarding.partials.actions', ['form' => 'applicant-onboarding-preferences-form'])
