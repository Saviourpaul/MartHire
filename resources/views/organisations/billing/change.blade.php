@use('App\Services\Billing\PlanChange')

<x-app-layout>
    <x-slot name="title">{{ __('Change plan') }}</x-slot>
    <x-slot name="header">
        <h1 class="nw-heading">{{ __('Change to :plan', ['plan' => $change->label()]) }}</h1>
        <p>{{ __('From :plan. Check the details, then confirm.', ['plan' => __(':plan (:interval)', ['plan' => $change->fromPlan->label(), 'interval' => PlanChange::intervalLabel($change->fromInterval)])]) }}</p>
    </x-slot>

    @if (session('payment_problem'))
        <div class="nw-notice nw-notice--error" role="alert">
            {{ __('Your bank declined this charge or needs you to verify it. Your plan has not changed.') }}
        </div>
    @endif

    <section class="nw-panel nw-billing-change" aria-labelledby="change-heading">
        <h2 id="change-heading" class="nw-sr-only">{{ __('Plan change details') }}</h2>

        <dl>
            <dt>{{ __('Takes effect') }}</dt>
            <dd>{{ $change->appliesNow() ? __('Immediately') : ($change->effectiveAt?->format('j M Y') ?? __('At your next renewal')) }}</dd>

            <dt>{{ __('Charged today') }}</dt>
            <dd>
                @if ($change->appliesNow())
                    {{ $change->estimatedChargeNow === null ? __('Calculated by Polar') : __('About :amount', ['amount' => PlanChange::money($change->estimatedChargeNow)]) }}
                @else
                    {{ PlanChange::money(0) }}
                @endif
            </dd>

            <dt>{{ __('Next charge') }}</dt>
            <dd>
                {{ PlanChange::money($change->nextCharge) }}
                @if ($change->nextChargeAt)
                    {{ __('on :date', ['date' => $change->nextChargeAt->format('j M Y')]) }}
                @endif
            </dd>
        </dl>

        @if ($change->appliesNow())
            <p>{{ __('You get :plan straight away. Polar charges the difference for the rest of your current period to your card on file; if the payment does not go through, nothing changes.', ['plan' => $change->toPlan->label()]) }}</p>
            @if ($change->fromInterval !== $change->toInterval)
                <p>{{ __('Your billing period restarts today, and the unused part of your current period is credited.') }}</p>
            @endif
        @else
            <p>{{ __('You keep :plan until :date. Then your plan changes and you are charged the new price. Nothing is refunded or credited for the current period.', [
                'plan' => __(':plan (:interval)', ['plan' => $change->fromPlan->label(), 'interval' => PlanChange::intervalLabel($change->fromInterval)]),
                'date' => $change->effectiveAt?->format('j M Y') ?? __('your renewal date'),
            ]) }}</p>
        @endif

        @if ($change->overLimits !== [])
            <div class="nw-notice nw-notice--warning" role="status">
                {{ __(':plan includes less than you use today:', ['plan' => $change->toPlan->label()]) }}
                <ul>
                    @isset($change->overLimits['members'])
                        <li>{{ __('Team members and pending invitations: :used (limit :limit)', $change->overLimits['members']) }}</li>
                    @endisset
                    @isset($change->overLimits['open_jobs'])
                        <li>{{ __('Open jobs: :used (limit :limit)', $change->overLimits['open_jobs']) }}</li>
                    @endisset
                </ul>
                {{ __('Nothing is removed. Once the change applies you cannot add more until you are within the limits.') }}
            </div>
        @endif

        @if ($change->replacesScheduledChange && $scheduledChange)
            <div class="nw-notice nw-notice--warning" role="status">
                {{ __('This replaces your scheduled change to :plan.', ['plan' => $scheduledChange]) }}
            </div>
        @endif

        <div class="nw-billing-change__actions">
            <form method="POST" action="{{ route('organisations.billing.change') }}">
                @csrf
                <input type="hidden" name="plan" value="{{ $change->toPlan->value }}">
                <input type="hidden" name="interval" value="{{ $change->toInterval }}">
                <input type="hidden" name="timing" value="{{ $change->timing }}">
                <x-primary-button>
                    {{ $change->appliesNow() ? __('Confirm and pay') : __('Schedule change') }}
                </x-primary-button>
            </form>

            @if ($change->appliesNow())
                {{-- An upgrade can also wait for renewal: nothing is charged today. --}}
                <form method="POST" action="{{ route('organisations.billing.change') }}">
                    @csrf
                    <input type="hidden" name="plan" value="{{ $change->toPlan->value }}">
                    <input type="hidden" name="interval" value="{{ $change->toInterval }}">
                    <input type="hidden" name="timing" value="{{ PlanChange::RENEWAL }}">
                    <x-secondary-button type="submit">{{ __('Switch at renewal instead') }}</x-secondary-button>
                </form>
            @endif

            @if (session('payment_problem'))
                <form method="POST" action="{{ route('organisations.billing.portal') }}">
                    @csrf
                    <x-secondary-button type="submit">{{ __('Update card') }}</x-secondary-button>
                </form>
            @endif

            <a class="nw-button nw-button--outline" href="{{ route('organisations.billing.show') }}">{{ __('Keep current plan') }}</a>
        </div>

        <p class="nw-billing-change__note">
            {{ __('Amounts are estimates before tax and discounts; Polar calculates the exact charge and emails the receipt.') }}
        </p>
    </section>
</x-app-layout>
