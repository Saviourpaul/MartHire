<?php

namespace App\Enums;

enum OrganizationPlan: string
{
    case Free = 'free';
    case Starter = 'starter';
    case Pro = 'pro';

    public function label(): string
    {
        return (string) config("billing.plans.{$this->value}.name", ucfirst($this->value));
    }

    /** Null means unlimited. */
    public function limit(string $key): ?int
    {
        $limit = config("billing.plans.{$this->value}.limits.{$key}");

        return $limit === null ? null : (int) $limit;
    }

    /** Whether the plan includes a feature such as `interview_room`; unknown features are off. */
    public function allows(string $feature): bool
    {
        return (bool) config("billing.plans.{$this->value}.features.{$feature}", false);
    }

    public function productId(string $interval): ?string
    {
        $id = config("billing.plans.{$this->value}.products.{$interval}");

        return filled($id) ? (string) $id : null;
    }

    public function isPaid(): bool
    {
        return $this !== self::Free;
    }

    /** Higher means more: used to tell an upgrade from a downgrade. */
    public function rank(): int
    {
        return match ($this) {
            self::Free => 0,
            self::Starter => 1,
            self::Pro => 2,
        };
    }

    /** The configured price in cents, used only for estimates; Polar's price is what is charged. */
    public function price(string $interval): ?int
    {
        $price = config("billing.plans.{$this->value}.prices.{$interval}");

        return $price === null ? null : (int) $price;
    }

    /** 'monthly' or 'yearly' for one of our Polar products, null when the product is not ours. */
    public static function intervalForProduct(?string $productId): ?string
    {
        $plan = self::forProduct($productId);
        if ($plan === null) {
            return null;
        }

        $interval = array_search($productId, array_filter((array) config("billing.plans.{$plan->value}.products", [])), true);

        return is_string($interval) ? $interval : null;
    }

    /** The plan a Polar product belongs to, or null when the product is not ours. */
    public static function forProduct(?string $productId): ?self
    {
        if (! filled($productId)) {
            return null;
        }

        foreach (self::cases() as $plan) {
            if (in_array($productId, array_filter((array) config("billing.plans.{$plan->value}.products", [])), true)) {
                return $plan;
            }
        }

        return null;
    }
}
