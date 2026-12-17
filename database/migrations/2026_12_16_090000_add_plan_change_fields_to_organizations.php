<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plan changes on an existing Polar subscription: a change scheduled for renewal
 * (Polar's pending_update), the current billing period's start for the proration
 * estimate, and the discount on the subscription. All nullable; existing rows are untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        $columns = [
            'pending_plan_product_id' => fn (Blueprint $t) => $t->string('pending_plan_product_id')->nullable(),
            'pending_plan_change_at' => fn (Blueprint $t) => $t->timestamp('pending_plan_change_at')->nullable(),
            'subscription_period_starts_at' => fn (Blueprint $t) => $t->timestamp('subscription_period_starts_at')->nullable(),
            'polar_discount_id' => fn (Blueprint $t) => $t->string('polar_discount_id')->nullable(),
        ];

        foreach ($columns as $column => $add) {
            if (! Schema::hasColumn('organizations', $column)) {
                Schema::table('organizations', fn (Blueprint $table) => $add($table));
            }
        }
    }

    public function down(): void
    {
        $existing = array_values(array_filter(
            ['pending_plan_product_id', 'pending_plan_change_at', 'subscription_period_starts_at', 'polar_discount_id'],
            fn (string $column) => Schema::hasColumn('organizations', $column),
        ));

        if ($existing !== []) {
            Schema::table('organizations', fn (Blueprint $table) => $table->dropColumn($existing));
        }
    }
};
