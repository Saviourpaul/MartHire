<?php

namespace App\Services\Billing;

use App\Enums\OrganizationPlan;
use App\Models\Organization;
use App\Services\WorkflowNotificationService;
use Carbon\CarbonInterface;

/**
 * Tells an organization's billing managers, and platform administrators, what changed in its subscription.
 *
 * Notices come from comparing the organization's billing state before and after
 * PolarSubscriptionSync applies a subscription, whichever path it arrived by (a
 * webhook or Polar's answer to a plan change). The same state applied twice changes
 * nothing, so a change confirmed by both paths is announced once.
 */
class BillingNotifications
{
    /** The billing fields a notice depends on. */
    public const FIELDS = [
        'plan', 'polar_subscription_id', 'polar_product_id', 'subscription_status',
        'subscription_cancel_at_period_end', 'subscription_ends_at', 'pending_plan_product_id', 'pending_plan_change_at',
    ];

    public function __construct(private readonly WorkflowNotificationService $notifications) {}

    /** @return array<string, mixed> */
    public static function snapshot(Organization $organization): array
    {
        return $organization->only(self::FIELDS);
    }

    /** @param array<string, mixed> $before a snapshot() taken before the change */
    public function announce(array $before, Organization $after): void
    {
        foreach ($this->events($before, $after) as [$event, $title, $message, $mandatoryEmail]) {
            $key = implode(':', [$event, $after->id, $after->polar_subscription_id ?? $before['polar_subscription_id'] ?? 'none', $after->polar_synced_at?->getTimestamp() ?? time()]);
            $this->notifications->organizationBilling($after, $key, $title, $message, $mandatoryEmail);

            if ($admin = $this->adminNotice($event, $before, $after)) {
                $this->notifications->adminOrganizationSubscription($after, $key, ...$admin);
            }
        }
    }

