@php
    $copy = [
        'resume' => [__('Start with your résumé'), __('Upload the résumé you want employers to see when you apply. You can skip this and add it later.')],
        'personal' => [__('Tell employers who you are'), __('These details are required before you can apply for jobs.')],
        'summary' => [__('Write your professional summary'), __('A short headline and introduction help hiring teams understand you quickly.')],
        'skills' => [__('Add your key skills'), __('List the tools, methods, and strengths you bring to a role.')],
        'experience' => [__('Add your work experience'), __('Share the roles you have held, starting with the most recent.')],
        'education' => [__('Add your education'), __('Include degrees, diplomas, certificates, or courses.')],
        'preferences' => [__('Set your work preferences'), __('Tell us the kind of roles and arrangements you are looking for.')],
        'done' => [__('Your profile is set up, :name', ['name' => $user->first_name]), __('Here is what you completed. Anything left can be finished from your dashboard.')],
    ];
    [$heading, $lead] = $copy[$step];
@endphp
<x-onboarding.shell
    :title="__('Set up your profile')"
    :home-url="route('client.dashboard')"
    :home-label="__('Marthire dashboard')"
    :progress-name="__('Profile setup progress')"
    :progress-label="$progressLabel"
    :step-number="$stepNumber"
    :step-count="$stepCount">
    <div class="nw-ob-stage" data-applicant-onboarding data-step="{{ $step }}"
        data-next-url="{{ $nextUrl }}"
        data-validation-title="{{ __('Please review the highlighted fields.') }}"
        data-request-error="{{ __('We could not save this step. Your entries are still here; please try again.') }}"
        data-saving-message="{{ __('Saving your progress…') }}">
        <x-onboarding.step :id="'applicant-onboarding-'.$step"
            :eyebrow="$step === 'done' ? __('All set') : __('Step :current of :total', ['current' => $stepNumber, 'total' => $stepCount])"
            :heading="$heading" :lead="$lead"
            :icon="$meta['icon']" :panel-title="$meta['title']" :panel-text="$meta['text']">
            @include('applicant.onboarding.steps.'.$step)

            <x-slot:panel>
                <x-onboarding.panel-points :points="$meta['points']" />
            </x-slot:panel>
        </x-onboarding.step>
    </div>
</x-onboarding.shell>
