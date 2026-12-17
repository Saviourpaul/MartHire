<?php

namespace App\Services\Billing;

use App\Enums\OrganizationPlan;
use App\Models\Organization;
use Carbon\CarbonImmutable;

/**
 * A proposed change of an existing subscription to another plan or billing period,
 * with when it takes effect and an estimate of what it costs. Built by PlanChangeService.
 */
final class PlanChange
{
    public const NOW = 'now';

    public const RENEWAL = 'renewal';

    /**
     * @param  array<string, array{used: int, limit: int}>  $overLimits
     */
    public function __construct(
        public readonly OrganizationPlan $fromPlan,
        public readonly string $fromInterval,
        public readonly OrganizationPlan $toPlan,
        public readonly string $toInterval,
        public readonly string $productId,
        public readonly string $timing,
        public readonly ?CarbonImmutable $effectiveAt,
        public readonly ?int $estimatedChargeNow,
        public readonly ?int $nextCharge,
        public readonly ?CarbonImmutable $nextChargeAt,
        public readonly array $overLimits,
        public readonly bool $replacesScheduledChange,
        public readonly bool $isUpgrade,
    ) {}

    /** Polar's proration behavior for this change. */
    public function prorationBehavior(): string
    {
        return $this->timing === self::NOW ? 'invoice' : 'next_period';
    }

    public function appliesNow(): bool
    {
        return $this->timing === self::NOW;
    }

    public function label(): string
    {
        return __(':plan (:interval)', ['plan' => $this->toPlan->label(), 'interval' => self::intervalLabel($this->toInterval)]);
    }

    public static function intervalLabel(string $interval): string
    {
        return $interval === 'yearly' ? __('yearly') : __('monthly');
    }

    public static function money(?int $cents): string
    {
        return $cents === null ? '—' : '$'.number_format($cents / 100, 2);
    }

    /** The plan and period a scheduled change on the organization will move it to, if any. */
    public static function scheduledFor(Organization $organization): ?string
    {
        $plan = OrganizationPlan::forProduct($organization->pending_plan_product_id);
        $interval = OrganizationPlan::intervalForProduct($organization->pending_plan_product_id);

        return $plan && $interval
            ? __(':plan (:interval)', ['plan' => $plan->label(), 'interval' => self::intervalLabel($interval)])
            : null;
    }
}
