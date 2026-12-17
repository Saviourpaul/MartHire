@php $links = $applicantProfile->links->keyBy('platform'); @endphp
<form id="applicant-onboarding-summary-form" method="POST" action="{{ route('profile.details.update') }}"
    class="nw-ob-form" data-onboarding-async>
    @csrf
    @method('PATCH')
    <div class="nw-field">
        <label class="nw-label" for="professional_headline">{{ __('Professional headline') }}</label>
        <input class="nw-input" id="professional_headline" name="professional_headline" maxlength="160"
            value="{{ $applicantProfile->professional_headline }}" placeholder="{{ __('e.g. Customer success lead with 6 years in fintech') }}">
    </div>
    <div class="nw-field">
        <label class="nw-label" for="about">{{ __('About you') }}</label>
        <textarea class="nw-input" id="about" name="about" rows="5" maxlength="3000"
            placeholder="{{ __('What you do, what you are good at, and what you want next.') }}">{{ $applicantProfile->about }}</textarea>
    </div>
    <fieldset>
        <legend class="nw-label">{{ __('Online profiles') }} <span class="nw-ob-optional">{{ __('(optional)') }}</span></legend>
        <div class="nw-ob-grid nw-ob-grid--3">
            @foreach (['linkedin' => 'LinkedIn', 'github' => 'GitHub', 'website' => __('Website')] as $platform => $label)
                <div class="nw-field">
                    <label class="nw-label" for="links_{{ $platform }}">{{ $label }}</label>
                    <input class="nw-input" id="links_{{ $platform }}" name="links[{{ $platform }}]" type="url" maxlength="2048"
                        value="{{ $links->get($platform)?->url }}" placeholder="https://">
                </div>
            @endforeach
        </div>
    </fieldset>
</form>

@include('applicant.onboarding.partials.actions', ['form' => 'applicant-onboarding-summary-form'])
