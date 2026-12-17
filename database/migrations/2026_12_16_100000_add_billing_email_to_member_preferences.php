<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Per-organization email override for the Billing notification category. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('organization_member_preferences', 'billing_email')) {
            Schema::table('organization_member_preferences', function (Blueprint $table): void {
                $table->boolean('billing_email')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('organization_member_preferences', 'billing_email')) {
            Schema::table('organization_member_preferences', function (Blueprint $table): void {
                $table->dropColumn('billing_email');
            });
        }
    }
};
