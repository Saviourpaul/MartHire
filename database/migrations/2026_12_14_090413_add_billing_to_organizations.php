<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Organizations subscribe to a plan through Polar; job seekers never pay.
 * Seats are plan limits enforced in Marthire, not billed per seat.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Each column is added only if missing: some servers already ran an earlier Polar
        // migration that created part of this, and a duplicate column would stop migrate.
        $columns = [
            'plan' => fn (Blueprint $t) => $t->string('plan', 20)->default('free')->after('name'),
            'polar_customer_id' => fn (Blueprint $t) => $t->string('polar_customer_id')->nullable()->unique(),
            'polar_subscription_id' => fn (Blueprint $t) => $t->string('polar_subscription_id')->nullable()->unique(),
            'polar_product_id' => fn (Blueprint $t) => $t->string('polar_product_id')->nullable(),
            'subscription_status' => fn (Blueprint $t) => $t->string('subscription_status', 30)->nullable(),
            'subscription_ends_at' => fn (Blueprint $t) => $t->timestamp('subscription_ends_at')->nullable(),
            'subscription_cancel_at_period_end' => fn (Blueprint $t) => $t->boolean('subscription_cancel_at_period_end')->default(false),
            // Polar's modified_at of the last applied subscription event; older deliveries are ignored.
            'polar_synced_at' => fn (Blueprint $t) => $t->timestamp('polar_synced_at')->nullable(),
        ];

        foreach ($columns as $column => $add) {
            if (! Schema::hasColumn('organizations', $column)) {
                Schema::table('organizations', fn (Blueprint $table) => $add($table));
            }
        }

        // Log of received webhooks (spatie/laravel-webhook-client).
        if (! Schema::hasTable('webhook_calls')) {
            Schema::create('webhook_calls', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->string('name');
                $table->string('url', 512);
                $table->json('headers')->nullable();
                $table->json('payload')->nullable();
                $table->json('attachments')->nullable();
                $table->text('exception')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_calls');

        Schema::table('organizations', function (Blueprint $table): void {
            $table->dropUnique(['polar_customer_id']);
            $table->dropUnique(['polar_subscription_id']);
            $table->dropColumn([
                'plan',
                'polar_customer_id',
                'polar_subscription_id',
                'polar_product_id',
                'subscription_status',
                'subscription_ends_at',
                'subscription_cancel_at_period_end',
                'polar_synced_at',
            ]);
        });
    }
};
