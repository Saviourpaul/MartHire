@if ($steps && $currentStep)
<nav class="nw-onboarding-v2-stepper" aria-label="{{ __('Onboarding steps') }}" data-onboarding-stepper>
    <ol class="nw-onboarding-v2-stepper__list">
        @foreach ($steps as $index => $step)
            @php
                $isCurrent = $step === $currentStep;
                $isComplete = $index < array_search($currentStep, $steps, true);
                $label = $stepLabels[$step] ?? ucfirst($step);
                $stepNumber = $index + 1;
            @endphp
            <li class="nw-onboarding-v2-stepper__item {{ $isCurrent ? 'is-current' : '' }} {{ $isComplete ? 'is-complete' : '' }}"
                data-step="{{ $step }}" @if ($isCurrent) aria-current="step" @endif>
                <span class="nw-onboarding-v2-stepper__indicator" aria-hidden="true">
                    @if ($isComplete)
                        <x-icon name="check" size="sm" />
                    @else
                        {{ $stepNumber }}
                    @endif
                </span>
                <span class="nw-onboarding-v2-stepper__label">{{ $label }}</span>
                @if ($isComplete)
                    <span class="nw-sr-only">{{ __('Completed') }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
@endif
