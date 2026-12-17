@php
    $currentStepLabel = $stepLabels[$currentStep] ?? __('Organization setup');
@endphp
<x-onboarding.shell
    :title="__('Set up :organization', ['organization' => $organization->name])"
    :home-url="route('organisations.onboarding.show')"
    :home-label="__('Marthire organization setup')"
    :progress-name="__('Organization setup progress')"
    :progress-label="__('Step :current of :total · :label', ['current' => $currentStepNumber, 'total' => $stepCount, 'label' => $currentStepLabel])"
    :step-number="$currentStepNumber"
    :step-count="$stepCount">
    @include('organisations.onboarding.stage')
</x-onboarding.shell>
