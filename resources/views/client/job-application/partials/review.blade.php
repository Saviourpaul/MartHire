<fieldset class="nw-form-section nw-wizard__panel" data-wizard-step
    data-step-title="{{ __('Review and submit') }}"
    data-step-description="{{ __('Check your application before sending it.') }}"
    x-show="!ready || step === {{ $reviewStepIndex }}"
    :aria-hidden="ready && step !== {{ $reviewStepIndex }}">
    <legend data-wizard-heading tabindex="-1">{{ __('Ready to send?') }}</legend>
    <p class="nw-wizard__description">
        {{ __('Review your details and documents. Use Edit to make any changes before submitting.') }}
    </p>
    <x-form.wizard-review />
    <div class="nw-field" data-field="confirm" data-type="boolean" data-label="{{ __('Confirmation') }}" data-required data-must-accept data-required-message="{{ __('Please tick this box to send your application.') }}">
        <label class="nw-choice nw-choice--check">
            <input type="checkbox" name="confirm" value="1" @checked(old('confirm')) aria-describedby="field-confirm-error" x-on:change="clear('confirm')">
            <span>{{ __('I confirm these details are correct, and I’m happy for Marthire to share my application and documents with :company for this role.', ['company' => $job->company]) }}</span>
        </label>
        <p class="nw-form-hint">{{ __('Read our') }} <a href="{{ route('privacy-policy') }}">{{ __('Privacy Policy') }}</a> {{ __('to learn how application details are handled.') }}</p>
        <p class="nw-field__error" id="field-confirm-error" role="alert" x-show="error('confirm')" x-text="error('confirm')" x-cloak>@error('confirm'){{ $message }}@enderror</p>
    </div>
</fieldset>
