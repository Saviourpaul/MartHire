<?php

namespace App\Services\Billing;

use App\Enums\OrganizationPlan;
use App\Models\Organization;
use Carbon\CarbonImmutable;

/**
 * Changes an existing Polar subscription to another plan or billing period with
 * Polar's Update Subscription endpoint, never a second checkout.
 *
 * Rule (see docs/integrations/polar-billing.md, "Changing plans"):
 *  - more for the customer (higher tier, or monthly -> yearly without a lower tier): now, `invoice`
 *    (prorated difference charged now; Polar applies it only if the payment succeeds);
 *  - anything else (lower tier, yearly -> monthly, or mixed moves): at renewal, `next_period`.
 * Marthire decides this itself rather than Polar's `auto`, which treats Pro monthly ->
 * Starter yearly as an upgrade (a full year charged now and Pro removed at once).
 */
class PlanChangeService
{
    private const ENTITLED_STATUSES = ['active', 'trialing', 'past_due'];

    public function __construct(
        private readonly PolarClient $polar,
        private readonly PolarSubscriptionSync $sync,
        private readonly PlanLimits $limits,
    ) {}

    /** Why this organization cannot change plans right now, or null when it can. */
    public function unavailableReason(Organization $organization): ?string
    {
        if (! $organization->polar_subscription_id || ! in_array($organization->subscription_status, self::ENTITLED_STATUSES, true)) {
            return __('Your organization has no active subscription to change.');
        }

        if ($organization->subscription_cancel_at_period_end) {
            return __('Your subscription is set to end. Resume it in Manage subscription before changing plans.');
        }

        if ($this->currentInterval($organization) === null) {
            return __('Your current subscription is not one of our plans. Contact us to change it.');
        }

        if (! $this->polar->isConfigured()) {
            return __('Online plan changes are not available yet. Contact us to change plans.');
        }

        return null;
    }

    /**
     * Every plan and billing period the organization could move to, keyed "plan:interval".
     *
     * @return array<string, PlanChange>
     */
    public function options(Organization $organization): array
    {
        if ($this->unavailableReason($organization) !== null) {
            return [];
        }

        $options = [];
        foreach (OrganizationPlan::cases() as $plan) {
            foreach (['monthly', 'yearly'] as $interval) {
                $change = $plan->isPaid() && $plan->productId($interval)
                    ? $this->build($organization, $plan, $interval, false)
                    : null;
                if ($change) {
                    $options["{$plan->value}:{$interval}"] = $change;
                }
            }
        }

        return $options;
    }

    /** The change to `$plan` / `$interval`, optionally deferred to renewal; throws when not possible. */
    public function preview(Organization $organization, OrganizationPlan $plan, string $interval, bool $atRenewal = false): PlanChange
    {
        $reason = $this->unavailableReason($organization);
        if ($reason !== null) {
            throw new PlanChangeUnavailable($reason);
        }

        if (! $plan->isPaid() || ! $plan->productId($interval)) {
            throw new PlanChangeUnavailable(__('That plan is not available online. To move to Free, cancel in Manage subscription.'));
        }

        $change = $this->build($organization, $plan, $interval, $atRenewal);
        if ($change === null) {
            throw new PlanChangeUnavailable($plan->productId($interval) === $organization->pending_plan_product_id
                ? __('That change is already scheduled for your renewal date.')
                : __('That is already your plan.'));
        }

        return $change;
    }

    /** Sends the change to Polar and applies Polar's answer at once; the webhook confirms it. */
    public function apply(Organization $organization, PlanChange $change): void
    {
        $clearDiscount = $organization->polar_discount_id !== null
            && in_array($organization->polar_discount_id, (array) config('billing.polar.non_carryover_discounts', []), true);

        $subscription = $this->polar->changeSubscription(
            (string) $organization->polar_subscription_id,
            $change->productId,
            $change->prorationBehavior(),
            $clearDiscount,
        );

        $this->sync->apply($subscription);
    }

