<x-organization-onboarding-v2-layout
    :title="__('Set up :organization', ['organization' => $organization->name])"
    :current-step-label="$stepLabels[$currentStep] ?? __('Organization setup')"
    :current-step-number="$currentStepNumber"
    :step-count="$stepCount"
    :progress-percent="$progressPercent"
    :steps="$steps"
    :current-step="$currentStep"
    :step-labels="$stepLabels">
    @include('organisations.onboarding.v2.partials.stage')
</x-organization-onboarding-v2-layout>