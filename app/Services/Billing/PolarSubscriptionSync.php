<?php

namespace App\Services\Billing;

use App\Enums\OrganizationPlan;
use App\Models\Organization;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Applies a Polar subscription object (the `data` of any subscription.* webhook)
 * to its organization. Every event carries the full subscription, so each one
 * simply sets the current state; deliveries older than the last applied one are
 * ignored because Polar does not guarantee ordering.
 */
class PolarSubscriptionSync
{
    /** Statuses in which the customer keeps the paid plan. past_due keeps access while Polar retries payment. */
    private const ENTITLED_STATUSES = ['active', 'trialing', 'past_due'];

    public function __construct(private readonly BillingNotifications $notifications) {}

    /** @param array<string, mixed> $subscription */
    public function apply(array $subscription): void
    {
        $organizationId = $this->organizationId($subscription);
        if ($organizationId === null) {
            Log::warning('Polar subscription event without a Marthire organization.', ['subscription_id' => $subscription['id'] ?? null]);

            return;
        }

        DB::transaction(function () use ($subscription, $organizationId): void {
            $organization = Organization::query()->lockForUpdate()->find($organizationId);
            if (! $organization) {
                Log::warning('Polar subscription event for an unknown organization.', ['organization_id' => $organizationId]);

                return;
            }

            $modifiedAt = $this->time($subscription['modified_at'] ?? null) ?? $this->time($subscription['created_at'] ?? null);
            if ($modifiedAt && $organization->polar_synced_at && $modifiedAt->lessThan($organization->polar_synced_at)) {
                return; // an older delivery arriving late
            }

            // Another subscription replaced this one (e.g. a new checkout); do not let the old one's end downgrade it.
            $isCurrentSubscription = $organization->polar_subscription_id === null
                || $organization->polar_subscription_id === ($subscription['id'] ?? null);
            $status = (string) ($subscription['status'] ?? '');
            $entitled = in_array($status, self::ENTITLED_STATUSES, true);
            if (! $isCurrentSubscription && ! $entitled) {
                return;
            }

            $productId = $subscription['product_id'] ?? ($subscription['product']['id'] ?? null);
            $plan = OrganizationPlan::forProduct($productId);
            if ($entitled && $plan === null) {
                Log::error('Polar subscription for a product that is not mapped to a plan.', ['product_id' => $productId]);
            }

            // A change scheduled for renewal (proration next_period). Polar keeps at most one.
            $pending = is_array($subscription['pending_update'] ?? null) ? $subscription['pending_update'] : null;
            $pendingProductId = $entitled && $pending ? ($pending['product_id'] ?? null) : null;

            $before = BillingNotifications::snapshot($organization);

            $organization->forceFill([
                'plan' => $entitled && $plan ? $plan : OrganizationPlan::Free,
                'pending_plan_product_id' => is_string($pendingProductId) ? $pendingProductId : null,
                'pending_plan_change_at' => is_string($pendingProductId) ? $this->time($pending['applies_at'] ?? null) : null,
                'subscription_period_starts_at' => $this->time($subscription['current_period_start'] ?? null),
                'polar_discount_id' => $entitled ? ($subscription['discount_id'] ?? null) : null,
                'polar_customer_id' => $subscription['customer_id'] ?? ($subscription['customer']['id'] ?? $organization->polar_customer_id),
                'polar_subscription_id' => $entitled ? ($subscription['id'] ?? null) : null,
                'polar_product_id' => $entitled ? $productId : null,
                'subscription_status' => $status ?: null,
                'subscription_ends_at' => $this->time($subscription['current_period_end'] ?? null),
                'subscription_cancel_at_period_end' => (bool) ($subscription['cancel_at_period_end'] ?? false),
                'polar_synced_at' => $modifiedAt ?? now(),
            ])->save();

            try {
                $this->notifications->announce($before, $organization);
            } catch (Throwable $exception) {
                // A notice must never undo or block the plan change itself.
                Log::error('Billing notification failed.', ['organization_id' => $organization->id, 'error' => $exception->getMessage()]);
            }
        });
    }

    /** @param array<string, mixed> $subscription */
    private function organizationId(array $subscription): ?int
    {
        foreach ([
            $subscription['customer']['external_id'] ?? null,
            $subscription['metadata']['organization_id'] ?? null,
        ] as $candidate) {
            if (is_int($candidate) || (is_string($candidate) && ctype_digit($candidate))) {
                return (int) $candidate;
            }
        }

        return null;
    }

    private function time(mixed $value): ?CarbonImmutable
    {
        return is_string($value) && $value !== '' ? CarbonImmutable::parse($value) : null;
    }
}
