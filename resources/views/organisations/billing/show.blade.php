@use('App\Enums\OrganizationPlan')
@use('App\Services\Billing\PlanChange')

<x-app-layout>
    <x-slot name="title">{{ __('Billing') }}</x-slot>
    <x-slot name="header">
        <h1 class="nw-heading">{{ __('Billing') }}</h1>
        <p>{{ __('Your plan, what it includes, and how much of it you are using.') }}</p>
    </x-slot>

    @if ($checkoutReturned && ! $plan->isPaid())
        <div class="nw-notice" role="status">
            {{ __('Thanks! We are confirming your payment with Polar. Your new plan appears here within a minute; refresh to check.') }}
        </div>
    @endif

    @if ($scheduledChange)
        <div class="nw-notice nw-billing-scheduled" role="status">
            <p>
                {{ __('Your plan changes to :plan on :date. You keep your current plan until then.', [
                    'plan' => $scheduledChange,
                    'date' => ($organization->pending_plan_change_at ?? $organization->subscription_ends_at)?->format('j M Y') ?? __('your renewal date'),
                ]) }}
            </p>
            <form method="POST" action="{{ route('organisations.billing.change.cancel') }}">
                @csrf
                <x-secondary-button type="submit">{{ __('Cancel scheduled change') }}</x-secondary-button>
            </form>
        </div>
    @endif

    @if ($overLimits !== [])
        <div class="nw-notice nw-notice--warning" role="status">
            {{ __('Your organization uses more than your :plan plan includes. Nothing has been removed, but you cannot add more until you are within the limits or upgrade.', ['plan' => $plan->label()]) }}
        </div>
    @endif

    <div class="nw-stats nw-billing-usage">
        <div class="nw-stat">
            <div class="nw-stat__top">
                <span class="nw-stat__label">{{ __('Current plan') }}</span>
                <span class="nw-stat__icon"><x-icon name="settings" /></span>
            </div>
            <span class="nw-stat__value">{{ $plan->label() }}</span>
            @if ($plan->isPaid() && $currentInterval)
                <span class="nw-stat__trend">{{ $currentInterval === 'yearly' ? __('Billed yearly') : __('Billed monthly') }}</span>
            @endif
            @if ($organization->subscription_ends_at && $plan->isPaid())
                <span class="nw-stat__trend">
                    {{ $organization->subscription_cancel_at_period_end
                        ? __('Ends :date', ['date' => $organization->subscription_ends_at->format('j M Y')])
                        : __('Renews :date', ['date' => $organization->subscription_ends_at->format('j M Y')]) }}
                </span>
            @endif
            @if ($organization->subscription_status === 'past_due')
                <span class="nw-stat__trend">{{ __('Payment failed. Update your card in Manage subscription.') }}</span>
            @endif
        </div>
        @foreach ([
            'members' => [__('Team members'), 'users', __('Members and pending invitations')],
            'open_jobs' => [__('Open jobs'), 'briefcase', __('Drafts and closed jobs do not count')],
        ] as $key => [$label, $icon, $hint])
            @php($used = $usage[$key]['used'])
            @php($limit = $usage[$key]['limit'])
            <div class="nw-stat">
                <div class="nw-stat__top">
                    <span class="nw-stat__label">{{ $label }}</span>
                    <span class="nw-stat__icon"><x-icon :name="$icon" /></span>
                </div>
                <span class="nw-stat__value">{{ $limit === null ? number_format($used) : __(':used of :limit', ['used' => number_format($used), 'limit' => number_format($limit)]) }}</span>
                @if ($limit !== null)
                    <div class="nw-meter" role="img" aria-label="{{ __(':used of :limit used', ['used' => $used, 'limit' => $limit]) }}">
                        <span style="width: {{ min(100, $limit > 0 ? round($used / $limit * 100) : 100) }}%"></span>
                    </div>
                @endif
                <span class="nw-stat__trend">{{ $limit === null ? __('Unlimited') : $hint }}</span>
            </div>
        @endforeach
        <div class="nw-stat">
            <div class="nw-stat__top">
                <span class="nw-stat__label">{{ __('Applicants per job') }}</span>
                <span class="nw-stat__icon"><x-icon name="user" /></span>
            </div>
            <span class="nw-stat__value">{{ $usage['applicants_per_job_month']['limit'] === null ? __('Unlimited') : number_format($usage['applicants_per_job_month']['limit']) }}</span>
            <span class="nw-stat__trend">{{ __('Each month, per job') }}</span>
        </div>
    </div>

    <section class="nw-panel" aria-labelledby="plans-heading">
        <header class="nw-panel__head">
            <div>
                <h2 id="plans-heading">{{ __('Plans') }}</h2>
                <p>{{ __('Limits apply to new jobs, invitations and applications. Nothing you already have is removed if you change plans.') }}</p>
            </div>
            @if ($organization->polar_customer_id)
                <form method="POST" action="{{ route('organisations.billing.portal') }}">
                    @csrf
                    <x-secondary-button type="submit">{{ __('Manage subscription') }}</x-secondary-button>
                </form>
            @endif
        </header>

        <div class="nw-billing-plans">
            @foreach ($plans as $option)
                <article @class(['nw-billing-plan', 'nw-billing-plan--current' => $option === $plan]) aria-labelledby="plan-{{ $option->value }}">
                    <h3 id="plan-{{ $option->value }}">{{ $option->label() }}</h3>
                    <ul>
                        @foreach (['members' => [':count team member|:count team members', __('Unlimited team members')], 'open_jobs' => [':count open job|:count open jobs', __('Unlimited open jobs')], 'applicants_per_job_month' => [':count applicants per job each month|:count applicants per job each month', __('Unlimited applicants')]] as $key => [$choice, $unlimited])
                            @php($limit = $option->limit($key))
                            <li>{{ $limit === null ? $unlimited : trans_choice($choice, $limit, ['count' => number_format($limit)]) }}</li>
                        @endforeach
                    </ul>

                    @if ($option === $plan)
                        <p class="nw-billing-plan__current">{{ __('Your current plan') }}</p>
                    @elseif ($option->isPaid() && ! $plan->isPaid())
                        @if ($billingAvailable && $option->productId('monthly'))
                            <form method="POST" action="{{ route('organisations.billing.checkout') }}" class="nw-billing-plan__form">
                                @csrf
                                <input type="hidden" name="plan" value="{{ $option->value }}">
                                <label class="nw-sr-only" for="interval-{{ $option->value }}">{{ __('Billing period') }}</label>
                                <select id="interval-{{ $option->value }}" name="interval" class="nw-select">
                                    <option value="monthly">{{ __('Monthly') }}</option>
                                    @if ($option->productId('yearly'))
                                        <option value="yearly">{{ __('Yearly') }}</option>
                                    @endif
                                </select>
                                <x-primary-button>{{ __('Upgrade to :plan', ['plan' => $option->label()]) }}</x-primary-button>
                            </form>
                        @else
                            <a class="nw-button nw-button--outline" href="{{ url('/ContactUs') }}">{{ __('Contact us to upgrade') }}</a>
                        @endif
                    @elseif ($plan->isPaid() && ! $option->isPaid())
                        <p class="nw-billing-plan__note">{{ __('To move to Free, cancel in Manage subscription. You keep your plan until the end of the period you paid for.') }}</p>
                    @endif

                    @if ($plan->isPaid() && $option->isPaid())
                        @if ($changeUnavailable)
                            @if ($option === $plan)
                                <p class="nw-billing-plan__note">{{ $changeUnavailable }}</p>
                            @endif
                        @else
                            <div class="nw-billing-plan__changes">
                                @foreach (['monthly', 'yearly'] as $interval)
                                    @php($choice = $changeOptions[$option->value.':'.$interval] ?? null)
                                    @if (! $choice && $organization->pending_plan_product_id && $option->productId($interval) === $organization->pending_plan_product_id)
                                        <span class="nw-billing-plan__timing">{{ __('Scheduled: :plan from :date', [
                                            'plan' => $scheduledChange,
                                            'date' => ($organization->pending_plan_change_at ?? $organization->subscription_ends_at)?->format('j M Y'),
                                        ]) }}</span>
                                    @endif
                                    @if ($choice)
                                        <a class="nw-button {{ $choice->isUpgrade ? 'nw-button--primary' : 'nw-button--outline' }}"
                                           href="{{ route('organisations.billing.change.confirm', ['plan' => $option->value, 'interval' => $interval]) }}">
                                            {{ $option === $plan
                                                ? ($interval === 'yearly' ? __('Switch to yearly billing') : __('Switch to monthly billing'))
                                                : __('Switch to :plan', ['plan' => $choice->label()]) }}
                                        </a>
                                        <span class="nw-billing-plan__timing">
                                            {{ $choice->appliesNow() ? __('Starts now, difference charged today') : __('Starts at renewal, no charge today') }}
                                        </span>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    @endif
                </article>
            @endforeach
        </div>

        <p class="nw-billing-footnote">
            {{ __('Payments, invoices and tax are handled by our payment partner, Polar.') }}
            <a class="nw-link" href="{{ route('pricing') }}">{{ __('Compare plans') }}</a>
        </p>
    </section>
</x-app-layout>