    public function cancelScheduledChange(Organization $organization): void
    {
        if (! $organization->polar_subscription_id || ! $organization->pending_plan_product_id) {
            throw new PlanChangeUnavailable(__('There is no scheduled plan change to cancel.'));
        }

        $this->sync->apply($this->polar->cancelScheduledChange((string) $organization->polar_subscription_id));
    }

    public function currentInterval(Organization $organization): ?string
    {
        return OrganizationPlan::intervalForProduct($organization->polar_product_id);
    }

    private function build(Organization $organization, OrganizationPlan $toPlan, string $toInterval, bool $atRenewal): ?PlanChange
    {
        $fromPlan = $this->limits->planFor($organization);
        $fromInterval = $this->currentInterval($organization);
        $productId = $toPlan->productId($toInterval);

        // Not a change: the current product, or the change already scheduled for renewal.
        if ($fromInterval === null || $productId === null
            || $productId === $organization->polar_product_id
            || $productId === $organization->pending_plan_product_id) {
            return null;
        }

        $tier = $toPlan->rank() <=> $fromPlan->rank();
        $longer = $fromInterval === 'monthly' && $toInterval === 'yearly';
        $shorter = $fromInterval === 'yearly' && $toInterval === 'monthly';
        $isUpgrade = ($tier > 0 && ! $shorter) || ($tier === 0 && $longer);
        $timing = $isUpgrade && ! $atRenewal ? PlanChange::NOW : PlanChange::RENEWAL;

        [$chargeNow, $nextCharge, $nextChargeAt] = $this->estimate($organization, $fromPlan, $fromInterval, $toPlan, $toInterval, $timing);

        return new PlanChange(
            fromPlan: $fromPlan,
            fromInterval: $fromInterval,
            toPlan: $toPlan,
            toInterval: $toInterval,
            productId: $productId,
            timing: $timing,
            effectiveAt: $timing === PlanChange::NOW ? CarbonImmutable::now() : $this->periodEnd($organization),
            estimatedChargeNow: $chargeNow,
            nextCharge: $nextCharge,
            nextChargeAt: $nextChargeAt,
            overLimits: $this->limits->overLimits($organization, $toPlan),
            replacesScheduledChange: $organization->pending_plan_product_id !== null,
            isUpgrade: $isUpgrade,
        );
    }

    /**
     * Polar prorates by the second: new price x remaining share - old price x remaining share
     * (same period), or new full price - unused share of the old price when the period changes
     * (the billing cycle then restarts). Taxes and discounts are not included.
     *
     * @return array{0: ?int, 1: ?int, 2: ?CarbonImmutable}
     */
    private function estimate(Organization $organization, OrganizationPlan $fromPlan, string $fromInterval, OrganizationPlan $toPlan, string $toInterval, string $timing): array
    {
        $old = $fromPlan->price($fromInterval);
        $new = $toPlan->price($toInterval);
        $end = $this->periodEnd($organization);

        if ($timing === PlanChange::RENEWAL) {
            return [0, $new, $end];
        }

        if ($old === null || $new === null || $end === null) {
            return [null, $new, null];
        }

        $start = $organization->subscription_period_starts_at
            ? CarbonImmutable::parse($organization->subscription_period_starts_at)
            : ($fromInterval === 'yearly' ? $end->subYear() : $end->subMonth());
        $length = max(1, $end->getTimestamp() - $start->getTimestamp());
        $remaining = min(1.0, max(0.0, ($end->getTimestamp() - time()) / $length));

        if ($fromInterval === $toInterval) {
            return [max(0, (int) round(($new - $old) * $remaining)), $new, $end];
        }

        $now = CarbonImmutable::now();

        return [max(0, (int) round($new - $old * $remaining)), $new, $toInterval === 'yearly' ? $now->addYear() : $now->addMonth()];
    }

    private function periodEnd(Organization $organization): ?CarbonImmutable
    {
        return $organization->subscription_ends_at ? CarbonImmutable::parse($organization->subscription_ends_at) : null;
    }
}