    /**
     * What platform administrators are told about the same event, if anything.
     * Scheduled changes and recovered payments are left to the organization.
     *
     * @param  array<string, mixed>  $before
     * @return array{0: string, 1: string}|null title, message
     */
    public function adminNotice(string $event, array $before, Organization $after): ?array
    {
        $organization = $after->name ?: __('Organization #:id', ['id' => $after->id]);
        $plan = $this->describe($after->polar_product_id, $after->plan);
        $previous = $this->describe($before['polar_product_id'], $before['plan']);
        $ends = $this->date($after->subscription_ends_at);

        return match ($event) {
            'started' => [__('New subscription'), __(':organization subscribed to :plan.', ['organization' => $organization, 'plan' => $plan])],
            'plan-changed' => [__('Subscription plan changed'), __(':organization moved from :from to :to.', ['organization' => $organization, 'from' => $previous, 'to' => $plan])],
            'cancellation-scheduled' => [__('Subscription cancelled'), __(':organization cancelled :plan. It stays active until :date, then moves to Free.', [
                'organization' => $organization, 'plan' => $plan, 'date' => $ends ?? __('the end of the paid period'),
            ])],
            'cancellation-withdrawn' => [__('Subscription cancellation withdrawn'), __(':organization resumed :plan; it will renew as usual.', ['organization' => $organization, 'plan' => $plan])],
            'payment-failed' => [__('Subscription payment failed'), __('A renewal payment for :organization (:plan) failed. Polar is retrying; the plan stays active meanwhile.', ['organization' => $organization, 'plan' => $plan])],
            'ended' => [__('Subscription ended'), __(':organization\'s :plan subscription ended; the organization is now on Free.', ['organization' => $organization, 'plan' => $previous])],
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $before
     * @return list<array{0: string, 1: string, 2: string, 3: bool}> event, title, message, always email
     */
    public function events(array $before, Organization $after): array
    {
        $wasPaid = $this->plan($before['plan'])->isPaid();
        $isPaid = $this->plan($after->plan)->isPaid();
        $plan = $this->describe($after->polar_product_id, $after->plan);
        $renews = $this->date($after->subscription_ends_at);
        $events = [];

        if (! $wasPaid && $isPaid) {
            return [['started', __('Subscription active'), __('Your organization is now on :plan.', ['plan' => $plan])
                .($renews ? ' '.__('It renews on :date.', ['date' => $renews]) : ''), false]];
        }

        if ($wasPaid && ! $isPaid) {
            return [['ended', __('Subscription ended'), __('Your :plan subscription has ended and your organization is now on Free. Nothing was deleted: members, jobs and candidates stay, but new invitations, open jobs and applications are limited to the Free plan. You can subscribe again from Billing.', [
                'plan' => $this->describe($before['polar_product_id'], $before['plan']),
            ]), true]];
        }

        if (! $isPaid) {
            return [];
        }

        if ($before['polar_product_id'] !== $after->polar_product_id && $before['polar_product_id'] !== null) {
            $events[] = ['plan-changed', __('Plan changed'), __('Your organization moved from :from to :to.', [
                'from' => $this->describe($before['polar_product_id'], $before['plan']),
                'to' => $plan,
            ]).($renews ? ' '.__('Next renewal: :date.', ['date' => $renews]) : ''), false];
        }

        if ($after->pending_plan_product_id && $after->pending_plan_product_id !== $before['pending_plan_product_id']) {
            $events[] = ['change-scheduled', __('Plan change scheduled'), __('Your plan will change to :plan on :date. Until then nothing changes.', [
                'plan' => $this->describe($after->pending_plan_product_id),
                'date' => $this->date($after->pending_plan_change_at ?? $after->subscription_ends_at) ?? __('your renewal date'),
            ]), false];
        } elseif ($before['pending_plan_product_id'] && ! $after->pending_plan_product_id && $before['polar_product_id'] === $after->polar_product_id) {
            $events[] = ['change-cancelled', __('Scheduled plan change cancelled'), __('The scheduled change to :plan was cancelled. Your organization stays on :current.', [
                'plan' => $this->describe($before['pending_plan_product_id']),
                'current' => $plan,
            ]), false];
        }

        if (! $before['subscription_cancel_at_period_end'] && $after->subscription_cancel_at_period_end) {
            $events[] = ['cancellation-scheduled', __('Subscription set to end'), __('Your :plan subscription will end on :date and will not renew. After that your organization moves to Free; nothing is deleted. You can resume it from Billing before then.', [
                'plan' => $plan,
                'date' => $renews ?? __('the end of the current period'),
            ]), false];
        } elseif ($before['subscription_cancel_at_period_end'] && ! $after->subscription_cancel_at_period_end) {
            $events[] = ['cancellation-withdrawn', __('Subscription resumed'), __('Your :plan subscription will renew as usual.', ['plan' => $plan])
                .($renews ? ' '.__('Next renewal: :date.', ['date' => $renews]) : ''), false];
        }

        if ($before['subscription_status'] !== 'past_due' && $after->subscription_status === 'past_due') {
            $events[] = ['payment-failed', __('Payment failed'), __('We could not collect the payment for your :plan subscription. Polar will retry; your plan stays active meanwhile. Update your card in Billing → Manage subscription to avoid losing the plan.', [
                'plan' => $plan,
            ]), true];
        } elseif ($before['subscription_status'] === 'past_due' && $after->subscription_status === 'active') {
            $events[] = ['payment-recovered', __('Payment received'), __('The payment for your :plan subscription went through. Everything is back to normal.', ['plan' => $plan]), false];
        }

        return $events;
    }

    private function plan(mixed $plan): OrganizationPlan
    {
        return $plan instanceof OrganizationPlan ? $plan : (OrganizationPlan::tryFrom((string) $plan) ?? OrganizationPlan::Free);
    }

    /** "Pro (yearly)" for one of our products, or the plan name when the product is unknown. */
    private function describe(?string $productId, mixed $fallbackPlan = null): string
    {
        $plan = OrganizationPlan::forProduct($productId);
        $interval = OrganizationPlan::intervalForProduct($productId);

        if ($plan && $interval) {
            return __(':plan (:interval)', ['plan' => $plan->label(), 'interval' => PlanChange::intervalLabel($interval)]);
        }

        return $this->plan($plan ?? $fallbackPlan)->label();
    }

    private function date(mixed $value): ?string
    {
        return $value instanceof CarbonInterface ? $value->format('j M Y') : null;
    }
}
